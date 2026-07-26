<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * 區塊 1.5（Approach B）：舊試算表對映 v2 提案 schema 的前置驗證。
 *
 * 目的：在區塊 2 鎖定主表 schema 前，用真實資料（263 訂單＋281 收付款）驗證
 * 提案的去正規化 orders / order_extras / payments 能否無損承載，並把利潤公式
 * （含嬰兒差價修正）對真實「合計利潤」欄位對帳，找出差異來源。
 *
 * 本指令「只讀不寫」：不碰任何資料庫、不建任何實體，純解析＋分析＋產報告。
 * xlsx 解析器沿用 legacy-v1 ImportLegacy 的純 ZipArchive/DOMDocument 版本（無第三方套件），
 * 區塊 4 正式匯入時可再重用。
 */
class ValidateLegacySchema extends Command
{
    protected $signature = 'legacy:validate-schema
        {file=storage/app/gsheet.xlsx : 來源 xlsx（相對專案根目錄）}
        {--report=storage/app/schema-validation-report.md : 完整報告輸出路徑（含個資，落 storage/app 不進 git）}';

    protected $description = '區塊1.5：舊試算表對映 v2 提案 schema 並 dry-run 驗證，產出對照報告（只讀不寫庫）';

    /** v2 五階段訂單狀態 */
    private const STATUS5 = ['詢價中', '收訂金中', '已付訂金', '請收尾款', '已付尾款'];

    /** 區塊1.5 預設六種訂單流程（決策 8） */
    private const WORKFLOW6 = ['說資(未下)', '客戶名單(未給)', '客戶名單(補辦)', '客戶簽證資料', 'TKT(未下)', '已完成'];

    public function handle(): int
    {
        $path = base_path($this->argument('file'));
        if (! is_file($path)) {
            $this->error("找不到來源檔：{$path}");

            return self::FAILURE;
        }

        $signup = $this->readSheet($path, '客人報名表');
        $recon = $this->readSheet($path, '對帳表');
        if ($signup === null || $recon === null) {
            $this->error('讀不到「客人報名表」或「對帳表」分頁');

            return self::FAILURE;
        }

        $orders = $this->parseSignup($signup);
        $allRecon = $this->parseRecon($recon);
        // 有訂單編號者為真實收付款；無編號者為公式殘留空列，另計
        $payments = array_values(array_filter($allRecon, fn ($p) => $p['order_no'] !== ''));
        $emptyRecon = count($allRecon) - count($payments);

        $report = $this->analyze($orders, $payments, $emptyRecon);

        // 完整報告（含 order_no／金額明細）落 storage/app（gitignore）
        $reportPath = base_path($this->option('report'));
        file_put_contents($reportPath, $report['markdown']);

        // 主控台只印去識別化摘要（無客名、無逐筆金額）
        $this->printSummary($report['summary']);
        $this->newLine();
        $this->info("完整報告（含明細，不進 git）：{$reportPath}");

        return self::SUCCESS;
    }

    /** 解析「客人報名表」→ v2 去正規化 order 候選 */
    private function parseSignup(array $rows): array
    {
        $out = [];
        foreach ($rows as $i => $r) {
            if ($i === 0) {
                continue;
            }
            if (trim(implode('', $r)) === '') {
                continue;
            }
            $g = fn ($k) => trim((string) ($r[$k] ?? ''));

            $orderNo = $g(1);
            $name = $g(6);
            $aQ = $this->int($g(8));
            $nQ = $this->int($g(9));
            $iQ = $this->int($g(10));
            // 完全無內容列＝垃圾列（公式殘留），跳過
            if ($orderNo === '' && $name === '' && $g(2) === '' && ($aQ + $nQ + $iQ) <= 0) {
                continue;
            }

            $out[] = [
                'order_no' => $orderNo,
                'depart_date_raw' => $g(0),
                'depart_date' => $this->excelDate($g(0)),
                'destination' => $g(2),
                'group_code' => $g(3),
                'agency' => $g(4),
                'window' => $g(5),      // 訂單業務窗口
                'customer' => $name,
                'adult_qty' => $aQ,
                'no_bed_qty' => $nQ,
                'infant_qty' => $iQ,
                'status_raw' => $g(11),
                'workflow_raw' => $g(12),
                'cancel_raw' => $g(13),
                'adult_sell' => $this->money($g(14)),
                'no_bed_sell' => $this->money($g(15)),
                'infant_sell' => $this->money($g(16)),
                'adult_net' => $this->money($g(17)),
                'no_bed_net' => $this->money($g(18)),
                'infant_net' => $this->money($g(19)),
                'extra_fee' => $this->money($g(20)),
                'extra_cost' => $this->money($g(21)),
                // 計算欄位（不落庫，僅供交叉驗證）
                'paid_deposit_tim' => $this->money($g(22)),
                'paid_balance_tim' => $this->money($g(24)),
                'sheet_profit' => $this->money($g(29)),
                'created_raw' => $g(31),
                'notes' => $g(32),
            ];
        }

        return $out;
    }

