<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaxType;
use App\Enums\PaymentItem;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Staff;
use App\Models\Supplier;
use App\Models\Tour;
use App\Services\OrderCalculator;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 匯入舊 Google 試算表（客人報名表 + 對帳表）到系統資料表。
 *
 * 可重跑（冪等）：以訂單編號為鍵 upsert 訂單；明細與收款於每次匯入時
 * 先刪該訂單既有的再重建。金額一律只寫入原始欄位（售價/NET/人數/額外費用），
 * 總額與利潤由後端 OrderCalculator 依業務規則重算，本指令不寫死任何總額。
 */
class ImportLegacy extends Command
{
    protected $signature = 'import:legacy
        {file=storage/app/gsheet.xlsx : 來源 xlsx 路徑（相對專案根目錄）}
        {--dry-run : 只解析並印統計，不寫入資料庫}
        {--fresh : 匯入前先清空既有業務資料（customers/tours/orders...）}';

    protected $description = '匯入舊 Google 試算表（客人報名表 + 對帳表）到系統';

    /** display_name => Customer 快取 */
    private array $customers = [];
    /** 旅行社名 => Supplier 快取 */
    private array $suppliers = [];
    /** 團識別字串 => Tour 快取 */
    private array $tours = [];

    public function handle(): int
    {
        $path = base_path($this->argument('file'));
        if (! is_file($path)) {
            $this->error("找不到來源檔：{$path}");
            return self::FAILURE;
        }

        $signup = $this->readSheet($path, '客人報名表');
        $recon = $this->readSheet($path, '對帳表');
        if ($signup === null) {
            $this->error('讀不到「客人報名表」分頁');
            return self::FAILURE;
        }

        $dry = (bool) $this->option('dry-run');
        $this->info(($dry ? '[DRY-RUN] ' : '') . "來源：{$path}");

        if ($this->option('fresh') && ! $dry) {
            $this->truncateAll();
            $this->warn('已清空既有業務資料（--fresh）');
        }

        $run = function () use ($signup, $recon, $dry) {
            $staff = $dry ? null : Staff::firstOrCreate(['name' => '（歷史匯入）']);

            $orderRows = $this->parseSignup($signup);
            $stat = ['orders' => 0, 'items' => 0, 'skipped' => 0];

            $orderByNo = [];
            $sheetProfit = [];  // order_no => 試算表合計利潤
            foreach ($orderRows as $row) {
                if ($row['order_no'] === '' && $row['customer'] === '') {
                    $stat['skipped']++;
                    continue;
                }
                if ($dry) {
                    $stat['orders']++;
                    $stat['items'] += count($row['items']);
                    continue;
                }

                $customer = $this->customer($row['customer']);
                $supplier = $this->supplier($row['supplier']);
                $tour = $this->tour($row, $supplier);

                $order = Order::updateOrCreate(
                    ['order_no' => $row['order_no']],
                    [
                        'customer_id' => $customer->id,
                        'tour_id' => $tour->id,
                        'staff_id' => $staff->id,
                        'partner_id' => null,
                        'status' => $row['status']->value,
                        'contract_signed' => false,
                        'receipt_issued' => false,
                        'notes' => $row['notes'] ?: null,
                    ]
                );

                // 明細與收款重建，確保冪等
                $order->items()->delete();
                foreach ($row['items'] as $i => $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'batch_no' => '1',
                        'pax_type' => $item['pax_type'],
                        'qty' => $item['qty'],
                        'price_sell' => $item['price_sell'],
                        'price_partner' => null,
                        'price_net' => $item['price_net'],
                        // 訂單層級的額外費用/成本只掛在第一筆明細上（規則 1、2）
                        'extra_fee' => $i === 0 ? $row['extra_fee'] : 0,
                        'extra_cost' => $i === 0 ? $row['extra_cost'] : 0,
                    ]);
                    $stat['items']++;
                }

                $orderByNo[$row['order_no']] = $order->id;
                $sheetProfit[$row['order_no']] = $row['sheet_profit'];
                $stat['orders']++;
            }

