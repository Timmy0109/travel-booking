<?php

namespace App\Http\Resources;

use App\Services\OrderCalculator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 主表每列訂單的回應形狀（前端 v-data-table 依此，勿隨意增刪頂層鍵）。
 *
 * calc 一律由後端 OrderCalculator 即時算出（不落庫），前端只顯示不計算。
 * 關聯（agency/agencyContact/customer/workflowStatus/extras）建議在 controller 先 eager load；
 * 未載入時此處會延遲載入，仍能正確產出，但列表請務必 with() 以免 N+1。
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // 金流計算欄位：三型客報/NET × 人數 ＋ extras，取消單利潤歸 0（詳見 OrderCalculator）
        $calc = app(OrderCalculator::class)->calculate($this->resource);

        return [
            'id' => $this->id,
            'order_no' => $this->order_no,
            'depart_date' => optional($this->depart_date)->format('Y-m-d'),
            'destination' => $this->destination,
            'group_code' => $this->group_code,

            'agency_id' => $this->agency_id,
            'agency_contact_id' => $this->agency_contact_id,
            'customer_id' => $this->customer_id,
            'workflow_status_id' => $this->workflow_status_id,

            // 三型人數
            'adult_qty' => (int) $this->adult_qty,
            'no_bed_qty' => (int) $this->no_bed_qty,
            'infant_qty' => (int) $this->infant_qty,
            // 三型客報
            'adult_sell' => (int) $this->adult_sell,
            'no_bed_sell' => (int) $this->no_bed_sell,
            'infant_sell' => (int) $this->infant_sell,
            // 三型 NET
            'adult_net' => (int) $this->adult_net,
            'no_bed_net' => (int) $this->no_bed_net,
            'infant_net' => (int) $this->infant_net,

            'status' => $this->status,
            'cancelled' => (bool) $this->cancelled,
            'notes' => $this->notes,
            'updated_at' => optional($this->updated_at)->toIso8601String(),

            // 關聯精簡物件（供主表顯示名稱、下拉回填）
            'agency' => $this->agency ? [
                'id' => $this->agency->id,
                'name' => $this->agency->name,
            ] : null,
            'agency_contact' => $this->agencyContact ? [
                'id' => $this->agencyContact->id,
                'line_name' => $this->agencyContact->line_name,
            ] : null,
            'customer' => $this->customer ? [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
            ] : null,
            'workflow_status' => $this->workflowStatus ? [
                'id' => $this->workflowStatus->id,
                'name' => $this->workflowStatus->name,
            ] : null,
            'extras' => $this->extras->map(fn ($extra): array => [
                'id' => $extra->id,
                'kind' => $extra->kind,
                'name' => $extra->name,
                'amount' => (int) $extra->amount,
            ])->values(),

            'calc' => $calc,
        ];
    }
}
