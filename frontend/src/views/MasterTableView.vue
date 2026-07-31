<script setup>
// 區塊 2 客人報名表主表（唯一主表）。互動模型改版：
// 主表列「唯讀」，只顯示重點欄＋應收/應付/利潤摘要＋取消快速切換；
// 點任一列開「訂單編輯 dialog」承載全部欄位／三型 9 欄／extras／金額編輯。
// 金額全由後端 OrderCalculator 算好（calc），前端只顯示（千分位），不計算。
import { computed, onMounted, ref } from 'vue'
import { storeToRefs } from 'pinia'
import { useOrdersStore } from '../stores/orders'
import { useBasicDataStore } from '../stores/basicData'
import { useUiStore } from '../stores/ui'
import NewOrderDialog from '../components/NewOrderDialog.vue'
import OrderEditDialog from '../components/OrderEditDialog.vue'
import { ORDER_STATUSES } from '../constants/order'
import { dateToYmd, ymdToDate } from '../utils/date'

const store = useOrdersStore()
const basic = useBasicDataStore()
const ui = useUiStore()

const { orders, filters, sort, loading, workflowStatuses } = storeToRefs(store)
const { agencies } = storeToRefs(basic)

// 千分位；calc/空值一律安全顯示。
const fmt = (v) => Number(v ?? 0).toLocaleString('en-US')

// 狀態下拉基底（決策 7 固定清單）；dialog 內以 combobox 併入清單外現值。
const statusOptions = computed(() => [...ORDER_STATUSES])

// 作業流程名稱對照（列上顯示流程名）。
const workflowNameById = computed(() => {
  const m = {}
  for (const w of workflowStatuses.value || []) m[w.id] = w.name
  return m
})

onMounted(async () => {
  try {
    await Promise.all([
      store.fetchOrders(),
      store.fetchWorkflowStatuses(),
      basic.fetchAgencies('').catch(() => {}),
    ])
  } catch (e) {
    ui.error(e?.response?.data?.message || '載入主表失敗')
  }
})

// --- 隱藏已取消（前端過濾）＋顯示層彙總 ---------------------------
const hideCancelled = ref(false)
const displayedOrders = computed(() =>
  hideCancelled.value ? (orders.value || []).filter((o) => !o.cancelled) : orders.value || [],
)
// tfoot 合計＝對「篩選＋隱藏取消後」清單前端加總（顯示層彙總，非計算金額）。
const totals = computed(() => {
  let receivable = 0
  let payable = 0
  let profit = 0
  for (const o of displayedOrders.value) {
    receivable += Number(o.calc?.receivable ?? 0)
    payable += Number(o.calc?.payable ?? 0)
    profit += o.cancelled ? 0 : Number(o.calc?.profit ?? 0)
  }
  return { receivable, payable, profit }
})

// --- 狀態 chip 色階（docs/設計規範-UI.md §1／§6；未知值中性 fallback）---
const STATUS_COLORS = {
  詢價中: ['#EEF1F5', '#475569'],
  收訂金中: ['#E0F2FE', '#0369A1'],
  已付訂金: ['#E0E7FF', '#4338CA'],
  請收尾款: ['#FEF3C7', '#B45309'],
  已付尾款: ['#DCFCE7', '#15803D'],
  退款中: ['#FCE7F3', '#BE185D'],
}
function statusStyle(order) {
  if (order.cancelled) return { backgroundColor: '#F2F3F5', color: '#94A3B8' }
  const [bg, fg] = STATUS_COLORS[order.status] || ['#F1F5F9', '#475569']
  return { backgroundColor: bg, color: fg }
}

// --- 利潤顯示（取消恆 0；正綠負紅）-------------------------------
function profitValue(order) {
  return order.cancelled ? 0 : Number(order.calc?.profit ?? 0)
}
function profitText(order) {
  const p = profitValue(order)
  return p > 0 ? `+${fmt(p)}` : fmt(p)
}
function profitStyle(order) {
  const p = profitValue(order)
  if (order.cancelled || p === 0) return { color: '#94A3B8' }
  return { color: p > 0 ? '#15803D' : '#C0392B' }
}

