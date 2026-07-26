<?php

use App\Console\Commands\ValidateLegacySchema;

// 區塊1.5 驗證指令的核心業務邏輯測試（利潤公式為決策10 業務規則，必測）。

it('利潤公式：大人/不佔/嬰兒三型都計，減自吸成本', function () {
    // 大人 2 人 (10000-8000)、不佔 1 人 (9000-7500)、嬰兒 1 人 (2000-1000)、自吸成本 500
    $p = ValidateLegacySchema::profitFormula(
        10000, 8000, 2,
        9000, 7500, 1,
        2000, 1000, 1,
        500,
    );
    // (2000*2) + (1500*1) + (1000*1) - 500 = 4000+1500+1000-500 = 6000
    expect($p)->toBe(6000);
});

it('利潤公式：嬰兒差價一定計入（修正試算表漏算）', function () {
    // 只有嬰兒有差價時，試算表舊公式會漏算，v2 必須算出來
    $withInfant = ValidateLegacySchema::profitFormula(0, 0, 0, 0, 0, 0, 2500, 1500, 10, 0);
    expect($withInfant)->toBe(10000); // (2500-1500)*10
});

it('利潤公式：代收代付 fee 不進公式（只有自吸成本扣）', function () {
    // 公式本身不含 extra_fee，只有 extraCost 參數；驗證簽名不含 fee
    $p = ValidateLegacySchema::profitFormula(5000, 4000, 1, 0, 0, 0, 0, 0, 0, 200);
    expect($p)->toBe(800); // (5000-4000)*1 - 200
});

it('money：整數字串不算小數', function () {
    $cmd = new ValidateLegacySchema;
    $r = $cmd->money('21,982');
    expect($r['int'])->toBe(21982);
    expect($r['is_decimal'])->toBeFalse();
});

it('money：帶非零小數會被標記且四捨五入（INTEGER 規則）', function () {
    $cmd = new ValidateLegacySchema;
    $r = $cmd->money('21981.5');
    expect($r['int'])->toBe(21982);       // round(.5) → 21982
    expect($r['is_decimal'])->toBeTrue();  // 標記出來供報告
});

it('money：空字串回 0', function () {
    $cmd = new ValidateLegacySchema;
    expect($cmd->money('')['int'])->toBe(0);
});

it('excelDate：序號轉日期、非數字回 null', function () {
    $cmd = new ValidateLegacySchema;
    // 45658 = 2025-01-01（45292=2024-01-01，+366 閏年）
    expect($cmd->excelDate('45658'))->toBe('2025-01-01');
    expect($cmd->excelDate('順序2(出發時間)'))->toBeNull();
    expect($cmd->excelDate(''))->toBeNull();
});

it('mapStatus：真實狀態值對映 v2 五階段，未知回 null', function () {
    $cmd = new ValidateLegacySchema;
    expect($cmd->mapStatus('已付尾款'))->toBe('已付尾款');
    expect($cmd->mapStatus('已付訂'))->toBe('已付訂金');
    expect($cmd->mapStatus('收訂金中'))->toBe('收訂金中');
    expect($cmd->mapStatus('詢價中(已報名)'))->toBe('詢價中');
    expect($cmd->mapStatus('0'))->toBeNull();   // 資料雜訊，回報未對映
});