    /** 解析「對帳表」→ v2 payment 候選 */
    private function parseRecon(array $rows): array
    {
        $out = [];
        foreach ($rows as $i => $r) {
            if ($i === 0) {
                continue;
            }
            $g = fn ($k) => trim((string) ($r[$k] ?? ''));
            $orderNo = $g(1);
            if ($orderNo === '' && trim(implode('', $r)) === '') {
                continue;
            }
            $out[] = [
                'order_no' => $orderNo,
                'paid_date' => $this->excelDate($g(0)),
                'payer' => $g(2),
                'item_raw' => $g(3),
                'method_raw' => $g(4),
                'amount' => $this->money($g(5)),
                'bank_fee' => $this->money($g(6)),
                'fee_diff' => $g(7),            // 手續費價差（三段金流，區塊3）
                'settle_date' => $this->excelDate($g(8)),
                'liu_received' => $g(9),        // 六千金收款
                'personal_recv' => $g(10),      // 個人應收
                'payable_agency' => $g(11),     // 應付旅行社
                'transfer_status_raw' => $g(12),
                'notes' => $g(13),
            ];
        }

        return $out;
    }

    /** 核心分析：對映覆蓋、型別、列舉、利潤對帳、三段金流、異常、schema 適配 */
    private function analyze(array $orders, array $payments, int $emptyRecon = 0): array
    {
        $md = [];
        $sum = [];
        $md[] = '# 區塊 1.5 — 舊試算表對映 v2 提案 schema 驗證報告';
        $md[] = '';
        $md[] = '> 只讀 dry-run；本檔含 order_no 與金額明細，落 storage/app（不進 git）。';
        $md[] = '';

        // A. 列數
        $sum['orders'] = count($orders);
        $sum['payments'] = count($payments);
        $sum['payments_empty'] = $emptyRecon;
        $md[] = "## A. 列數\n- 報名表 → 訂單：**{$sum['orders']}**\n"
            ."- 對帳表 → 收付款（有訂單編號）：**{$sum['payments']}**\n"
            ."- 對帳表空列（公式殘留，無編號）：{$sum['payments_empty']}";
        $md[] = '';

        // B. 去重實體數（歸戶規模）
        $agencies = array_values(array_unique(array_filter(array_map(fn ($o) => $o['agency'], $orders))));
        $windows = array_values(array_unique(array_filter(array_map(fn ($o) => $o['agency'].' ｜ '.$o['window'], $orders))));
        $customers = array_values(array_unique(array_filter(array_map(fn ($o) => $o['customer'], $orders))));
        $sum['distinct_agencies'] = count($agencies);
        $sum['distinct_windows'] = count($windows);
        $sum['distinct_customers'] = count($customers);
        $md[] = "## B. 去重實體數（供區塊1 資料量／區塊2 客人歸戶參考）\n"
            ."- 相異旅行社：**{$sum['distinct_agencies']}**\n"
            ."- 相異（旅行社＋窗口）對：**{$sum['distinct_windows']}**\n"
            ."- 相異客人姓名：**{$sum['distinct_customers']}**";
        $md[] = '';

        // C. 型別驗證（金額須整數、日期須可解析）
        $decimals = [];
        $badDates = [];
        foreach ($orders as $o) {
            foreach (['adult_sell', 'no_bed_sell', 'infant_sell', 'adult_net', 'no_bed_net', 'infant_net', 'extra_fee', 'extra_cost'] as $f) {
                if ($o[$f]['is_decimal']) {
                    $decimals[] = "{$o['order_no']}::{$f}={$o[$f]['raw']}";
                }
            }
            if ($o['depart_date_raw'] !== '' && $o['depart_date'] === null) {
                $badDates[] = "{$o['order_no']}::出發日={$o['depart_date_raw']}";
            }
        }
        foreach ($payments as $p) {
            if ($p['amount']['is_decimal']) {
                $decimals[] = "{$p['order_no']}::收付金額={$p['amount']['raw']}";
            }
        }
        $sum['amount_decimals'] = count($decimals);
        $sum['bad_dates'] = count($badDates);
        $md[] = "## C. 型別驗證\n"
            ."- 金額含小數（違反 INTEGER 規則）筆數：**{$sum['amount_decimals']}**"
            .($decimals ? "\n  - ".implode("\n  - ", array_slice($decimals, 0, 30)) : ' ✅')
            ."\n- 出發日期無法解析（有值卻非序號）：**{$sum['bad_dates']}**"
            .($badDates ? "\n  - ".implode("\n  - ", array_slice($badDates, 0, 30)) : ' ✅');
        $md[] = '';

        // D. 列舉覆蓋
        $statusVals = $this->distinct(array_map(fn ($o) => $o['status_raw'], $orders));
        $workflowVals = $this->distinct(array_map(fn ($o) => $o['workflow_raw'], $orders));
        $cancelVals = $this->distinct(array_map(fn ($o) => $o['cancel_raw'], $orders));
        $itemVals = $this->distinct(array_map(fn ($p) => $p['item_raw'], $payments));
        $methodVals = $this->distinct(array_map(fn ($p) => $p['method_raw'], $payments));
        $transferVals = $this->distinct(array_map(fn ($p) => $p['transfer_status_raw'], $payments));

        $statusUnmapped = array_filter(array_keys($statusVals), fn ($v) => $v !== '' && $this->mapStatus($v) === null);
        $workflowNew = array_filter(array_keys($workflowVals), fn ($v) => $v !== '' && ! in_array($v, self::WORKFLOW6, true));
        $sum['status_unmapped'] = count($statusUnmapped);
        $sum['workflow_new'] = count($workflowNew);
        $sum['has_refund'] = (int) (bool) array_filter(array_keys($itemVals), fn ($v) => str_contains($v, '退'));

        $md[] = "## D. 列舉覆蓋\n"
            ."### 訂單狀態（對映 v2 五階段）\n".$this->kvBlock($statusVals, fn ($v) => $this->mapStatus($v) ?? '⚠ 未對映')
            ."\n\n### 訂單流程（vs 預設六種）\n".$this->kvBlock($workflowVals, fn ($v) => in_array($v, self::WORKFLOW6, true) ? '✅ 預設' : ($v === '' ? '(空)' : '＋新選項'))
            ."\n\n### 訂單取消旗標原始值\n".$this->kvBlock($cancelVals, fn ($v) => $v === '' ? '(空=未取消)' : '取消')
            ."\n\n### 付款項目（deposit/balance/refund）\n".$this->kvBlock($itemVals, fn ($v) => str_contains($v, '訂金') ? 'deposit' : (str_contains($v, '退') ? 'refund' : (str_contains($v, '尾') ? 'balance' : '⚠')))
            ."\n\n### 支付方式（transfer/card）\n".$this->kvBlock($methodVals, fn ($v) => str_contains($v, '刷') ? 'card' : (str_contains($v, '轉') || str_contains($v, '匯') ? 'transfer' : '⚠'))
            ."\n\n### 轉帳狀態\n".$this->kvBlock($transferVals, fn ($v) => $v ?: '(空)');
        $md[] = '';

        // E. 利潤對帳（v2 公式含嬰兒差價 vs 試算表合計利潤）
        $recon = ['match' => 0, 'infant_fix' => [], 'other' => []];
        foreach ($orders as $o) {
            $cancelled = $o['cancel_raw'] === '1'; // col13：0=未取消、1=取消
            $sys = $cancelled ? 0 : $this->profit($o);
            $book = $o['sheet_profit']['int'];
            if ($sys === $book) {
                $recon['match']++;

                continue;
            }
            $infantInvolved = $o['infant_qty'] > 0 && ($o['infant_sell']['int'] !== $o['infant_net']['int']);
            $rec = [
                'order_no' => $o['order_no'] ?: '(無編號)',
                'book' => $book,
                'sys' => $sys,
                'diff' => $sys - $book,
                'infant_qty' => $o['infant_qty'],
                'infant_diff' => ($o['infant_sell']['int'] - $o['infant_net']['int']) * $o['infant_qty'],
                'cancelled' => $cancelled,
            ];
            if ($infantInvolved && ($sys - $book) === $rec['infant_diff']) {
                $recon['infant_fix'][] = $rec;
            } else {
                $recon['other'][] = $rec;
            }
        }
        $sum['profit_match'] = $recon['match'];
        $sum['profit_infant_fix'] = count($recon['infant_fix']);
        $sum['profit_other'] = count($recon['other']);
        $md[] = "## E. 利潤對帳（v2 公式 = Σ(客報−NET)×人數 − 自吸成本；取消單=0）\n"
            ."- 與試算表「合計利潤」**完全吻合**：**{$sum['profit_match']}**\n"
            ."- **差異＝嬰兒差價修正**（試算表原公式漏算，差額剛好等於嬰兒(客報−NET)×嬰兒數）：**{$sum['profit_infant_fix']}**\n"
            ."- **其他差異**（分潤／賠本／資料問題，需逐筆看）：**{$sum['profit_other']}**\n\n"
            .$this->reconTable('嬰兒差價修正（可解釋）', $recon['infant_fix'])
            .$this->reconTable('其他差異（需人工判讀）', $recon['other']);
        $md[] = '';

        // F. 三段金流欄位（對帳表 col7/9/10/11）非空統計 → 區塊3 schema 決策依據
        $tri = ['fee_diff' => 0, 'liu_received' => 0, 'personal_recv' => 0, 'payable_agency' => 0];
        foreach ($payments as $p) {
            foreach ($tri as $k => $_) {
                if ($p[$k] !== '') {
                    $tri[$k]++;
                }
            }
        }
        $sum['tri'] = $tri;
        $md[] = "## F. 三段金流欄位非空筆數（對帳表；供區塊3 payments schema 決策）\n"
            ."- 手續費價差(col7)：{$tri['fee_diff']}\n- 六千金收款(col9)：{$tri['liu_received']}\n"
            ."- 個人應收(col10)：{$tri['personal_recv']}\n- 應付旅行社(col11)：{$tri['payable_agency']}\n\n"
            .'> 這四欄目前 v2 payments ERD 未明列，區塊3 須決定：儲存 vs 後端即算。';
        $md[] = '';

        // G. 異常
        $zeroPax = array_filter($orders, fn ($o) => ($o['adult_qty'] + $o['no_bed_qty'] + $o['infant_qty']) === 0);
        $noAgency = array_filter($orders, fn ($o) => $o['agency'] === '');
        $noWindow = array_filter($orders, fn ($o) => $o['window'] === '' && $o['agency'] !== '');
        $noDate = array_filter($orders, fn ($o) => $o['depart_date'] === null);
        $noOrderNo = array_filter($orders, fn ($o) => $o['order_no'] === '');
        $onos = array_map(fn ($o) => $o['order_no'], array_filter($orders, fn ($o) => $o['order_no'] !== ''));
        $dupNo = array_keys(array_filter(array_count_values($onos), fn ($c) => $c > 1));
        $unmatchedPay = array_filter($payments, fn ($p) => $p['order_no'] === '' || ! in_array($p['order_no'], $onos, true));
        $sum['anom'] = [
            'zero_pax' => count($zeroPax), 'no_agency' => count($noAgency), 'no_window' => count($noWindow),
            'no_date' => count($noDate), 'no_order_no' => count($noOrderNo), 'dup_order_no' => count($dupNo),
            'unmatched_pay' => count($unmatchedPay),
        ];
        // order_no 格式抽樣（前 8 個相異）
        $sample = array_slice(array_values(array_unique($onos)), 0, 8);
        $sum['order_no_sample'] = $sample;
        $md[] = "## G. 異常與 order_no 格式\n"
            ."- 0 人數訂單：{$sum['anom']['zero_pax']}\n- 無旅行社：{$sum['anom']['no_agency']}\n"
            ."- 有旅行社但無窗口：{$sum['anom']['no_window']}\n- 無出發日：{$sum['anom']['no_date']}\n"
            ."- 無訂單編號：{$sum['anom']['no_order_no']}\n- 重複訂單編號：{$sum['anom']['dup_order_no']}"
            .($dupNo ? '（'.implode('、', array_slice($dupNo, 0, 20)).'）' : '')
            ."\n- 收付款對不到訂單：{$sum['anom']['unmatched_pay']}\n"
            ."- order_no 格式抽樣：`".implode('`, `', $sample)."`\n\n"
            .'> v2 提案 order_no 為 TTR{yy}-{4位流水}；上面抽樣顯示真實格式，供區塊2 決定沿用舊碼或重編＋保留對照。';
        $md[] = '';

        // H. schema 適配結論（哪些真實欄位在提案 schema 有家）
        $md[] = "## H. Schema 適配結論\n".$this->fitVerdict($sum);

        return ['markdown' => implode("\n", $md), 'summary' => $sum];
    }