// --- 排序（欄頭點擊；只白名單欄可點）-----------------------------
// 白名單：depart_date/order_no/destination/group_code/status。
function toggleSort(by) {
  const dir = sort.value.by === by && sort.value.dir === 'asc' ? 'desc' : 'asc'
  store.setSort(by, dir)
}
function sortMark(by) {
  if (sort.value.by !== by) return ''
  return sort.value.dir === 'asc' ? ' ▲' : ' ▼'
}

// --- 篩選／搜尋 ----------------------------------------------------
let qTimer = null
function onSearchInput(v) {
  clearTimeout(qTimer)
  qTimer = setTimeout(() => store.setFilter({ q: v || '' }), 300)
}
function resetFilters() {
  store.setFilter({ status: [], date_from: null, date_to: null, agency_id: null, q: '' })
}

// --- 出發日期區間（單一 range 日期輸入）--------------------------
// VDateInput multiple="range" 的 v-model 為 Date 陣列（區間內各日）；取首尾寫回 date_from/date_to。
function expandRange(from, to) {
  const out = []
  const end = new Date(to)
  for (const d = new Date(from); d <= end; d.setDate(d.getDate() + 1)) out.push(new Date(d))
  return out
}
const dateRangeModel = computed(() => {
  const { date_from, date_to } = filters.value
  if (!date_from || !date_to) return []
  return expandRange(ymdToDate(date_from), ymdToDate(date_to))
})
function onDateRange(v) {
  const arr = (Array.isArray(v) ? v : v ? [v] : []).filter(Boolean).map((d) => new Date(d))
  if (!arr.length) {
    store.setFilter({ date_from: null, date_to: null })
    return
  }
  arr.sort((a, b) => a - b)
  store.setFilter({ date_from: dateToYmd(arr[0]), date_to: dateToYmd(arr[arr.length - 1]) })
}

// --- 取消／復原（列上即時切換）-----------------------------------
async function toggleCancel(order) {
  const next = !order.cancelled
  try {
    await store.cancelOrder(order.id, next)
    if (next) ui.warn('已取消訂單', { icon: 'mdi-cancel' })
    else ui.success('已復原訂單', { icon: 'mdi-restore' })
  } catch (e) {
    ui.error(e?.response?.data?.message || '切換取消失敗')
  }
}

// --- 點列開訂單編輯 dialog ---------------------------------------
const editOpen = ref(false)
const editOrder = ref(null)
function openEdit(order) {
  editOrder.value = order
  editOpen.value = true
}

// --- 作業流程管理（決策 8：可自增下拉）----------------------------
const wfDialog = ref(false)
const wfNewName = ref('')
async function addWorkflow() {
  const name = wfNewName.value.trim()
  if (!name) return
  try {
    await store.createWorkflowStatus(name)
    wfNewName.value = ''
    ui.success('已新增作業流程')
  } catch (e) {
    ui.error(e?.response?.data?.message || '新增作業流程失敗')
  }
}
const wfEditingId = ref(null)
const wfEditName = ref('')
function startEditWorkflow(w) {
  wfEditingId.value = w.id
  wfEditName.value = w.name
}
function cancelEditWorkflow() {
  wfEditingId.value = null
  wfEditName.value = ''
}
async function saveEditWorkflow(w) {
  const trimmed = wfEditName.value.trim()
  if (!trimmed || trimmed === w.name) {
    cancelEditWorkflow()
    return
  }
  try {
    await store.updateWorkflowStatus(w.id, { name: trimmed })
    ui.success('已更新作業流程')
    cancelEditWorkflow()
  } catch (e) {
    ui.error(e?.response?.data?.message || '更新作業流程失敗')
  }
}
async function removeWorkflow(w) {
  try {
    await store.deleteWorkflowStatus(w.id)
    ui.success('已刪除作業流程')
  } catch (e) {
    // 409（使用中禁刪）已由 api 攔截器顯示訊息，此處不重複提示。
    if (e?.response?.status !== 409) ui.error(e?.response?.data?.message || '刪除作業流程失敗')
  }
}

