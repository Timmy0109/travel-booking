<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BasicData\StoreAgencyRequest;
use App\Http\Requests\BasicData\UpdateAgencyRequest;
use App\Models\Agency;
use App\Services\SimilarityMatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 旅行社（agencies）基礎資料 CRUD 與相似比對。
 */
class AgencyController extends Controller
{
    // 注入相似度比對器（打字即時提示既有相似資料，防止重複建檔）
    public function __construct(private SimilarityMatcher $matcher) {}

    /**
     * 列出旅行社；帶 q 時附上 exact／similar 相似提示。
     */
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $all = Agency::orderBy('name')->get();

        // q 為空：只回全清單，相似組留空
        if ($q === '') {
            return response()->json([
                'data' => [
                    'items' => $all,
                    'exact' => [],
                    'similar' => [],
                ],
            ]);
        }

        // q 非空：以 name 欄比對，分出完全相同與相似
        $m = $this->matcher->match($q, $all, 'name');

        return response()->json([
            'data' => [
                'items' => $all,
                'exact' => $m['exact']->values(),
                'similar' => $m['similar']->values(),
            ],
        ]);
    }

    /**
     * 建立旅行社。
     */
    public function store(StoreAgencyRequest $request): JsonResponse
    {
        $agency = Agency::create($request->validated());

        return response()->json(['data' => $agency], 201);
    }

    /**
     * 更新旅行社。
     */
    public function update(UpdateAgencyRequest $request, Agency $agency): JsonResponse
    {
        $agency->update($request->validated());

        return response()->json(['data' => $agency]);
    }

    /**
     * 刪除旅行社（DB cascade 會一併刪除其窗口）。
     */
    public function destroy(Agency $agency): JsonResponse
    {
        $agency->delete();

        return response()->json(['message' => '已刪除']);
    }
}
