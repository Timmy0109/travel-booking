<script setup>
// 區塊 2 客人報名表主表（唯一主表，功能正確優先、視覺日後重做）。
// 一張大表、一頁看全、格內直接編輯；不使用展開列（CLAUDE.md 禁用）。
// 金額全由後端 OrderCalculator 算好（calc），前端只顯示（加千分位），不計算。
import { computed, onMounted, ref } from 'vue'
import { storeToRefs } from 'pinia'
import { useOrdersStore } from '../stores/orders'
import { useBasicDataStore } from '../stores/basicData'
import { useUiStore } from '../stores/ui'
import EditableCell from '../components/EditableCell.vue'
import EntityPickerDialog from '../components/EntityPickerDialog.vue'
import ExtrasPanel from '../components/ExtrasPanel.vue'
import NewOrderDialog from '../components/NewOrderDialog.vue'
import { ORDER_STATUSES } from '../constants/order'
import { dateToYmd, ymdToDate } from '../utils/date'

const store = useOrdersStore()
const basic = useBasicDataStore()
const ui = useUiStore()

const { orders, filters, sort, loading, workflowStatuses } = storeToRefs(store)
const { agencies } = storeToRefs(basic)

// 千分位；calc/空值一律安全顯示。
const fmt = (v) => Number(v ?? 0).toLocaleString('en-US')

// 作業流程下拉選項（可自增，來源 store.workflowStatuses）。
const workflowOptions = computed(() =>
  (workflowStatuses.value || []).map((w) => ({ title: w.name, value: w.id })),
)

// 狀態為決策 7 固定清單，下拉只提供固定選項；現有訂單的非標準值仍能在該格 combobox 顯示。
const statusOptions = computed(() => [...ORDER_STATUSES])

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

// --- 排序（欄頭點擊）------------------------------------------------
// 後端白名單：depart_date/order_no/destination/group_code/status。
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

// --- 格內即存 ------------------------------------------------------
async function applyPatch(order, patch) {
  try {
    await store.patchOrder(order.id, patch)
  } catch (e) {
    // patchOrder 失敗不替換該列，EditableCell 顯示的仍是 store 舊值，視覺自動回滾。
    ui.error(e?.response?.data?.message || '更新失敗')
  }
}
// 數字欄清空一律視為 0（後端三型 9 欄為非負整數、非 nullable）。
function saveNumber(order, field, value) {
  applyPatch(order, { [field]: value == null ? 0 : value })
}

async function toggleCancel(order) {
  try {
    await store.cancelOrder(order.id, !order.cancelled)
  } catch (e) {
    ui.error(e?.response?.data?.message || '切換取消失敗')
  }
}

// --- 額外費/成本明細（每列一入口）---------------------------------
const extrasDialog = ref({ open: false, order: null })
function openExtras(order) {
  extrasDialog.value = { open: true, order }
}
function refreshExtrasOrder(id) {
  extrasDialog.value.order = (orders.value || []).find((o) => o.id === id) || null
}
async function onExtraAdd(payload) {
  const o = extrasDialog.value.order
  if (!o) return
  try {
    await store.addExtra(o.id, payload)
    refreshExtrasOrder(o.id)
  } catch (e) {
    ui.error(e?.response?.data?.message || '新增明細失敗')
  }
}
async function onExtraRemove(extraId) {
  const o = extrasDialog.value.order
  if (!o) return
  try {
    await store.deleteExtra(extraId, o.id)
    refreshExtrasOrder(o.id)
  } catch (e) {
    ui.error(e?.response?.data?.message || '刪除明細失敗')
  }
}
function extrasTotals(order) {
  const ex = order.extras || []
  const fee = ex.filter((e) => e.kind === 'fee').reduce((s, e) => s + Number(e.amount || 0), 0)
  const cost = ex.filter((e) => e.kind === 'cost').reduce((s, e) => s + Number(e.amount || 0), 0)
  return { fee, cost }
}

// --- 歸戶類欄（客人／旅行社／窗口）以彈窗選擇 ----------------------
const picker = ref({ open: false, type: null, order: null, title: '', labelKey: 'name', current: null })
const pickerItems = ref([])
const pickerSuggest = ref({ exact: [], similar: [] })

function openPicker(type, order) {
  if (type === 'contact' && !order.agency_id) {
    ui.error('請先選擇旅行社，才能挑選其訂單業務窗口')
    return
  }
  const conf = {
    customer: { title: '選擇客人', labelKey: 'name', current: order.customer },
    agency: { title: '選擇旅行社', labelKey: 'name', current: order.agency },
    contact: { title: '選擇訂單業務窗口', labelKey: 'line_name', current: order.agency_contact },
  }[type]
  pickerItems.value = []
  pickerSuggest.value = { exact: [], similar: [] }
  picker.value = { open: true, type, order, ...conf }
}

