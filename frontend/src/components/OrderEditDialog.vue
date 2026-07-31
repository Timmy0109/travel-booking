<script setup>
// 訂單編輯 dialog（互動模型改版：主表列唯讀，點列開此 dialog 編輯全部欄位）。
// 金額一律後端算、前端只顯示：dialog 內所有欄位／三型 9 欄／extras 皆「本地暫存」，
// 按「儲存」一次送出（欄位/9 欄走 patchOrder；extras 差異走 addExtra/updateExtra/deleteExtra），
// 完成後以回傳 order 的 calc 更新顯示。過程中不前端算金額、不即時預覽。
// 取消訂單為即時動作（cancelOrder），與儲存分離。
import { computed, reactive, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useOrdersStore } from '../stores/orders'
import { useBasicDataStore } from '../stores/basicData'
import { useUiStore } from '../stores/ui'
import EntityAutocomplete from './EntityAutocomplete.vue'
import { ymdToDate, dateToYmd } from '../utils/date'

const props = defineProps({
  modelValue: { type: Boolean, default: false }, // dialog 開關
  order: { type: Object, default: null }, // 該列訂單
  statusOptions: { type: Array, default: () => [] }, // 狀態下拉基底（字串陣列）
})
const emit = defineEmits(['update:modelValue', 'updated', 'cancelled'])

const store = useOrdersStore()
const basic = useBasicDataStore()
const ui = useUiStore()
const { workflowStatuses } = storeToRefs(store)

const open = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
})
function close() {
  open.value = false
}

// 狀態 chip 生命週期色階（docs/設計規範-UI.md §1／§6）；未知值用中性 fallback。
const STATUS_COLORS = {
  詢價中: ['#EEF1F5', '#475569'],
  收訂金中: ['#E0F2FE', '#0369A1'],
  已付訂金: ['#E0E7FF', '#4338CA'],
  請收尾款: ['#FEF3C7', '#B45309'],
  已付尾款: ['#DCFCE7', '#15803D'],
  退款中: ['#FCE7F3', '#BE185D'],
}
function statusStyle(status, cancelled) {
  if (cancelled) return { backgroundColor: '#F2F3F5', color: '#94A3B8' }
  const [bg, fg] = STATUS_COLORS[status] || ['#F1F5F9', '#475569']
  return { backgroundColor: bg, color: fg }
}

const NUM_FIELDS = [
  'adult_qty', 'adult_sell', 'adult_net',
  'no_bed_qty', 'no_bed_sell', 'no_bed_net',
  'infant_qty', 'infant_sell', 'infant_net',
]
const NINE_GROUPS = [
  { label: '大人', qty: 'adult_qty', sell: 'adult_sell', net: 'adult_net' },
  { label: '不佔床', qty: 'no_bed_qty', sell: 'no_bed_sell', net: 'no_bed_net' },
  { label: '嬰兒', qty: 'infant_qty', sell: 'infant_sell', net: 'infant_net' },
]

const num = (v) => {
  const n = Number(v)
  return Number.isFinite(n) ? n : 0
}
const fmt = (v) => Number(v ?? 0).toLocaleString('en-US')

// --- 本地暫存表單（seed 自 props.order；儲存後以回傳 order 重新 seed）--------
const currentOrder = ref(null)
const form = reactive({
  depart_date: null, // VDateInput 用 Date 物件
  destination: '',
  group_code: '',
  notes: '',
  status: '',
  workflow_status_id: null,
  customer_id: null,
  agency_id: null,
  agency_contact_id: null,
  adult_qty: 0, adult_sell: 0, adult_net: 0,
  no_bed_qty: 0, no_bed_sell: 0, no_bed_net: 0,
  infant_qty: 0, infant_sell: 0, infant_net: 0,
})

// 歸戶三欄：各自本地 items/suggest/選定物件（勿綁 basicData 全域 contacts，避免與基礎資料頁 cross-talk）。
const customerItems = ref([])
const customerSuggest = ref({ exact: [], similar: [] })
const customerObj = ref(null)
const agencyItems = ref([])
const agencySuggest = ref({ exact: [], similar: [] })
const agencyObj = ref(null)
const contactItems = ref([])
const contactSuggest = ref({ exact: [], similar: [] })
const contactObj = ref(null)

// extras 本地暫存（含刪除清單），儲存時與原始比對算差異。
const originalExtras = ref([])
const localExtras = ref([])
const deletedExtraIds = ref([])
let extraKeySeq = 0

