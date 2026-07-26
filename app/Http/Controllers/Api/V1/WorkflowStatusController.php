<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\WorkflowStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 訂單作業流程狀態（workflow_statuses）清單與自增。
 *
 * 主表狀態下拉可即時自增新選項；排序以 sort 小→大呈現。
 */
class WorkflowStatusController extends Controller
{
    /**
     * 依 sort（再 id）排序列出所有流程狀態。
     */
    public function index(): JsonResponse
    {
        $items = WorkflowStatus::orderBy('sort')->orderBy('id')->get();

        return response()->json(['data' => $items]);
    }

    /**
     * 新增流程狀態；未指定 sort 時預設接在最後（現有最大 sort ＋1）。
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:workflow_statuses,name'],
            'sort' => ['sometimes', 'nullable', 'integer'],
        ]);

        // sort 未帶或為 null：接在最後
        if (! array_key_exists('sort', $validated) || $validated['sort'] === null) {
            $validated['sort'] = (int) (WorkflowStatus::max('sort') ?? 0) + 1;
        }

        $status = WorkflowStatus::create($validated);

        return response()->json(['data' => $status], 201);
    }
}