async function onPickerSearch(q) {
  const { type, order } = picker.value
  const term = (q || '').trim()
  if (!term) {
    pickerItems.value = []
    pickerSuggest.value = { exact: [], similar: [] }
    return
  }
  try {
    let r
    if (type === 'customer') r = await store.searchCustomers(term)
    else if (type === 'agency') r = await basic.searchAgencies(term)
    else r = await basic.searchContacts(order.agency_id, term)
    pickerItems.value = r.items ?? []
    pickerSuggest.value = { exact: r.exact ?? [], similar: r.similar ?? [] }
  } catch (e) {
    ui.error('搜尋失敗')
  }
}

async function onPickerSelect(item) {
  const { type, order } = picker.value
  const patch =
    type === 'customer'
      ? { customer_id: item.id }
      : type === 'agency'
        ? { agency_id: item.id, agency_contact_id: null } // 換旅行社，舊窗口失效一併清空
        : { agency_contact_id: item.id }
  await applyPatch(order, patch)
}

async function onPickerCreate(name) {
  const { type, order } = picker.value
  try {
    if (type === 'customer') {
      const c = await store.createCustomer(name)
      await applyPatch(order, { customer_id: c.id })
    } else if (type === 'agency') {
      const a = await basic.createAgency({ name })
      await applyPatch(order, { agency_id: a.id, agency_contact_id: null })
    } else {
      const c = await basic.createContact(order.agency_id, { line_name: name })
      await applyPatch(order, { agency_contact_id: c.id })
    }
  } catch (e) {
    ui.error(e?.response?.data?.message || '建立失敗')
  }
}