// 讓已選物件在搜尋回填後仍留在 items 裡（否則 v-autocomplete 顯示不出已選名）。
function mergeSelected(list, obj) {
  if (obj && !list.some((i) => i.id === obj.id)) return [obj, ...list]
  return list
}

function seed(order) {
  currentOrder.value = order
  if (!order) return
  form.depart_date = order.depart_date ? ymdToDate(order.depart_date) : null
  form.destination = order.destination ?? ''
  form.group_code = order.group_code ?? ''
  form.notes = order.notes ?? ''
  form.status = order.status ?? ''
  form.workflow_status_id = order.workflow_status_id ?? null
  form.customer_id = order.customer_id ?? null
  form.agency_id = order.agency_id ?? null
  form.agency_contact_id = order.agency_contact_id ?? null
  for (const f of NUM_FIELDS) form[f] = order[f] ?? 0

  customerObj.value = order.customer ?? null
  agencyObj.value = order.agency ?? null
  contactObj.value = order.agency_contact ?? null
  customerItems.value = order.customer ? [order.customer] : []
  agencyItems.value = order.agency ? [order.agency] : []
  contactItems.value = order.agency_contact ? [order.agency_contact] : []
  customerSuggest.value = { exact: [], similar: [] }
  agencySuggest.value = { exact: [], similar: [] }
  contactSuggest.value = { exact: [], similar: [] }

  originalExtras.value = (order.extras || []).map((e) => ({ ...e }))
  localExtras.value = (order.extras || []).map((e) => ({
    id: e.id,
    key: `e${e.id}`,
    kind: e.kind,
    name: e.name,
    amount: e.amount,
  }))
  deletedExtraIds.value = []
}

// dialog 開啟或換單時 seed（immediate 讓測試直接以 modelValue=true 掛載也能 seed）。
watch(() => props.modelValue, (v) => { if (v && props.order) seed(props.order) }, { immediate: true })
watch(() => props.order?.id, () => { if (props.modelValue && props.order) seed(props.order) })

// --- 歸戶：客人 ---------------------------------------------------
async function onCustomerSearch(q) {
  const term = (q || '').trim()
  if (!term) return
  try {
    const r = await store.searchCustomers(term)
    customerItems.value = mergeSelected(r.items ?? [], customerObj.value)
    customerSuggest.value = { exact: r.exact ?? [], similar: r.similar ?? [] }
  } catch { /* 搜尋失敗不阻擋輸入 */ }
}
function onCustomerSelect(id) {
  form.customer_id = id ?? null
}
function onCustomerSelected(obj) {
  customerObj.value = obj
}
async function onCustomerCreate(name) {
  try {
    const c = await store.createCustomer(name)
    customerObj.value = c
    customerItems.value = mergeSelected(customerItems.value, c)
    form.customer_id = c.id
  } catch (e) {
    ui.error(e?.response?.data?.message || '建立客人失敗')
  }
}

// --- 歸戶：旅行社（改變時窗口重設）--------------------------------
async function onAgencySearch(q) {
  const term = (q || '').trim()
  if (!term) return
  try {
    const r = await basic.searchAgencies(term)
    agencyItems.value = mergeSelected(r.items ?? [], agencyObj.value)
    agencySuggest.value = { exact: r.exact ?? [], similar: r.similar ?? [] }
  } catch { /* 忽略 */ }
}
function resetContact() {
  form.agency_contact_id = null
  contactObj.value = null
  contactItems.value = []
  contactSuggest.value = { exact: [], similar: [] }
}
function onAgencySelect(id) {
  form.agency_id = id ?? null
  resetContact()
}
function onAgencySelected(obj) {
  agencyObj.value = obj
}
async function onAgencyCreate(name) {
  try {
    const a = await basic.createAgency({ name })
    agencyObj.value = a
    agencyItems.value = mergeSelected(agencyItems.value, a)
    form.agency_id = a.id
    resetContact()
  } catch (e) {
    ui.error(e?.response?.data?.message || '建立旅行社失敗')
  }
}

// --- 歸戶：窗口（依已選旅行社載入）--------------------------------
async function onContactSearch(q) {
  const term = (q || '').trim()
  if (!term || !form.agency_id) return
  try {
    const r = await basic.searchContacts(form.agency_id, term)
    contactItems.value = mergeSelected(r.items ?? [], contactObj.value)
    contactSuggest.value = { exact: r.exact ?? [], similar: r.similar ?? [] }
  } catch { /* 忽略 */ }
}
function onContactSelect(id) {
  form.agency_contact_id = id ?? null
}
function onContactSelected(obj) {
  contactObj.value = obj
}
async function onContactCreate(line_name) {
  if (!form.agency_id) return
  try {
    const c = await basic.createContact(form.agency_id, { line_name })
    contactObj.value = c
    contactItems.value = mergeSelected(contactItems.value, c)
    form.agency_contact_id = c.id
  } catch (e) {
    ui.error(e?.response?.data?.message || '建立窗口失敗')
  }
}