    private function fitVerdict(array $s): string
    {
        $lines = [];
        $lines[] = '提案 v2 schema（去正規化 orders＋order_extras＋payments）承載真實資料的適配：';
        $lines[] = '';
        $lines[] = '| 真實欄位群 | 提案 schema 落點 | 狀態 |';
        $lines[] = '|---|---|---|';
        $lines[] = '| 出發日/目的地/團號/旅行社/窗口/客人 | orders 一級欄＋agency_id/agency_contact_id/customer_id | ✅ |';
        $lines[] = '| 大人/不佔/嬰兒 × 人數/客報/NET | orders 去正規化 9 欄 | ✅ |';
        $lines[] = '| 額外費用/額外成本 | order_extras(kind=fee/cost) | ✅ |';
        $lines[] = '| 訂單狀態/流程/取消 | orders.status(5階段)/workflow_status_id/cancelled | '.($s['status_unmapped'] ? '⚠ 有未對映狀態' : '✅').' |';
        $lines[] = '| 已付訂金/尾款、尾款金額(col22–28) | **不落庫**，由 payments 即時算（決策11） | ✅ 計算欄 |';
        $lines[] = '| 收付款：日期/付款人/項目/方式/金額/手續費/到帳/狀態 | payments 對應欄 | ✅ |';
        $lines[] = '| 手續費價差/六千金收款/個人應收/應付旅行社(對帳col7,9,10,11) | payments **未明列** | ⚠ 區塊3 待決 |';
        $lines[] = '';
        $lines[] = $s['profit_other'] > 0
            ? "⚠ 利潤另有 {$s['profit_other']} 筆非嬰兒差價的差異，須人工確認是否為已知分潤/賠本單。"
            : '✅ 利潤差異可完全以嬰兒差價修正解釋。';

        return implode("\n", $lines);
    }

