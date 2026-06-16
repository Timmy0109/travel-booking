<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PassportAccessAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Passport\StorePassportImageRequest;
use App\Http\Resources\TravelerResource;
use App\Models\Traveler;
use App\Services\PassportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// 護照敏感操作：完整號碼／圖檔的上傳、讀取、刪除，每次皆寫 access log（規則 9）
class PassportController extends Controller
{
    public function __construct(protected PassportService $passport) {}

    public function upload(StorePassportImageRequest $request, Traveler $traveler): JsonResponse
    {
        $this->passport->storeImage($traveler, $request->file('image'), $request->user(), $request->ip());

        return response()->json(['message' => '已上傳護照圖檔', 'has_passport_image' => true], 201);
    }

    public function number(Request $request, Traveler $traveler): JsonResponse
    {
        return response()->json([
            'passport_no' => $this->passport->readNumber($traveler, $request->user(), $request->ip()),
        ]);
    }

    // 變更護照完整號碼：寫入新值並記 edit_number 稽核 log；回應仍為遮罩（規則 9）
    public function updateNumber(Request $request, Traveler $traveler): TravelerResource
    {
        $validated = $request->validate([
            'passport_no' => ['required', 'string'],
        ]);

        $traveler->passport_no = $validated['passport_no'];
        $traveler->save();

        $this->passport->log($traveler, PassportAccessAction::EditNumber, $request->user(), $request->ip());

        return new TravelerResource($traveler);
    }

    public function image(Request $request, Traveler $traveler): Response
    {
        abort_unless($traveler->hasPassportImage(), 404, '無護照圖檔');

        [$binary, $mime] = $this->passport->readImage($traveler, $request->user(), $request->ip());

        return response($binary, 200)->header('Content-Type', $mime);
    }

    public function destroy(Request $request, Traveler $traveler): JsonResponse
    {
        $this->passport->deleteImage($traveler, $request->user(), $request->ip());

        return response()->json(['message' => '已刪除護照圖檔']);
    }
}