// --- 狀態下拉（併入清單外現值，供 combobox 選得到）----------------
const statusItems = computed(() => {
  const base = props.statusOptions || []
  const cur = form.status
  return cur && !base.includes(cur) ? [...base, cur] : base
})
const workflowOptions = computed(() =>
  (workflowStatuses.value || []).map((w) => ({ title: w.name, value: w.id })),
)

// --- extras 本地增刪 ----------------------------------------------
function addExtraRow() {
  localExtras.value.push({ id: null, key: `n${extraKeySeq++}`, kind: 'fee', name: '', amount: 0 })
}
function removeExtraRow(row) {
  if (row.id != null) deletedExtraIds.value.push(row.id)
  localExtras.value = localExtras.value.filter((r) => r.key !== row.key)
}
function toggleKind(row) {
  row.kind = row.kind === 'fee' ? 'cost' : 'fee'
}

// --- 金額摘要（唯讀，後端 calc）-----------------------------------
const calc = computed(() => currentOrder.value?.calc || {})
const isCancelled = computed(() => !!currentOrder.value?.cancelled)
const profitVal = computed(() => (isCancelled.value ? 0 : Number(calc.value.profit ?? 0)))
const profitText = computed(() => {
  const p = profitVal.value
  return p > 0 ? `+${fmt(p)}` : fmt(p)
})
const profitStyle = computed(() => {
  const p = profitVal.value
  if (isCancelled.value || p === 0) return { color: '#3A4453' }
  return { color: p > 0 ? '#15803D' : '#C0392B' }
})

// --- 儲存（一次送出）----------------------------------------------
const saving = ref(false)
async function save() {
  const order = currentOrder.value
  if (!order || saving.value) return
  saving.value = true
  try {
    const id = order.id
    // 欄位變更 + 三型 9 欄一次 PATCH（9 欄一律帶上，後端重算 calc 為權威）。
    const patch = {
      depart_date: form.depart_date ? dateToYmd(form.depart_date) : null,
      destination: form.destination || null,
      group_code: form.group_code || null,
      notes: form.notes || null,
      status: form.status || null,
      workflow_status_id: form.workflow_status_id || null,
      customer_id: form.customer_id ?? null,
      agency_id: form.agency_id || null,
      agency_contact_id: form.agency_contact_id || null,
    }
    for (const f of NUM_FIELDS) patch[f] = num(form[f])
    let latest = await store.patchOrder(id, patch)

    // extras 差異：刪除 → 更新 → 新增；每個端點皆回整張 order，取最後一筆做 calc。
    for (const delId of deletedExtraIds.value) {
      const r = await store.deleteExtra(delId, id)
      if (r) latest = r
    }
    for (const row of localExtras.value) {
      const name = String(row.name ?? '').trim()
      if (row.id == null) {
        if (!name) continue
        latest = await store.addExtra(id, { kind: row.kind, name, amount: num(row.amount) })
      } else {
        const orig = originalExtras.value.find((o) => o.id === row.id)
        if (!orig) continue
        const changed =
          orig.kind !== row.kind ||
          String(orig.name ?? '') !== name ||
          num(orig.amount) !== num(row.amount)
        // extras 切換 kind 要送全欄（kind+name+amount，後端全 required）。
        if (changed) latest = await store.updateExtra(row.id, { kind: row.kind, name, amount: num(row.amount) })
      }
    }

    seed(latest) // 以回傳 order 重新 seed：更新 calc 顯示並重設差異基準
    ui.success('已儲存訂單')
    emit('updated', latest)
  } catch {
    // 錯誤訊息由 lib/api 攔截器統一顯示（422/409/5xx/message）
  } finally {
    saving.value = false
  }
}

// --- 取消／復原（即時）--------------------------------------------
const cancelling = ref(false)
async function toggleCancel() {
  const order = currentOrder.value
  if (!order || cancelling.value) return
  const next = !order.cancelled
  cancelling.value = true
  try {
    const o = await store.cancelOrder(order.id, next)
    currentOrder.value = o
    if (next) ui.warn('已取消訂單', { icon: 'mdi-cancel' })
    else ui.success('已復原訂單', { icon: 'mdi-restore' })
    emit('cancelled', o)
  } catch {
    /* 攔截器顯示 */
  } finally {
    cancelling.value = false
  }
}
</script>

