<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderTraveler;
use App\Models\Tour;
use App\Models\Traveler;
use App\Services\PassportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(fn () => Storage::fake('local'));

// 建立「有護照圖檔 + 參加某團」的旅客；depart_date 決定回團日
function makePurgeTraveler(string $departDate): Traveler
{
    $customer = Customer::factory()->create();
    $traveler = Traveler::factory()->for($customer)->create();
    $tour = Tour::factory()->create(['depart_date' => $departDate, 'days' => 5]);
    $order = Order::factory()->create(['customer_id' => $customer->id, 'tour_id' => $tour->id]);
    $item = OrderItem::factory()->for($order)->create();
    OrderTraveler::factory()->create([
        'order_id' => $order->id, 'traveler_id' => $traveler->id, 'item_id' => $item->id,
    ]);
    app(PassportService::class)->storeImage($traveler, UploadedFile::fake()->create('p.jpg', 100, 'image/jpeg'), null);

    return $traveler->refresh();
}

it('回團滿保留期：刪圖、清路徑、號碼保留、寫 delete_image log', function () {
    $t = makePurgeTraveler(now()->subDays(400)->toDateString());
    $t->update(['passport_no' => '310000009']);
    $path = $t->passport_img_path;

    expect(app(PassportService::class)->purgeExpired(365))->toBe(1);

    $t->refresh();
    expect($t->passport_img_path)->toBeNull();
    expect($t->passport_no)->toBe('310000009'); // 號碼保留
    Storage::disk('local')->assertMissing($path);
    $this->assertDatabaseHas('passport_access_logs', ['traveler_id' => $t->id, 'action' => 'delete_image']);
});

it('回團未滿保留期：不刪', function () {
    $t = makePurgeTraveler(now()->subDays(10)->toDateString());

    expect(app(PassportService::class)->purgeExpired(365))->toBe(0);
    expect($t->refresh()->passport_img_path)->not->toBeNull();
});

it('無參團旅客：不刪（無回團日可判定）', function () {
    $traveler = Traveler::factory()->for(Customer::factory())->create();
    app(PassportService::class)->storeImage($traveler, UploadedFile::fake()->create('p.jpg', 100, 'image/jpeg'), null);

    expect(app(PassportService::class)->purgeExpired(365))->toBe(0);
    expect($traveler->refresh()->passport_img_path)->not->toBeNull();
});
