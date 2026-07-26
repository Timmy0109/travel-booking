<?php

namespace App\Services;

use Illuminate\Support\Collection;

/**
 * 相似度比對器（純邏輯、無狀態）。
 *
 * 用於旅行社／窗口／客戶等名稱的重複偵測：打字即時提示既有相似資料，防止重複建檔。
 * 區塊2 客人歸戶會沿用同一套 normalize / classify / match 邏輯。
 */
class SimilarityMatcher
{
    /**
     * 正規化字串，讓不同寫法能公平比對。
     *
     * 處理順序：
     *   1. 全形英數與全形空白轉半形（mb_convert_kana 'as'）
     *   2. 內部連續空白壓成單一半形空白
     *   3. 去除前後空白
     *   4. 轉小寫
     */
    public function normalize(string $s): string
    {
        // 全形英數／全形空白 → 半形
        $s = mb_convert_kana($s, 'as');
        // 連續空白（含各式 Unicode 空白）壓成單一空白
        $s = preg_replace('/\s+/u', ' ', $s);
        // 去除前後空白
        $s = trim($s);
        // 轉小寫
        return mb_strtolower($s);
    }

    /**
     * 多位元組安全的 Levenshtein 編輯距離。
     *
     * 先把 UTF-8 字串拆成「碼位陣列」再做標準 DP，
     * 不能直接用內建 levenshtein()（它按位元組計算，中文會被放大 3 倍）。
     */
    public function mbLevenshtein(string $a, string $b): int
    {
        // 拆成碼位陣列（每個元素為一個 Unicode 字元）
        $arrA = preg_split('//u', $a, -1, PREG_SPLIT_NO_EMPTY);
        $arrB = preg_split('//u', $b, -1, PREG_SPLIT_NO_EMPTY);

        $lenA = count($arrA);
        $lenB = count($arrB);

        // 任一為空字串時，距離即另一方長度
        if ($lenA === 0) {
            return $lenB;
        }
        if ($lenB === 0) {
            return $lenA;
        }

        // DP：只保留前一列，節省記憶體
        $prev = range(0, $lenB);

        for ($i = 1; $i <= $lenA; $i++) {
            $curr = [$i];
            for ($j = 1; $j <= $lenB; $j++) {
                $cost = ($arrA[$i - 1] === $arrB[$j - 1]) ? 0 : 1;
                $curr[$j] = min(
                    $prev[$j] + 1,        // 刪除
                    $curr[$j - 1] + 1,    // 插入
                    $prev[$j - 1] + $cost // 替換／相同
                );
            }
            $prev = $curr;
        }

        return $prev[$lenB];
    }

    /**
     * 判斷兩字串的相似關係。
     *
     * 比對前兩者都先 normalize，回傳 ['match' => ..., 'distance' => int]：
     *   - exact：正規化後完全相等（distance=0）
     *   - substring：一方包含另一方，且較短者正規化後長度 >= 2
     *   - fuzzy：mbLevenshtein <= 門檻，門檻 = max(1, floor(min(len_a,len_b)*0.34))
     *   - none：以上皆非
     *
     * @return array{match: string, distance: int}
     */
    public function classify(string $a, string $b): array
    {
        $na = $this->normalize($a);
        $nb = $this->normalize($b);

        // exact：正規化後相等
        if ($na === $nb) {
            return ['match' => 'exact', 'distance' => 0];
        }

        // 長度以碼位數計
        $lenA = mb_strlen($na);
        $lenB = mb_strlen($nb);
        $shortLen = min($lenA, $lenB);

        // substring：較短者被較長者包含，且較短者長度 >= 2（避免單字亂命中）
        $shorter = $lenA <= $lenB ? $na : $nb;
        $longer = $lenA <= $lenB ? $nb : $na;
        if ($shortLen >= 2 && str_contains($longer, $shorter)) {
            // 純包含關係下，編輯距離即長度差
            return ['match' => 'substring', 'distance' => abs($lenA - $lenB)];
        }

        // fuzzy：編輯距離在門檻內
        $distance = $this->mbLevenshtein($na, $nb);
        $threshold = max(1, (int) floor($shortLen * 0.34));
        if ($distance <= $threshold) {
            return ['match' => 'fuzzy', 'distance' => $distance];
        }

        // none
        return ['match' => 'none', 'distance' => $distance];
    }

    /**
     * 對候選集合逐一比對，分出 exact 與 similar 兩組。
     *
     * @param  string  $query  使用者輸入的查詢字串
     * @param  Collection  $candidates  候選集合（Eloquent 模型或陣列皆可）
     * @param  string  $field  取候選比對字串的欄位名，如 'name' / 'line_name'
     * @param  int  $limit  similar 最多回傳幾筆
     * @return array{exact: Collection, similar: Collection}
     */
    public function match(string $query, Collection $candidates, string $field, int $limit = 8): array
    {
        // 逐一分類，暫存候選本身與其 match/distance
        $classified = $candidates->map(function ($candidate) use ($query, $field) {
            $value = (string) data_get($candidate, $field);
            $result = $this->classify($query, $value);

            return [
                'candidate' => $candidate,
                'match' => $result['match'],
                'distance' => $result['distance'],
            ];
        });

        // exact 組
        $exact = $classified
            ->filter(fn ($row) => $row['match'] === 'exact')
            ->map(fn ($row) => $row['candidate'])
            ->values();

        // similar 組：substring 或 fuzzy，依 distance 升冪，取前 $limit
        $similar = $classified
            ->filter(fn ($row) => in_array($row['match'], ['substring', 'fuzzy'], true))
            ->sortBy('distance')
            ->take($limit)
            ->map(fn ($row) => $row['candidate'])
            ->values();

        return [
            'exact' => $exact,
            'similar' => $similar,
        ];
    }
}
