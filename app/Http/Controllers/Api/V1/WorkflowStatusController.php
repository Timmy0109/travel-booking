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

    /**
     * 修改流程狀態（改名／調整 sort）。name 唯一，忽略自身。
     */
    public function update(Request $request, WorkflowStatus $workflowStatus): JsonResponse
    {
        $validated = $request->validate([
            'name' => [
                'sometimes', 'required', 'string', 'max:255',
                'unique:workflow_statuses,name,'.$workflowStatus->id,
            ],
            'sort' => ['sometimes', 'nullable', 'integer'],
        ]);

        $workflowStatus->update($validated);

        return response()->json(['data' => $workflowStatus]);
    }

    /**
     * 刪除流程狀態；使用中（被任一訂單引用）禁刪，回 409（與旅行社／窗口參照保護一致）。
     */
    public function destroy(WorkflowStatus $workflowStatus): JsonResponse
    {
        if ($workflowStatus->orders()->exists()) {
            return response()->json(['message' => '此作業流程已被訂單使用，不可刪除'], 409);
        }

        $workflowStatus->delete();

        return response()->json(['message' => '已刪除']);
    }
}
