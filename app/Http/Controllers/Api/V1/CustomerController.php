<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\SimilarityMatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 客人（customers）清單與歸戶相似建議。
 *
 * 建立訂單／填客名時打字即時比對既有客人，防止重複建檔（事後可再「合併客人」補救）。
 * 相似邏輯沿用 SimilarityMatcher，回應結構比照 AgencyController。
 */
class CustomerController extends Controller
{
    // 注入相似度比對器（歸戶相似提示）
    public function __construct(private SimilarityMatcher $matcher) {}

    /**
     * 列出客人；帶 q 時附上 exact／similar 歸戶建議。
     */
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $all = Customer::orderBy('name')->get();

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
     * 建立客人（名字可重複，重複由事後合併處理，不設唯一約束）。
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
        ]);

        $customer = Customer::create($validated);

        return response()->json(['data' => $customer], 201);
    }
}