// --- 新增訂單 ------------------------------------------------------
const newDialog = ref(false)
async function onCreated() {
  ui.success('已建立訂單')
  // 重抓以套用後端排序（新單擺到正確位置）。
  try {
    await store.fetchOrders()
  } catch {
    /* 忽略：清單稍後仍可手動刷新 */
  }
}
</script>

<template>
  <v-container fluid class="pa-4">
    <!-- 工具列：搜尋／篩選／新增 -->
    <div class="d-flex flex-wrap align-center ga-2 mb-4">
      <v-text-field
        :model-value="filters.q"
        label="搜尋訂單編號／團號／客名／出發日"
        density="compact"
        hide-details
        clearable
        style="min-width: 300px; max-width: 400px"
        prepend-inner-icon="mdi-magnify"
        @update:model-value="onSearchInput"
      />
      <v-select
        :model-value="filters.status"
        :items="statusOptions"
        label="狀態篩選"
        density="compact"
        hide-details
        multiple
        chips
        closable-chips
        clearable
        style="min-width: 180px; max-width: 240px"
        @update:model-value="(v) => store.setFilter({ status: v || [] })"
      />
      <v-date-input
        :model-value="dateRangeModel"
        multiple="range"
        label="出發日期區間"
        density="compact"
        hide-details
        clearable
        prepend-icon=""
        prepend-inner-icon="$calendar"
        style="max-width: 260px"
        @update:model-value="onDateRange"
      />
      <v-autocomplete
        :model-value="filters.agency_id"
        :items="agencies"
        item-title="name"
        item-value="id"
        label="全部旅行社"
        density="compact"
        hide-details
        clearable
        style="min-width: 180px; max-width: 240px"
        @update:model-value="(v) => store.setFilter({ agency_id: v || null })"
      />
      <v-btn variant="text" color="primary" size="small" @click="resetFilters">清除篩選</v-btn>
      <v-spacer />
      <v-btn variant="tonal" size="small" prepend-icon="mdi-cog-outline" @click="wfDialog = true">
        作業流程
      </v-btn>
      <v-btn color="primary" prepend-icon="mdi-plus" data-test="new-order-btn" @click="newDialog = true">
        新增訂單
      </v-btn>
    </div>

    <v-progress-linear v-if="loading" indeterminate color="primary" class="mb-1" />

    <!-- 主表卡片 -->
    <v-card>
      <div class="table-head d-flex align-center flex-wrap ga-3 px-4 py-3">
        <span class="table-title">客人報名表</span>
        <span class="table-count">共 {{ displayedOrders.length }} 筆</span>
        <span class="table-hint">點任一列開啟訂單編輯</span>
        <v-spacer />
        <v-checkbox
          v-model="hideCancelled"
          label="隱藏已取消"
          density="compact"
          hide-details
        />
      </div>

      <div class="master-table-wrap">
        <table class="master-table">
          <thead>
            <tr>
              <th class="sticky-col col-depart sortable" @click="toggleSort('depart_date')">出發日{{ sortMark('depart_date') }}</th>
              <th class="sticky-col col-order sortable" @click="toggleSort('order_no')">訂單編號{{ sortMark('order_no') }}</th>
              <th class="sticky-col col-customer">客人</th>
              <th>旅行社</th>
              <th>訂單業務</th>
              <th class="sortable" @click="toggleSort('group_code')">團號{{ sortMark('group_code') }}</th>
              <th class="sortable" @click="toggleSort('destination')">目的地{{ sortMark('destination') }}</th>
              <th class="sortable" @click="toggleSort('status')">狀態{{ sortMark('status') }}</th>
              <th>作業流程</th>
              <th class="text-right">應收</th>
              <th class="text-right">應付</th>
              <th class="text-right">利潤</th>
              <th class="text-center">取消</th>
              <th>備註</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="order in displayedOrders"
              :key="order.id"
              class="data-row"
              :class="{ 'row-cancelled': order.cancelled }"
              role="button"
              tabindex="0"
              data-test="order-row"
              @click="openEdit(order)"
              @keydown.enter="openEdit(order)"
              @keydown.space.prevent="openEdit(order)"
            >
              <td class="sticky-col col-depart">{{ order.depart_date || '—' }}</td>
              <td class="sticky-col col-order">{{ order.order_no }}</td>
              <td class="sticky-col col-customer">{{ order.customer?.name || '—' }}</td>
              <td>{{ order.agency?.name || '—' }}</td>
              <td>{{ order.agency_contact?.line_name || '—' }}</td>
              <td>{{ order.group_code || '—' }}</td>
              <td>{{ order.destination || '—' }}</td>
              <td>
                <v-chip size="small" variant="flat" :style="statusStyle(order)">
                  {{ order.status || '—' }}
                </v-chip>
              </td>
              <td>{{ workflowNameById[order.workflow_status_id] || '—' }}</td>
              <td class="text-right amt">{{ fmt(order.calc?.receivable) }}</td>
              <td class="text-right amt">{{ fmt(order.calc?.payable) }}</td>
              <td class="text-right amt amt-profit" :style="profitStyle(order)">{{ profitText(order) }}</td>
              <td class="text-center" @click.stop @keydown.stop>
                <v-btn
                  size="x-small"
                  variant="tonal"
                  :color="order.cancelled ? 'grey' : 'error'"
                  data-test="cancel-toggle"
                  @click="toggleCancel(order)"
                >
                  {{ order.cancelled ? '復原' : '取消' }}
                </v-btn>
              </td>
              <td class="col-notes">{{ order.notes || '—' }}</td>
            </tr>
            <tr v-if="!displayedOrders.length">
              <td class="text-center text-medium-emphasis pa-6" colspan="14">
                沒有符合條件的訂單
              </td>
            </tr>
          </tbody>
          <tfoot v-if="displayedOrders.length">
            <tr class="foot-row">
              <td class="sticky-col col-depart" colspan="3">合計（{{ displayedOrders.length }} 筆）</td>
              <td colspan="6"></td>
              <td class="text-right amt">{{ fmt(totals.receivable) }}</td>
              <td class="text-right amt">{{ fmt(totals.payable) }}</td>
              <td
                class="text-right amt amt-profit"
                :style="{ color: totals.profit > 0 ? '#15803D' : totals.profit < 0 ? '#C0392B' : '#3A4453' }"
              >
                {{ totals.profit > 0 ? `+${fmt(totals.profit)}` : fmt(totals.profit) }}
              </td>
              <td colspan="2"></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </v-card>

    <!-- 新增訂單彈窗 -->
    <NewOrderDialog v-model="newDialog" @created="onCreated" />

    <!-- 訂單編輯彈窗（點列開啟）-->
    <OrderEditDialog
      v-model="editOpen"
      :order="editOrder"
      :status-options="statusOptions"
    />

    <!-- 作業流程管理（可自增）-->
    <v-dialog v-model="wfDialog" max-width="460">
      <v-card>
        <v-toolbar color="primary" density="comfortable">
          <v-toolbar-title>作業流程管理</v-toolbar-title>
          <v-btn icon="mdi-close" variant="text" @click="wfDialog = false" />
        </v-toolbar>
        <v-card-text>
          <v-list density="compact">
            <v-list-item v-for="w in workflowStatuses" :key="w.id">
              <div v-if="wfEditingId === w.id" class="d-flex align-center ga-2">
                <v-text-field
                  v-model="wfEditName"
                  density="compact"
                  hide-details
                  autofocus
                  @keyup.enter="saveEditWorkflow(w)"
                  @keyup.esc="cancelEditWorkflow"
                />
                <v-btn icon="mdi-check" size="x-small" variant="text" color="primary" @click="saveEditWorkflow(w)" />
                <v-btn icon="mdi-close" size="x-small" variant="text" @click="cancelEditWorkflow" />
              </div>
              <div v-else class="d-flex align-center ga-2">
                <div style="flex: 1 1 auto">{{ w.name }}</div>
                <v-btn icon="mdi-pencil" size="x-small" variant="text" @click="startEditWorkflow(w)" />
                <v-btn icon="mdi-delete" size="x-small" variant="text" color="error" @click="removeWorkflow(w)" />
              </div>
            </v-list-item>
            <v-list-item v-if="!workflowStatuses.length" title="（尚無作業流程）" />
          </v-list>
          <div class="d-flex ga-2 mt-2 align-center">
            <v-text-field
              v-model="wfNewName"
              label="新增作業流程名稱"
              density="compact"
              hide-details
              @keyup.enter="addWorkflow"
            />
            <v-btn color="primary" :disabled="!wfNewName.trim()" @click="addWorkflow">新增</v-btn>
          </div>
          <div class="text-caption text-medium-emphasis mt-2">使用中的流程無法刪除（後端回 409）</div>
        </v-card-text>
      </v-card>
    </v-dialog>
  </v-container>
