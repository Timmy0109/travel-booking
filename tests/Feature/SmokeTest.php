<?php

// 煙霧測試：確認應用程式可開機、health check 與 /api/v1/ping 端點正常

it('回應 health check（/up）', function () {
    $this->get('/up')->assertOk();
});

it('回應 API 煙霧端點 /api/v1/ping', function () {
    $this->getJson('/api/v1/ping')
        ->assertOk()
        ->assertJson(['ok' => true]);
});