            // 收款（對帳表）
            $payStat = ['payments' => 0, 'unmatched' => 0];
            if ($recon !== null) {
                $payRows = $this->parseRecon($recon);
                // 先清掉將被重建訂單的既有收款
                if (! $dry && $orderByNo) {
                    Payment::whereIn('order_id', array_values($orderByNo))->delete();
                }
                foreach ($payRows as $p) {
                    if ($dry) {
                        $payStat[isset($orderByNo[$p['order_no']]) || $p['order_no'] !== '' ? 'payments' : 'unmatched']++;
                        continue;
                    }
                    $orderId = $orderByNo[$p['order_no']] ?? null;
                    if ($orderId === null) {
                        $payStat['unmatched']++;
                        continue;
                    }
                    Payment::create([
                        'order_id' => $orderId,
                        'direction' => 'in',
                        'counterparty' => 'customer',
                        'item' => $p['item']->value,
                        'method' => $p['method']->value,
                        'channel' => '六千金旅行社',
                        'amount' => $p['amount'],
                        'customer_paid_date' => $p['paid_date'],
                        'expected_settle_date' => $p['settle_date'],
                        'settled_date' => $p['settled_date'],
                        'bank_fee' => $p['bank_fee'],
                        'status' => $p['status']->value,
                    ]);
                    $payStat['payments']++;
                }
            }

            // 對帳：系統重算利潤 vs 試算表合計利潤
            $reconcile = ['matched' => 0, 'mismatch' => 0, 'rows' => []];
            if (! $dry && $orderByNo) {
                $calc = app(OrderCalculator::class);
                $orders = Order::with('items', 'payments')->whereIn('id', array_values($orderByNo))->get()->keyBy('id');
                foreach ($orderByNo as $no => $id) {
                    $order = $orders[$id] ?? null;
                    if ($order === null || $order->isCancelled()) {
                        continue;
                    }
                    $sys = $calc->profit($order);
                    $book = $sheetProfit[$no] ?? 0;
                    if ($sys === $book) {
                        $reconcile['matched']++;
                    } else {
                        $reconcile['mismatch']++;
                        $reconcile['rows'][] = [$no, $book, $sys, $sys - $book];
                    }
                }
                $this->writeReconcile($reconcile['rows']);
            }

            $this->table(
                ['項目', '筆數'],
                [
                    ['客戶', $dry ? '—' : Customer::count()],
                    ['承辦旅行社', $dry ? '—' : Supplier::count()],
                    ['團／行程', $dry ? '—' : Tour::count()],
                    ['訂單', $stat['orders']],
                    ['訂單明細', $stat['items']],
                    ['跳過（空白列）', $stat['skipped']],
                    ['收款', $payStat['payments']],
                    ['收款無對應訂單', $payStat['unmatched']],
                    ['利潤吻合試算表', $dry ? '—' : $reconcile['matched']],
                    ['利潤不吻合（見報告）', $dry ? '—' : $reconcile['mismatch']],
                ]
            );