// --- 作業流程管理（決策 8：可自增下拉）----------------------------
const wfDialog = ref(false)
const wfNewName = ref('')
async function addWorkflow() {
  const name = wfNewName.value.trim()
  if (!name) return
  try {
    await store.createWorkflowStatus(name)
    await store.fetchWorkflowStatuses()
    wfNewName.value = ''
    ui.success('已新增作業流程')
  } catch (e) {
    ui.error(e?.response?.data?.message || '新增作業流程失敗')
  }
}
// 改名採「按鈕→輸入框→儲存」，不點擊即改，避免誤動。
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
  <v-container fluid class="pa-3">
    <!-- 工具列：搜尋／篩選／新增 -->
    <div class="d-flex flex-wrap align-center ga-2 mb-3">
      <v-text-field
        :model-value="filters.q"
        label="全域搜尋（訂單編號／團號／客名／出發日）"
        density="compact"
        variant="outlined"
        hide-details
        clearable
        style="min-width: 320px; max-width: 420px"
        prepend-inner-icon="mdi-magnify"
        @update:model-value="onSearchInput"
      />
      <v-select
        :model-value="filters.status"
        :items="statusOptions"
        label="狀態篩選"
        density="compact"
        variant="outlined"
        hide-details
        multiple
        clearable
        style="min-width: 160px; max-width: 220px"
        @update:model-value="(v) => store.setFilter({ status: v || [] })"
      />
      <v-date-input
        :model-value="ymdToDate(filters.date_from)"
        label="出發日 起"
        input-format="yyyy-mm-dd"
        density="compact"
        variant="outlined"
        hide-details
        clearable
        prepend-icon=""
        prepend-inner-icon="$calendar"
        style="max-width: 190px"
        @update:model-value="(v) => store.setFilter({ date_from: dateToYmd(v) })"
      />
      <v-date-input
        :model-value="ymdToDate(filters.date_to)"
        label="出發日 迄"
        input-format="yyyy-mm-dd"
        density="compact"
        variant="outlined"
        hide-details
        clearable
        prepend-icon=""
        prepend-inner-icon="$calendar"
        style="max-width: 190px"
        @update:model-value="(v) => store.setFilter({ date_to: dateToYmd(v) })"
      />
      <v-autocomplete
        :model-value="filters.agency_id"
        :items="agencies"
        item-title="name"
        item-value="id"
        label="旅行社篩選"
        density="compact"
        variant="outlined"
        hide-details
        clearable
        style="min-width: 180px; max-width: 240px"
        @update:model-value="(v) => store.setFilter({ agency_id: v || null })"
      />
      <v-btn variant="text" size="small" @click="resetFilters">清除篩選</v-btn>
      <v-spacer />
      <v-btn variant="tonal" size="small" prepend-icon="mdi-cog" @click="wfDialog = true">
        作業流程
      </v-btn>
      <v-btn color="primary" prepend-icon="mdi-plus" data-test="new-order-btn" @click="newDialog = true">
        新增訂單
      </v-btn>
    </div>

    <v-progress-linear v-if="loading" indeterminate color="primary" class="mb-1" />

    <!-- 主表：全欄橫向捲動、左側基本欄凍結、欄頭排序、格內編輯 -->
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
            <th class="text-right">大人數</th>
            <th class="text-right">大人客報</th>
            <th class="text-right">大人NET</th>
            <th class="text-right">不佔數</th>
            <th class="text-right">不佔客報</th>
            <th class="text-right">不佔NET</th>
            <th class="text-right">嬰兒數</th>
            <th class="text-right">嬰兒客報</th>
            <th class="text-right">嬰兒NET</th>
            <th class="sortable" @click="toggleSort('status')">狀態{{ sortMark('status') }}</th>
            <th>作業流程</th>
            <th>額外費/成本</th>
            <th class="text-right">應收</th>
            <th class="text-right">應付</th>
            <th class="text-right">利潤</th>
            <th>取消</th>
            <th>備註</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="order in orders" :key="order.id" :class="{ 'row-cancelled': order.cancelled }">
            <!-- 凍結三欄 -->
            <td class="sticky-col col-depart">
              <EditableCell :model-value="order.depart_date" type="date" @save="(v) => applyPatch(order, { depart_date: v })" />
            </td>
            <td class="sticky-col col-order">{{ order.order_no }}</td>
            <td class="sticky-col col-customer">
              <span class="cell-clickable" @click="openPicker('customer', order)">
                {{ order.customer?.name || '—' }}
              </span>
            </td>
            <!-- 其餘欄 -->
            <td>
              <span class="cell-clickable" @click="openPicker('agency', order)">
                {{ order.agency?.name || '—' }}
              </span>
            </td>
            <td>
              <span class="cell-clickable" @click="openPicker('contact', order)">
                {{ order.agency_contact?.line_name || '—' }}
              </span>
            </td>
            <td>
              <EditableCell :model-value="order.group_code" type="text" @save="(v) => applyPatch(order, { group_code: v })" />
            </td>
            <td>
              <EditableCell :model-value="order.destination" type="text" @save="(v) => applyPatch(order, { destination: v })" />
            </td>
            <!-- 三型 9 欄 -->
            <td><EditableCell :model-value="order.adult_qty" type="number" @save="(v) => saveNumber(order, 'adult_qty', v)" /></td>
            <td><EditableCell :model-value="order.adult_sell" type="number" @save="(v) => saveNumber(order, 'adult_sell', v)" /></td>
            <td><EditableCell :model-value="order.adult_net" type="number" @save="(v) => saveNumber(order, 'adult_net', v)" /></td>
            <td><EditableCell :model-value="order.no_bed_qty" type="number" @save="(v) => saveNumber(order, 'no_bed_qty', v)" /></td>
            <td><EditableCell :model-value="order.no_bed_sell" type="number" @save="(v) => saveNumber(order, 'no_bed_sell', v)" /></td>
            <td><EditableCell :model-value="order.no_bed_net" type="number" @save="(v) => saveNumber(order, 'no_bed_net', v)" /></td>
            <td><EditableCell :model-value="order.infant_qty" type="number" @save="(v) => saveNumber(order, 'infant_qty', v)" /></td>
            <td><EditableCell :model-value="order.infant_sell" type="number" @save="(v) => saveNumber(order, 'infant_sell', v)" /></td>
            <td><EditableCell :model-value="order.infant_net" type="number" @save="(v) => saveNumber(order, 'infant_net', v)" /></td>
            <!-- 狀態（自由字串，combobox 可選既有或輸入新）-->
            <td class="cell-select">
              <v-combobox
                :model-value="order.status"
                :items="statusOptions"
                density="compact"
                variant="plain"
                hide-details
                @update:model-value="(v) => applyPatch(order, { status: v || null })"
              />
            </td>
            <!-- 作業流程（可自增下拉）-->
            <td class="cell-select">
              <v-select
                :model-value="order.workflow_status_id"
                :items="workflowOptions"
                density="compact"
                variant="plain"
                hide-details
                clearable
                @update:model-value="(v) => applyPatch(order, { workflow_status_id: v })"
              />
            </td>
            <!-- 額外費/成本入口 -->
            <td>
              <v-btn size="x-small" variant="tonal" @click="openExtras(order)">
                代收 {{ fmt(extrasTotals(order).fee) }} / 自吸 {{ fmt(extrasTotals(order).cost) }}
              </v-btn>
            </td>
            <!-- calc（後端算好，前端只顯示）-->
            <td class="text-right">{{ fmt(order.calc?.receivable) }}</td>
            <td class="text-right">{{ fmt(order.calc?.payable) }}</td>
            <td class="text-right">{{ fmt(order.calc?.profit) }}</td>
            <!-- 取消切換 -->
            <td>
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
            <td>
              <EditableCell :model-value="order.notes" type="text" @save="(v) => applyPatch(order, { notes: v })" />
            </td>
          </tr>
          <tr v-if="!orders.length">
            <td class="text-center text-medium-emphasis pa-4" colspan="24">無資料</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- 新增訂單彈窗 -->
    <NewOrderDialog v-model="newDialog" @created="onCreated" />

    <!-- 作業流程管理（可自增；視覺日後由 claude-design 重做）-->
    <v-dialog v-model="wfDialog" max-width="440">
      <v-card>
        <v-card-title>作業流程管理</v-card-title>
        <v-card-text>
          <v-list density="compact">
            <v-list-item v-for="w in workflowStatuses" :key="w.id">
              <!-- 編輯模式：按下編輯鈕後才出現輸入框 -->
              <div v-if="wfEditingId === w.id" class="d-flex align-center ga-2">
                <v-text-field
                  v-model="wfEditName"
                  density="compact"
                  variant="outlined"
                  hide-details
                  autofocus
                  @keyup.enter="saveEditWorkflow(w)"
                  @keyup.esc="cancelEditWorkflow"
                />
                <v-btn icon="mdi-check" size="x-small" variant="text" color="primary" @click="saveEditWorkflow(w)" />
                <v-btn icon="mdi-close" size="x-small" variant="text" @click="cancelEditWorkflow" />
              </div>
              <!-- 顯示模式：名稱＋編輯鈕＋刪除鈕 -->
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
              variant="outlined"
              hide-details
              @keyup.enter="addWorkflow"
            />
            <v-btn color="primary" :disabled="!wfNewName.trim()" @click="addWorkflow">新增</v-btn>
          </div>
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" @click="wfDialog = false">關閉</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- 歸戶類選擇彈窗（客人／旅行社／窗口共用一個實例）-->
    <EntityPickerDialog
      v-model="picker.open"
      :title="picker.title"
      :current="picker.current"
      :label-key="picker.labelKey"
      :items="pickerItems"
      :suggest="pickerSuggest"
      @search="onPickerSearch"
      @select="onPickerSelect"
      @create="onPickerCreate"
    />

    <!-- 額外費/成本明細彈窗 -->
    <v-dialog v-model="extrasDialog.open" max-width="600">
      <v-card>
        <v-card-title>額外費/成本 — {{ extrasDialog.order?.order_no }}</v-card-title>
        <v-card-text>
          <ExtrasPanel
            v-if="extrasDialog.order"
            :order-id="extrasDialog.order.id"
            :extras="extrasDialog.order.extras || []"
            @add="onExtraAdd"
            @remove="onExtraRemove"
          />
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" @click="extrasDialog.open = false">關閉</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-container>
</template>