    private function printSummary(array $s): void
    {
        $this->info('=== 區塊 1.5 Schema 驗證摘要（去識別化）===');
        $this->table(['項目', '值'], [
            ['訂單數', $s['orders']],
            ['收付款數', $s['payments']],
            ['相異旅行社', $s['distinct_agencies']],
            ['相異(旅行社+窗口)', $s['distinct_windows']],
            ['相異客人', $s['distinct_customers']],
            ['金額含小數(違反INTEGER)', $s['amount_decimals']],
            ['出發日無法解析', $s['bad_dates']],
            ['狀態未對映五階段', $s['status_unmapped']],
            ['流程新選項(非預設六種)', $s['workflow_new']],
            ['利潤吻合試算表', $s['profit_match']],
            ['利潤差異=嬰兒修正', $s['profit_infant_fix']],
            ['利潤其他差異', $s['profit_other']],
            ['0人數訂單', $s['anom']['zero_pax']],
            ['無旅行社', $s['anom']['no_agency']],
            ['有社無窗口', $s['anom']['no_window']],
            ['重複訂單編號', $s['anom']['dup_order_no']],
            ['收付款對不到訂單', $s['anom']['unmatched_pay']],
        ]);
    }

    // ---------- 分析小工具 ----------

    private function distinct(array $vals): array
    {
        $c = [];
        foreach ($vals as $v) {
            $c[$v] = ($c[$v] ?? 0) + 1;
        }
        ksort($c);

        return $c;
    }