            if (! $dry && $reconcile['mismatch'] > 0) {
                $this->warn('有 ' . $reconcile['mismatch'] . ' 筆訂單系統利潤與試算表「合計利潤」不同（來源資料本身不一致）。');
                $this->line('明細已寫入：storage/app/import-reconcile.csv（欄：訂單編號,試算表利潤,系統利潤,差額）');
            }
        };

        if ($dry) {
            $run();
            $this->info('[DRY-RUN] 未寫入任何資料。');
        } else {
            DB::transaction($run);
            $this->info('匯入完成。');
        }

        return self::SUCCESS;
    }

    /** 解析「客人報名表」每列為結構化訂單 */
    private function parseSignup(array $rows): array
    {
        $out = [];
        foreach ($rows as $i => $r) {
            if ($i === 0) {
                continue; // 標題列
            }
            if (trim(implode('', $r)) === '') {
                continue;
            }
            $g = fn ($k) => trim((string) ($r[$k] ?? ''));
            $rawOrderNo = $g(1);
            $rawName = $g(6);
            $paxSum = $this->int($g(8)) + $this->int($g(9)) + $this->int($g(10));
            // 完全無內容（無編號、無客名、無目的地、無人數）＝垃圾列，跳過
            if ($rawOrderNo === '' && $rawName === '' && $g(2) === '' && $paxSum <= 0) {
                continue;
            }
            $customer = $rawName !== '' ? $rawName : '（未命名客戶）';

            $items = [];
            foreach ([
                [PaxType::Adult->value, 8, 14, 17],
                [PaxType::NoBed->value, 9, 15, 18],
                [PaxType::Infant->value, 10, 16, 19],
            ] as [$pax, $qtyC, $sellC, $netC]) {
                $qty = $this->int($g($qtyC));
                if ($qty <= 0) {
                    continue;
                }
                $items[] = [
                    'pax_type' => $pax,
                    'qty' => $qty,
                    'price_sell' => $this->int($g($sellC)),
                    'price_net' => $this->int($g($netC)),
                ];
            }
            // 沒有任何人數也保留一筆（承載額外費用/取消費）
            if (! $items) {
                $items[] = ['pax_type' => PaxType::Adult->value, 'qty' => 0, 'price_sell' => 0, 'price_net' => 0];
            }

            $window = $g(5);
            $memo = $g(32);
            $notes = trim(($window !== '' ? "旅行社窗口：{$window}" : '') . ($memo !== '' ? ($window !== '' ? '｜' : '') . $memo : ''));

            $out[] = [
                'order_no' => $rawOrderNo !== '' ? $rawOrderNo : 'LEGACY-' . ($i + 1),
                'customer' => $customer,
                'supplier' => $g(4),
                'destination' => $g(2),
                'group_code' => $g(3),
                'depart_date' => $this->excelDate($g(0)),
                'status' => $this->mapStatus($g(11), $g(12), $g(13)),
                'extra_fee' => $this->int($g(20)),
                'extra_cost' => $this->int($g(21)),
                'sheet_profit' => $this->int($g(29)),
                'notes' => $notes,
                'items' => $items,
            ];
        }
        return $out;
    }

    /** 解析「對帳表」每列為收款 */
    private function parseRecon(array $rows): array
    {
        $out = [];
        foreach ($rows as $i => $r) {
            if ($i === 0) {
                continue;
            }
            $g = fn ($k) => trim((string) ($r[$k] ?? ''));
            $orderNo = $g(1);
            // 無訂單編號的列無從掛帳（皆為公式殘留空列），跳過
            if ($orderNo === '') {
                continue;
            }
            $tstat = $g(12);
            $settled = str_contains($tstat, '已完成處理');
            $out[] = [
                'order_no' => $orderNo,
                'item' => str_contains($g(3), '訂金') ? PaymentItem::Deposit : PaymentItem::Balance,
                'method' => str_contains($g(4), '刷卡') ? PaymentMethod::Card : PaymentMethod::Transfer,
                'amount' => $this->int($g(5)),
                'bank_fee' => $this->int($g(6)),
                'paid_date' => $this->excelDate($g(0)),
                'settle_date' => $this->excelDate($g(8)),
                'settled_date' => $settled ? $this->excelDate($g(8)) : null,
                'status' => $settled ? PaymentStatus::Settled : PaymentStatus::PendingSettle,
            ];
        }
        return $out;
    }

    private function mapStatus(string $status, string $flow, string $cancel): OrderStatus
    {
        if ($cancel === '1') {
            return OrderStatus::Cancelled;
        }
        return match (true) {
            str_contains($status, '已付尾款') => str_contains($flow, '已完成') ? OrderStatus::Completed : OrderStatus::BalancePaid,
            str_contains($status, '已付訂') => OrderStatus::DepositPaid,
            str_contains($status, '收訂') => OrderStatus::DepositPaid,
            str_contains($status, '詢價') => OrderStatus::Inquiry,
            default => OrderStatus::Inquiry,
        };
    }

    private function customer(string $name): Customer
    {
        $name = $name !== '' ? $name : '（未命名客戶）';
        return $this->customers[$name] ??= Customer::firstOrCreate(
            ['display_name' => $name],
            ['anchor_type' => 'phone', 'source' => '舊系統匯入']
        );
    }

    private function supplier(string $name): Supplier
    {
        $name = $name !== '' ? $name : '（未指定旅行社）';
        return $this->suppliers[$name] ??= Supplier::firstOrCreate(['name' => $name]);
    }

    private function tour(array $row, ?Supplier $supplier): Tour
    {
        $days = 0;
        if (preg_match('/(\d+)\s*日/u', $row['destination'], $mm)) {
            $days = (int) $mm[1];
        }
        $supplierId = $supplier?->id;
        $key = $row['group_code'] !== ''
            ? 'gc:' . $row['group_code']
            : 'syn:' . $supplierId . '|' . $row['destination'] . '|' . ($row['depart_date'] ?? '');

        return $this->tours[$key] ??= (function () use ($row, $supplierId, $days) {
            $attrs = [
                'supplier_id' => $supplierId,
                'destination' => $row['destination'] ?: '（未指定目的地）',
                'depart_date' => $row['depart_date'],
                'days' => $days,
                'tour_type' => 'group',
            ];
            if ($row['group_code'] !== '') {
                return Tour::firstOrCreate(['group_code' => $row['group_code']], $attrs);
            }
            return Tour::create($attrs);
        })();
    }

    private function int(string $v): int
    {
        if ($v === '') {
            return 0;
        }
        return (int) round((float) str_replace(',', '', $v));
    }

    /** Excel 日期序號（1899-12-30 起算）轉 Y-m-d；空或非數字回 null */
    private function excelDate(string $v): ?string
    {
        if ($v === '' || ! is_numeric($v)) {
            return null;
        }
        $serial = (int) round((float) $v);
        if ($serial <= 0) {
            return null;
        }
        return Carbon::create(1899, 12, 30)->addDays($serial)->format('Y-m-d');
    }

    /** 將利潤對不上的訂單寫成 CSV（含 BOM 防中文亂碼） */
    private function writeReconcile(array $rows): void
    {
        $path = storage_path('app/import-reconcile.csv');
        $fh = fopen($path, 'w');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['訂單編號', '試算表利潤', '系統利潤', '差額']);
        foreach ($rows as $row) {
            fputcsv($fh, $row);
        }
        fclose($fh);
    }

    private function truncateAll(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        foreach (['payments', 'order_travelers', 'order_items', 'orders', 'tours', 'customer_aliases', 'travelers', 'customers'] as $t) {
            DB::table($t)->truncate();
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    // ---- 極簡 xlsx 讀取（不引入第三方套件；僅解析 sharedStrings + 指定分頁） ----

    private function readSheet(string $path, string $sheetName): ?array
    {
        $z = new \ZipArchive;
        if ($z->open($path) !== true) {
            return null;
        }
        $shared = [];
        if ($sx = $z->getFromName('xl/sharedStrings.xml')) {
            $d = new \DOMDocument;
            @$d->loadXML($sx);
            foreach ($d->getElementsByTagName('si') as $si) {
                $shared[] = $si->textContent;
            }
        }
        $wb = $z->getFromName('xl/workbook.xml');
        preg_match_all('/<sheet [^>]*name="([^"]+)"[^>]*r:id="(rId\d+)"/u', $wb, $mm, PREG_SET_ORDER);
        $rels = $z->getFromName('xl/_rels/workbook.xml.rels');
        $rd = new \DOMDocument;
        @$rd->loadXML($rels);
        $map = [];
        foreach ($rd->getElementsByTagName('Relationship') as $r) {
            $map[$r->getAttribute('Id')] = $r->getAttribute('Target');
        }
        $target = null;
        foreach ($mm as $sh) {
            if ($sh[1] === $sheetName) {
                $target = 'xl/' . ltrim($map[$sh[2]] ?? '', '/');
            }
        }
        if (! $target) {
            $z->close();
            return null;
        }
        $xml = $z->getFromName($target);
        $z->close();
        if (! $xml) {
            return null;
        }
        $d = new \DOMDocument;
        @$d->loadXML($xml);
        $rows = [];
        foreach ($d->getElementsByTagName('row') as $row) {
            $cells = [];
            foreach ($row->getElementsByTagName('c') as $c) {
                $ci = $this->colIdx($c->getAttribute('r'));
                $t = $c->getAttribute('t');
                $vNode = $c->getElementsByTagName('v')->item(0);
                $val = $vNode ? $vNode->nodeValue : '';
                if ($t === 's') {
                    $val = $shared[(int) $val] ?? '';
                }
                $cells[$ci] = $val;
            }
            $rows[] = $cells;
        }
        return $rows;
    }

    private function colIdx(string $ref): int
    {
        preg_match('/^([A-Z]+)/', $ref, $mm);
        $s = $mm[1] ?? 'A';
        $n = 0;
        foreach (str_split($s) as $c) {
            $n = $n * 26 + (ord($c) - 64);
        }
        return $n - 1;
    }
}