<style scoped>
/* 功能可用即可，視覺日後以設計工具重做。 */
.master-table-wrap {
  overflow: auto;
  max-height: calc(100vh - 200px);
  border: 1px solid #ddd;
}
table.master-table {
  border-collapse: separate;
  border-spacing: 0;
  min-width: 2400px;
  font-size: 13px;
}
.master-table th,
.master-table td {
  border-bottom: 1px solid #eee;
  border-right: 1px solid #f2f2f2;
  padding: 2px 6px;
  background: #fff;
  white-space: nowrap;
  vertical-align: middle;
}
.master-table thead th {
  position: sticky;
  top: 0;
  z-index: 2;
  background: #fafafa;
  font-weight: 600;
  text-align: left;
}
.master-table thead th.sortable {
  cursor: pointer;
  user-select: none;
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
  width: 120px;
  min-width: 120px;
}
.col-order {
  left: 120px;
  width: 120px;
  min-width: 120px;
}
.col-customer {
  left: 240px;
  width: 150px;
  min-width: 150px;
}
/* 取消列變灰（含凍結欄）；!important 蓋過各欄預設白底 */
.row-cancelled td {
  background: #ececec !important;
  color: #999;
}
.cell-clickable {
  cursor: pointer;
  color: #1565c0;
  display: inline-block;
  width: 100%;
}
.cell-select {
  min-width: 130px;
}
.text-right {
  text-align: right;
}
</style>