    private function kvBlock(array $counts, callable $mapFn): string
    {
        $out = [];
        foreach ($counts as $v => $n) {
            $label = $v === '' ? '(空白)' : $v;
            $out[] = "- `{$label}` ×{$n} → ".$mapFn($v);
        }

        return $out ? implode("\n", $out) : '(無)';
    }

    private function reconTable(string $title, array $rows): string
    {
        if (! $rows) {
            return "**{$title}**：無\n\n";
        }
        $out = ["**{$title}**（共 ".count($rows)." 筆）\n", '| 訂單編號 | 試算表利潤 | v2系統利潤 | 差額 | 嬰兒數 |', '|---|---:|---:|---:|---:|'];
        foreach (array_slice($rows, 0, 60) as $r) {
            $out[] = "| {$r['order_no']} | {$r['book']} | {$r['sys']} | {$r['diff']} | {$r['infant_qty']} |";
        }
        if (count($rows) > 60) {
            $out[] = '| … | | | | |';
        }

        return implode("\n", $out)."\n\n";
    }

    /** v2 利潤：Σ(客報−NET)×人數（三型）− 自吸成本；代收代付 fee 不進利潤 */
    private function profit(array $o): int
    {
        return self::profitFormula(
            $o['adult_sell']['int'], $o['adult_net']['int'], $o['adult_qty'],
            $o['no_bed_sell']['int'], $o['no_bed_net']['int'], $o['no_bed_qty'],
            $o['infant_sell']['int'], $o['infant_net']['int'], $o['infant_qty'],
            $o['extra_cost']['int'],
        );
    }