<template>
  <v-dialog v-model="open" max-width="900" scrollable>
    <v-card v-if="currentOrder">
      <!-- 標題列 -->
      <v-toolbar color="primary" height="64" class="px-5">
        <div class="edit-title">
          <div class="edit-title__main">訂單編輯</div>
          <div class="edit-title__sub">
            {{ currentOrder.order_no }} · {{ customerObj?.name || '—' }} · {{ agencyObj?.name || '—' }}
          </div>
        </div>
        <v-spacer />
        <v-chip size="small" variant="flat" class="mr-2" :style="statusStyle(form.status, isCancelled)">
          {{ form.status || '—' }}
        </v-chip>
        <v-btn icon="mdi-close" variant="text" data-test="close-dialog" @click="close" />
      </v-toolbar>

      <v-card-text>
        <!-- 基本欄 -->
        <v-row dense>
          <v-col cols="12" sm="4">
            <v-date-input
              v-model="form.depart_date"
              label="出發日期"
              input-format="yyyy-mm-dd"
              density="comfortable"
              hide-details
              prepend-icon=""
              prepend-inner-icon="$calendar"
              clearable
            />
          </v-col>
          <v-col cols="12" sm="4">
            <v-text-field v-model="form.destination" label="目的地" hide-details />
          </v-col>
          <v-col cols="12" sm="4">
            <v-text-field v-model="form.group_code" label="團號" hide-details />
          </v-col>
        </v-row>

        <!-- 歸戶三欄（EntityAutocomplete）-->
        <v-row dense class="mt-1">
          <v-col cols="12" sm="4">
            <EntityAutocomplete
              :model-value="form.customer_id"
              label="客人"
              label-key="name"
              :items="customerItems"
              :suggest="customerSuggest"
              allow-create
              @update:model-value="onCustomerSelect"
              @update:selected="onCustomerSelected"
              @search="onCustomerSearch"
              @create="onCustomerCreate"
            />
          </v-col>
          <v-col cols="12" sm="4">
            <EntityAutocomplete
              :model-value="form.agency_id"
              label="旅行社"
              label-key="name"
              :items="agencyItems"
              :suggest="agencySuggest"
              allow-create
              @update:model-value="onAgencySelect"
              @update:selected="onAgencySelected"
              @search="onAgencySearch"
              @create="onAgencyCreate"
            />
          </v-col>
          <v-col cols="12" sm="4">
            <EntityAutocomplete
              :model-value="form.agency_contact_id"
              label="訂單業務（窗口 LINE 名）"
              label-key="line_name"
              :items="contactItems"
              :suggest="contactSuggest"
              :disabled="!form.agency_id"
              :hint="form.agency_id ? '' : '請先選擇旅行社'"
              allow-create
              @update:model-value="onContactSelect"
              @update:selected="onContactSelected"
              @search="onContactSearch"
              @create="onContactCreate"
            />
          </v-col>
        </v-row>

        <!-- 狀態／作業流程（等寬）-->
        <v-row dense class="mt-1">
          <v-col cols="12" sm="6">
            <v-combobox
              v-model="form.status"
              :items="statusItems"
              label="狀態"
              hide-details
              clearable
            />
          </v-col>
          <v-col cols="12" sm="6">
            <v-select
              v-model="form.workflow_status_id"
              :items="workflowOptions"
              label="作業流程"
              hide-details
              clearable
            />
          </v-col>
        </v-row>

        <!-- 備註 -->
        <v-row dense class="mt-1">
          <v-col cols="12">
            <v-textarea v-model="form.notes" label="備註" rows="2" auto-grow hide-details />
          </v-col>
        </v-row>

        <!-- 三型 9 欄 -->
        <div class="section-label">人數／客報／NET</div>
        <v-card variant="outlined" color="grey-darken-1" class="pa-2">
          <v-table density="compact" class="nine-col">
            <thead>
              <tr>
                <th>類別</th>
                <th class="text-right">人數</th>
                <th class="text-right">客報</th>
                <th class="text-right">NET</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="g in NINE_GROUPS" :key="g.label">
                <td class="grp-label">{{ g.label }}</td>
                <td>
                  <v-text-field
                    v-model.number="form[g.qty]"
                    type="number" min="0" reverse
                    density="compact" variant="outlined" hide-details
                  />
                </td>
                <td>
                  <v-text-field
                    v-model.number="form[g.sell]"
                    type="number" min="0" reverse
                    density="compact" variant="outlined" hide-details
                  />
                </td>
                <td>
                  <v-text-field
                    v-model.number="form[g.net]"
                    type="number" min="0" reverse
                    density="compact" variant="outlined" hide-details
                  />
                </td>
              </tr>
            </tbody>
          </v-table>
        </v-card>

        <!-- 額外費／成本 -->
        <div class="section-label d-flex align-center">
          <span>額外費用／成本</span>
          <v-spacer />
          <v-btn size="small" variant="tonal" color="primary" prepend-icon="mdi-plus" data-test="add-extra" @click="addExtraRow">
            新增
          </v-btn>
        </div>
        <div v-if="!localExtras.length">
          <v-sheet border rounded class="pa-3 text-center text-medium-emphasis">尚無額外費用</v-sheet>
        </div>
        <div v-for="row in localExtras" :key="row.key" class="d-flex align-center ga-2 mb-2 extra-row">
          <v-btn
            size="small"
            variant="outlined"
            prepend-icon="mdi-swap-horizontal"
            :color="row.kind === 'fee' ? 'info' : 'warning'"
            @click="toggleKind(row)"
          >
            {{ row.kind === 'fee' ? '代收代付' : '自吸成本' }}
          </v-btn>
          <v-text-field v-model="row.name" label="名目" density="compact" hide-details style="flex: 1 1 auto" />
          <v-text-field
            v-model.number="row.amount"
            label="金額" type="number" reverse
            density="compact" hide-details style="max-width: 150px"
          />
          <v-btn icon="mdi-delete" size="small" variant="text" color="error" @click="removeExtraRow(row)" />
        </div>
      </v-card-text>

      <!-- 底部：取消訂單（即時）｜金額摘要（唯讀）｜儲存 -->
      <v-card-actions class="edit-footer">
        <v-btn
          :variant="isCancelled ? 'tonal' : 'outlined'"
          :color="isCancelled ? 'grey' : 'error'"
          :prepend-icon="isCancelled ? 'mdi-restore' : 'mdi-cancel'"
          :loading="cancelling"
          data-test="cancel-order"
          @click="toggleCancel"
        >
          {{ isCancelled ? '復原訂單' : '取消訂單' }}
        </v-btn>
        <v-divider vertical class="mx-3" />
        <div class="footer-amt">
          <span class="amt-label">應收</span>
          <span class="amt-val">{{ fmt(calc.receivable) }}</span>
        </div>
        <div class="footer-amt">
          <span class="amt-label">應付</span>
          <span class="amt-val">{{ fmt(calc.payable) }}</span>
        </div>
        <div class="footer-amt">
          <span class="amt-label">利潤</span>
          <span class="amt-val amt-profit" :style="profitStyle">{{ profitText }}</span>
        </div>
        <v-spacer />
        <v-btn color="primary" size="large" :loading="saving" data-test="save-order" @click="save">儲存</v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<style scoped>