</template>

<style scoped>
/* 卡頭 */
.table-head {
  border-bottom: 1px solid #e3e7ec;
}
.table-title {
  font-size: 15px;
  font-weight: 700;
  color: #1d2530;
}
.table-count {
  font-size: 12px;
  color: #667085;
}
.table-hint {
  font-size: 12px;
  color: #94a3b8;
}

/* 主表：全欄橫向捲動、左側基本欄凍結、欄頭排序、唯讀 */
.master-table-wrap {
  overflow: auto;
  max-height: calc(100vh - 240px);
}
table.master-table {
  border-collapse: separate;
  border-spacing: 0;
  min-width: 1500px;
  width: 100%;
  font-size: 12.5px;
  color: #1d2530;
}
.master-table th,
.master-table td {
  border-bottom: 1px solid #e3e7ec;
  padding: 0 10px;
  height: 48px;
  background: #fff;
  white-space: nowrap;
  vertical-align: middle;
  text-align: left;
}
.master-table thead th {
  position: sticky;
  top: 0;
  z-index: 2;
  background: #fafbfc;
  font-weight: 600;
  font-size: 11.5px;
  color: #3a4453;
}
.master-table thead th.sortable {
  cursor: pointer;
  user-select: none;
}
.master-table thead th.sortable:hover {
  color: #4f46e5;
}
/* 唯讀資料列可點開編輯 */
.data-row {
  cursor: pointer;
}
.data-row:hover td {
  background: #f7f8fb;
}
.data-row:focus-visible {
  outline: 2px solid #4f46e5;
  outline-offset: -2px;
}
/* 左側凍結欄 */
.sticky-col {
  position: sticky;
  z-index: 1;
}
.master-table thead th.sticky-col {
  z-index: 3;
}
.col-depart {
  left: 0;
  min-width: 110px;
}
.col-order {
  left: 110px;
  min-width: 120px;
}
.col-customer {
  left: 230px;
  min-width: 140px;
  box-shadow: 2px 0 6px rgba(16, 24, 40, 0.04);
}
/* 取消列灰化（含凍結欄）*/
.row-cancelled td {
  background: #f2f3f5 !important;
  color: #94a3b8;
}
.row-cancelled:hover td {
  background: #eceef1 !important;
}
/* 金額欄 */
.amt {
  font-variant-numeric: tabular-nums;
  color: #3a4453;
  background: #fcfcfd;
}
.amt-profit {
  font-weight: 700;
}
.col-notes {
  max-width: 220px;
  overflow: hidden;
  text-overflow: ellipsis;
}
.text-right {
  text-align: right !important;
}
.text-center {
  text-align: center !important;
}
/* tfoot 合計 */
.foot-row td {
  position: sticky;
  bottom: 0;
  z-index: 2;
  background: #f3f4f7;
  font-weight: 700;
  border-top: 1px solid #cdd4dd;
}
.foot-row td.sticky-col {
  z-index: 3;
}
</style>
