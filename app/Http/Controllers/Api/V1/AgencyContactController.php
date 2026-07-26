<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BasicData\StoreAgencyContactRequest;
use App\Http\Requests\BasicData\UpdateAgencyContactRequest;
use App\Models\Agency;
use App\Models\AgencyContact;
use App\Services\SimilarityMatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 訂單業務窗口（agency_contacts＝LINE 名）基礎資料 CRUD 與相似比對。
 */
class AgencyContactController extends Controller
{
    // 注入相似度比對器（同旅行社內窗口名重複提示）
    public function __construct(private SimilarityMatcher $matcher) {}

    /**
     * 列出某旅行社底下的窗口；帶 q 時附上 exact／similar 相似提示。
     */
    public function index(Request $request, Agency $agency): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $all = $agency->contacts()->orderBy('line_name')->get();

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

        // q 非空：以 line_name 欄比對，分出完全相同與相似
        $m = $this->matcher->match($q, $all, 'line_name');

        return response()->json([
            'data' => [
                'items' => $all,
                'exact' => $m['exact']->values(),
                'similar' => $m['similar']->values(),
            ],
        ]);
    }

    /**
     * 於某旅行社底下建立窗口。
     */
    public function store(StoreAgencyContactRequest $request, Agency $agency): JsonResponse
    {
        $contact = $agency->contacts()->create($request->validated());

        return response()->json(['data' => $contact], 201);
    }

    /**
     * 更新窗口。
     */
    public function update(UpdateAgencyContactRequest $request, AgencyContact $agencyContact): JsonResponse
    {
        $agencyContact->update($request->validated());

        return response()->json(['data' => $agencyContact]);
    }

    /**
     * 刪除窗口。
     *
     * 參照保護：若已被任一訂單引用則不可刪除，回 409。
     */
    public function destroy(AgencyContact $agencyContact): JsonResponse
    {
        // 被訂單引用者禁刪，避免破壞既有訂單的窗口參照
        if ($agencyContact->orders()->exists()) {
            return response()->json(['message' => '此窗口已有訂單，不可刪除'], 409);
        }

        $agencyContact->delete();

        return response()->json(['message' => '已刪除']);
    }
}
