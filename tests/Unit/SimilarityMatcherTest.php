<?php

use App\Services\SimilarityMatcher;

/*
|--------------------------------------------------------------------------
| SimilarityMatcher 純邏輯單元測試（不需資料庫）
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->matcher = new SimilarityMatcher();
});

// --- normalize ------------------------------------------------------------

test('normalize 把全形英數與尾空白正規化後等同半形小寫', function () {
    // 「ａｍｙ」為全形字母，尾端帶空白 → 應等同「amy」
    expect($this->matcher->normalize('ａｍｙ '))->toBe('amy');
    expect($this->matcher->normalize('ａｍｙ '))->toBe($this->matcher->normalize('amy'));
});

test('normalize 轉小寫', function () {
    expect($this->matcher->normalize('AMY'))->toBe('amy');
    expect($this->matcher->normalize('大興ABC'))->toBe('大興abc');
});

test('normalize 把內部連續空白壓成單一空白並去除前後空白', function () {
    expect($this->matcher->normalize('大興  旅行'))->toBe('大興 旅行');
    expect($this->matcher->normalize('  大興   旅行社  '))->toBe('大興 旅行社');
});

// --- classify -------------------------------------------------------------

test('classify 正規化後相同判 exact', function () {
    $result = $this->matcher->classify('大興旅行社', '大興旅行社');
    expect($result['match'])->toBe('exact');
    expect($result['distance'])->toBe(0);

    // 全形／大小寫差異正規化後仍算 exact
    $result2 = $this->matcher->classify('ＡＢＣ 旅行', 'abc 旅行');
    expect($result2['match'])->toBe('exact');
});

test('classify 一方包含另一方判 substring', function () {
    $result = $this->matcher->classify('大興旅行', '大興旅行社');
    expect($result['match'])->toBe('substring');
    expect($result['distance'])->toBe(1); // 長度差 1

    // 較短者長度 < 2 不判 substring（避免單字亂命中）
    $result2 = $this->matcher->classify('大', '大興旅行社');
    expect($result2['match'])->not->toBe('substring');
});

test('classify 差一字在門檻內判 fuzzy', function () {
    // 「大興旅行社」vs「大新旅行社」：距離 1，門檻 = max(1, floor(5*0.34)) = 1 → fuzzy
    $result = $this->matcher->classify('大興旅行社', '大新旅行社');
    expect($result['match'])->toBe('fuzzy');
    expect($result['distance'])->toBe(1);

    // 「台北」vs「台中」：距離 1，門檻 = max(1, floor(2*0.34)) = 1 → fuzzy
    $result2 = $this->matcher->classify('台北', '台中');
    expect($result2['match'])->toBe('fuzzy');
});

test('classify 差太多判 none', function () {
    // 「台北」vs「高雄」：距離 2 > 門檻 1 → none
    $result = $this->matcher->classify('台北', '高雄');
    expect($result['match'])->toBe('none');
    expect($result['distance'])->toBe(2);

    $result2 = $this->matcher->classify('大興旅行社', '雄獅旅遊');
    expect($result2['match'])->toBe('none');
});

// --- mbLevenshtein --------------------------------------------------------

test('mbLevenshtein 對中文按字元計距離而非位元組', function () {
    // 「台北」vs「台中」只差一字 → 距離 1
    // （若用內建 levenshtein 會因每個中文字 3 位元組而算成 3）
    expect($this->matcher->mbLevenshtein('台北', '台中'))->toBe(1);

    // 佐證內建 levenshtein 會放大成 3，凸顯本實作的正確性
    expect(levenshtein('台北', '台中'))->toBe(3);
});

test('mbLevenshtein 邊界：空字串與相同字串', function () {
    expect($this->matcher->mbLevenshtein('', '台北'))->toBe(2);
    expect($this->matcher->mbLevenshtein('大興旅行社', ''))->toBe(5);
    expect($this->matcher->mbLevenshtein('大興旅行社', '大興旅行社'))->toBe(0);
});

// --- match ----------------------------------------------------------------

test('match 正確分組 exact / similar 並依 distance 升冪排序', function () {
    $candidates = collect([
        ['name' => '雄獅旅遊'],   // none    → 應被排除
        ['name' => '大興'],       // substring 距離 3
        ['name' => '大興旅行社'], // exact
        ['name' => '大新旅行社'], // fuzzy 距離 1
        ['name' => '大興旅行'],   // substring 距離 1
    ]);

    $result = $this->matcher->match('大興旅行社', $candidates, 'name');

    // exact 組
    expect($result['exact'])->toHaveCount(1);
    expect($result['exact']->first()['name'])->toBe('大興旅行社');

    // similar 組：排除 exact 與 none，依 distance 升冪
    // 距離 1 的兩筆（大新旅行社、大興旅行）依原順序在前，距離 3 的（大興）在後
    expect($result['similar']->pluck('name')->all())->toBe([
        '大新旅行社',
        '大興旅行',
        '大興',
    ]);
});

test('match 尊重 limit 參數', function () {
    $candidates = collect([
        ['name' => '大興'],       // substring 距離 3
        ['name' => '大新旅行社'], // fuzzy 距離 1
        ['name' => '大興旅行'],   // substring 距離 1
    ]);

    $result = $this->matcher->match('大興旅行社', $candidates, 'name', 1);

    // 只取距離最小的一筆
    expect($result['similar'])->toHaveCount(1);
    expect($result['similar']->first()['name'])->toBe('大新旅行社');
});

test('match 支援自訂欄位名', function () {
    $candidates = collect([
        ['line_name' => 'Amy'],
        ['line_name' => 'Amanda'],
    ]);

    $result = $this->matcher->match('amy', $candidates, 'line_name');

    expect($result['exact'])->toHaveCount(1);
    expect($result['exact']->first()['line_name'])->toBe('Amy');
});