.edit-title__main {
  font-size: 16.5px;
  font-weight: 700;
  line-height: 1.2;
}
.edit-title__sub {
  font-size: 12px;
  opacity: 0.78;
}
.section-label {
  font-size: 13px;
  font-weight: 700;
  color: #3a4453;
  margin: 16px 0 8px;
}
.nine-col th {
  font-size: 12px;
  color: #667085;
}
.nine-col td {
  padding: 4px 8px !important;
}
.nine-col td.grp-label {
  font-weight: 600;
  color: #1d2530;
  white-space: nowrap;
}
/* 去掉 v-table 內建的列分隔線，只保留表頭下一條淡線，避免與 outlined 卡框＋欄位外框三重邊線 */
.nine-col :deep(td),
.nine-col :deep(th) {
  border-bottom: none !important;
}
.nine-col :deep(thead th) {
  border-bottom: 1px solid #eef0f3 !important;
}
.edit-footer {
  background: #fafbfc;
  padding: 12px 16px;
  flex-wrap: wrap;
}
.footer-amt {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  margin-right: 20px;
}
.amt-label {
  font-size: 11px;
  color: #667085;
}
.amt-val {
  font-variant-numeric: tabular-nums;
  font-size: 15px;
  color: #3a4453;
}
.amt-profit {
  font-size: 17px;
  font-weight: 800;
}
</style>