    /**
     * v2 利潤公式（決策 10）：Σ(客報−NET)×人數，大人/不佔/嬰兒三型都計，再減自吸成本。
     * 代收代付 fee 不進利潤（應收應付同增，沖抵）；無分潤佣金項。取消單另由呼叫端歸 0。
     */
    public static function profitFormula(
        int $adultSell, int $adultNet, int $adultQty,
        int $noBedSell, int $noBedNet, int $noBedQty,
        int $infantSell, int $infantNet, int $infantQty,
        int $extraCost,
    ): int {
        return ($adultSell - $adultNet) * $adultQty
            + ($noBedSell - $noBedNet) * $noBedQty
            + ($infantSell - $infantNet) * $infantQty
            - $extraCost;
    }

    public function mapStatus(string $v): ?string
    {
        return match (true) {
            str_contains($v, '已付尾款') => '已付尾款',
            str_contains($v, '請收尾款') || str_contains($v, '收尾款') => '請收尾款',
            str_contains($v, '已付訂') => '已付訂金',
            str_contains($v, '收訂') => '收訂金中',
            str_contains($v, '詢價') || str_contains($v, '報名') => '詢價中',
            default => null,
        };
    }

    /** 金額：回 ['int'=>整數, 'is_decimal'=>原值是否含非零小數, 'raw'=>原字串] */
    public function money(string $v): array
    {
        $raw = $v;
        if ($v === '') {
            return ['int' => 0, 'is_decimal' => false, 'raw' => $raw];
        }
        $f = (float) str_replace(',', '', $v);

        return ['int' => (int) round($f), 'is_decimal' => abs($f - round($f)) > 0.0001, 'raw' => $raw];
    }

    private function int(string $v): int
    {
        return $v === '' ? 0 : (int) round((float) str_replace(',', '', $v));
    }

    /** Excel 日期序號（1899-12-30 起算）轉 Y-m-d；空或非數字回 null */
    public function excelDate(string $v): ?string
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

    // ---- 極簡 xlsx 讀取（沿用 legacy-v1；純 ZipArchive+DOMDocument，無第三方套件）----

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
                $target = 'xl/'.ltrim($map[$sh[2]] ?? '', '/');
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
