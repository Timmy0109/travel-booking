<script setup>
// 訂單總表（主畫面）：伺服器分頁列表、低風險欄位即時內聯、列展開明細（金流整列編輯）、
// 新增訂單 dialog、E1 ?search 消費、E4 LINE 模板複製。
// 重要：金額一律由後端計算（OrderResource.amounts），前端只顯示，絕不自行計算。
import { ref, reactive, computed, watch, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '../lib/api'
import { formatTWD, toInt } from '../lib/format'
import { useUiStore } from '../stores/ui'
import { useEnumsStore } from '../stores/enums'
import { useInlinePatch } from '../composables/useInlinePatch'
import { useRowEdit } from '../composables/useRowEdit'
import InlineSelect from '../components/cells/InlineSelect.vue'
import InlineCheckbox from '../components/cells/InlineCheckbox.vue'
import InlineText from '../components/cells/InlineText.vue'
import InlineNumber from '../components/cells/InlineNumber.vue'
import MoneyConfirmDialog from '../components/MoneyConfirmDialog.vue'
import { orderSignupMessage, orderPaymentMessage } from '../lib/lineTemplates'

const route = useRoute()
const ui = useUiStore()
const enums = useEnumsStore()
const { save: inlineSave } = useInlinePatch()

// ---- 列表狀態 ----
const items = ref([])
const total = ref(0)
const loading = ref(false)
const loadError = ref(false)
const expanded = ref([])

// 搜尋／篩選（E1：初始值取自網址 ?search）
const search = ref(route.query.search ?? '')
const statusFilter = ref(null)

// 伺服器分頁選項（由 v-data-table-server @update:options 提供）
const options = ref({ page: 1, itemsPerPage: 20 })

const statusOptions = computed(() => enums.options('order_status'))
const paxTypeOptions = computed(() => enums.options('pax_type'))

// 主表欄位
const headers = [
  { title: '單號', key: 'order_no', sortable: false },
  { title: '客戶', key: 'customer', sortable: false },
  { title: '行程', key: 'tour', sortable: false },
  { title: '業務', key: 'staff', sortable: false, width: 130 },
  { title: '夥伴／直客', key: 'partner', sortable: false, width: 140 },
  { title: '狀態', key: 'status', sortable: false, width: 130 },
  { title: '合約', key: 'contract_signed', sortable: false, width: 70 },
  { title: '收據', key: 'receipt_issued', sortable: false, width: 70 },
  { title: '應收', key: 'receivable', sortable: false, align: 'end' },
  { title: '應付旅行社', key: 'payable_supplier', sortable: false, align: 'end' },
  { title: '佣金', key: 'partner_commission', sortable: false, align: 'end' },
  { title: '利潤', key: 'profit', sortable: false, align: 'end' },
  { title: '未收尾款', key: 'outstanding_receivable', sortable: false, align: 'end' },
  { title: '備註', key: 'notes', sortable: false, width: 160 },
  { title: '動作', key: 'actions', sortable: false, width: 120 },
]

// ---- 下拉資料（業務／夥伴／行程／客戶）----
const staffList = ref([])
const partnerList = ref([])
const staffSelectItems = computed(() =>
  staffList.value.map((s) => ({ value: s.id, label: s.name })),
)
// 夥伴下拉含「直客」(null) 選項
const partnerSelectItems = computed(() => [
  { value: null, label: '直客' },
  ...partnerList.value.map((p) => ({ value: p.id, label: p.name })),
])

async function loadLookups() {
  try {
    const [staffRes, partnerRes] = await Promise.all([
      api.get('/staff'),
      api.get('/partners'),
    ])
    staffList.value = staffRes.data.data ?? []
    partnerList.value = partnerRes.data.data ?? []
  } catch (e) {
    // 錯誤已由攔截器提示，下拉空著不致命
  }
}

// ---- 載入列表 ----
async function loadOrders() {
  loading.value = true
  loadError.value = false
  try {
    const { data } = await api.get('/orders', {
      params: {
        search: search.value || undefined,
        status: statusFilter.value || undefined,
        page: options.value.page,
      },
    })
    items.value = data.data ?? []
    total.value = data.meta?.total ?? items.value.length
  } catch (e) {
    loadError.value = true
  } finally {
    loading.value = false
  }
}

// v-data-table-server 會在初次與翻頁時觸發
function onOptions(opts) {
  options.value = opts
  loadOrders()
}

// 搜尋／狀態變更：回到第一頁重新載入
let searchTimer = null
watch(search, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    options.value.page = 1
    loadOrders()
  }, 350)
})
watch(statusFilter, () => {
  options.value.page = 1
  loadOrders()
})

onMounted(loadLookups)

// 以更新後的訂單資料就地替換列表中的該列（item PATCH/POST/DELETE 都回父訂單）
function replaceOrder(updated) {
  if (!updated) return
  const idx = items.value.findIndex((o) => o.id === updated.id)
  if (idx !== -1) items.value[idx] = updated
}

// ---- 主表低風險內聯欄位 ----
function saveStaff(row, value) {
  inlineSave({
    row,
    key: 'staff_id',
    value,
    request: () => api.patch('/orders/' + row.id, { staff_id: value }),
    onSuccess: replaceOrder,
  })
}
function savePartner(row, value) {
  inlineSave({
    row,
    key: 'partner_id',
    value,
    request: () => api.patch('/orders/' + row.id, { partner_id: value }),
    onSuccess: replaceOrder,
  })
}
function saveStatus(row, value) {
  inlineSave({
    row,
    key: 'status',
    value,
    request: () => api.patch('/orders/' + row.id, { status: value }),
    onSuccess: replaceOrder,
  })
}
function saveContract(row, value) {
  inlineSave({
    row,
    key: 'contract_signed',
    value,
    request: () => api.patch('/orders/' + row.id, { contract_signed: value }),
    onSuccess: replaceOrder,
  })
}
function saveReceipt(row, value) {
  inlineSave({
    row,
    key: 'receipt_issued',
    value,
    request: () => api.patch('/orders/' + row.id, { receipt_issued: value }),
    onSuccess: replaceOrder,
  })
}
function saveNotes(row, value) {
  inlineSave({
    row,
    key: 'notes',
    value,
    request: () => api.patch('/orders/' + row.id, { notes: value }),
    onSuccess: replaceOrder,
  })
}

// row.staff_id / row.partner_id 給 InlineSelect 用（OrderResource 給的是巢狀物件）
function staffIdOf(row) {
  return row.staff?.id ?? null
}
function partnerIdOf(row) {
  return row.partner?.id ?? null
}

// ---- 明細整列編輯（金流，useRowEdit）----
const { draft, saving: itemSaving, start: startEdit, cancel: cancelEdit, isEditing, save: saveEdit } =
  useRowEdit()

// 金額確認對話框狀態
const moneyDialog = ref(false)
let pendingItemSave = null // 確認後要執行的 save callback

const PRICE_KEYS = ['price_sell', 'price_partner', 'price_net']

function startItemEdit(item) {
  startEdit(item)
}

// 是否有「原本非空的價格欄被改成不同值」
function hasMoneyChange(original) {
  if (!original) return false
  return PRICE_KEYS.some((k) => {
    const before = original[k]
    const after = draft.value[k]
    return before !== null && before !== undefined && before !== '' && Number(before) !== Number(after)
  })
}

// 真正送出明細 PATCH
function commitItemSave(order) {
  return saveEdit((payload) => api.patch('/order-items/' + draft.value.id, payload), {
    onSuccess: (data) => replaceOrder(data),
  })
}

// 點「儲存」：若改動已有金額先確認，否則直接存
function onItemSaveClick(order, original) {
  if (hasMoneyChange(original)) {
    pendingItemSave = () => commitItemSave(order)
    moneyDialog.value = true
  } else {
    commitItemSave(order)
  }
}
function onMoneyConfirm() {
  moneyDialog.value = false
  const fn = pendingItemSave
  pendingItemSave = null
  fn?.()
}

// 新增明細（POST 不需 expected_updated_at）
async function addItem(order) {
  try {
    const { data } = await api.post('/orders/' + order.id + '/items', {
      pax_type: paxTypeOptions.value[0]?.value ?? 'adult',
      qty: 1,
      price_sell: 0,
      price_net: 0,
    })
    replaceOrder(data.data ?? data)
    ui.success('已新增明細')
  } catch (e) {
    // 攔截器已提示
  }
}

// 刪除明細（帶 expected_updated_at；刪到剩一筆後端回 422 由 snackbar 顯示）
async function deleteItem(order, item) {
  try {
    const { data } = await api.delete('/order-items/' + item.id, {
      data: { expected_updated_at: item.updated_at },
    })
    replaceOrder(data.data ?? data)
    ui.success('已刪除明細')
  } catch (e) {
    // 攔截器已提示
  }
}

// 明細子表欄位
const itemHeaders = [
  { title: '批次', key: 'batch_no', sortable: false },
  { title: '人別', key: 'pax_type', sortable: false, width: 120 },
  { title: '數量', key: 'qty', sortable: false, align: 'end', width: 90 },
  { title: '售價', key: 'price_sell', sortable: false, align: 'end' },
  { title: '夥伴價', key: 'price_partner', sortable: false, align: 'end' },
  { title: 'NET', key: 'price_net', sortable: false, align: 'end' },
  { title: '額外費用', key: 'extra_fee', sortable: false, align: 'end' },
  { title: '額外成本', key: 'extra_cost', sortable: false, align: 'end' },
  { title: '備註', key: 'note', sortable: false },
  { title: '操作', key: 'ops', sortable: false, width: 140 },
]

// ---- E4 LINE 模板：套版＋複製剪貼簿 ----
async function copyLine(order, kind) {
  const text = kind === 'payment' ? orderPaymentMessage(order) : orderSignupMessage(order)
  try {
    await navigator.clipboard.writeText(text)
    ui.success('已複製 LINE 訊息')
  } catch (e) {
    ui.error('複製失敗，請手動複製')
  }
}
const lineMenu = ref({}) // 各列 LINE 選單開關（避免共用）

// ---- 新增訂單 dialog ----
const createDialog = ref(false)
const creating = ref(false)
const form = reactive({
  customer_id: null,
  tour_id: null,
  staff_id: null,
  partner_id: null,
  status: null,
  notes: '',
  items: [],
})

// 客戶 autocomplete（即時 GET /customers?search=）
const customerSearch = ref('')
const customerItems = ref([])
const customerLoading = ref(false)
let customerTimer = null
watch(customerSearch, (q) => {
  clearTimeout(customerTimer)
  if (!q) {
    customerItems.value = []
    return
  }
  customerTimer = setTimeout(async () => {
    customerLoading.value = true
    try {
      const { data } = await api.get('/customers', { params: { search: q } })
      customerItems.value = (data.data ?? []).map((c) => ({
        value: c.id,
        title: c.display_name,
      }))
    } catch (e) {
      customerItems.value = []
    } finally {
      customerLoading.value = false
    }
  }, 300)
})

const tourItems = ref([])
async function loadTours() {
  try {
    const { data } = await api.get('/tours')
    tourItems.value = (data.data ?? []).map((t) => ({
      value: t.id,
      title: `${t.destination}${t.depart_date ? '（' + t.depart_date + '）' : ''}`,
    }))
  } catch (e) {
    tourItems.value = []
  }
}

function blankItem() {
  return {
    pax_type: paxTypeOptions.value[0]?.value ?? 'adult',
    qty: 1,
    price_sell: 0,
    price_partner: null,
    price_net: 0,
    extra_fee: 0,
    extra_cost: 0,
    note: '',
  }
}

function openCreate() {
  Object.assign(form, {
    customer_id: null,
    tour_id: null,
    staff_id: null,
    partner_id: null,
    status: null,
    notes: '',
    items: [blankItem()],
  })
  customerSearch.value = ''
  customerItems.value = []
  createDialog.value = true
  loadTours()
}
function addFormItem() {
  form.items.push(blankItem())
}
function removeFormItem(idx) {
  if (form.items.length > 1) form.items.splice(idx, 1)
}

const canSubmit = computed(
  () => form.customer_id && form.tour_id && form.staff_id && form.items.length > 0,
)

async function submitCreate() {
  if (!canSubmit.value) {
    ui.error('請填寫客戶、行程、業務與至少一筆明細')
    return
  }
  creating.value = true
  try {
    const payload = {
      customer_id: form.customer_id,
      tour_id: form.tour_id,
      staff_id: form.staff_id,
      partner_id: form.partner_id || undefined,
      status: form.status || undefined,
      notes: form.notes || undefined,
      items: form.items.map((it) => ({
        pax_type: it.pax_type,
        qty: toInt(it.qty),
        price_sell: toInt(it.price_sell),
        price_partner: it.price_partner === null || it.price_partner === '' ? undefined : toInt(it.price_partner),
        price_net: toInt(it.price_net),
        extra_fee: toInt(it.extra_fee) ?? 0,
        extra_cost: toInt(it.extra_cost) ?? 0,
        note: it.note || undefined,
      })),
    }
    await api.post('/orders', payload)
    ui.success('已建立訂單')
    createDialog.value = false
    options.value.page = 1
    loadOrders()
  } catch (e) {
    // 攔截器已提示（422 驗證等）
  } finally {
    creating.value = false
  }
}
</script>

<template>
  <v-container fluid>
    <h2 class="text-h6 mb-4">訂單總表</h2>

    <!-- 工具列：搜尋／狀態篩選／新增 -->
    <v-row class="mb-2" dense align="center">
      <v-col cols="12" sm="5" md="4">
        <v-text-field
          v-model="search"
          label="搜尋（單號／團號／客戶／旅客／出發日）"
          density="compact"
          variant="outlined"
          clearable
          hide-details
          prepend-inner-icon="mdi-magnify"
        />
      </v-col>
      <v-col cols="8" sm="4" md="3">
        <v-select
          v-model="statusFilter"
          :items="statusOptions"
          item-title="label"
          item-value="value"
          label="狀態篩選"
          density="compact"
          variant="outlined"
          clearable
          hide-details
        />
      </v-col>
      <v-col cols="4" sm="3" md="5" class="text-right">
        <v-btn color="primary" prepend-icon="mdi-plus" @click="openCreate">新增訂單</v-btn>
      </v-col>
    </v-row>

    <!-- 載入失敗：可重試 -->
    <v-alert v-if="loadError" type="error" variant="tonal" class="mb-3">
      載入訂單失敗。
      <template #append>
        <v-btn size="small" variant="text" @click="loadOrders">重試</v-btn>
      </template>
    </v-alert>

    <v-data-table-server
      v-model:expanded="expanded"
      :headers="headers"
      :items="items"
      :items-length="total"
      :items-per-page="options.itemsPerPage"
      :loading="loading"
      item-value="id"
      show-expand
      density="comfortable"
      @update:options="onOptions"
    >
      <!-- 客戶 -->
      <template #[`item.customer`]="{ item }">
        {{ item.customer?.display_name }}
      </template>

      <!-- 行程 -->
      <template #[`item.tour`]="{ item }">
        <div>{{ item.tour?.destination }}</div>
        <div class="text-caption text-medium-emphasis">{{ item.tour?.depart_date }}</div>
      </template>

      <!-- 業務 -->
      <template #[`item.staff`]="{ item }">
        <InlineSelect
          :model-value="staffIdOf(item)"
          :items="staffSelectItems"
          @save="(v) => saveStaff(item, v)"
        />
      </template>

      <!-- 夥伴／直客 -->
      <template #[`item.partner`]="{ item }">
        <InlineSelect
          :model-value="partnerIdOf(item)"
          :items="partnerSelectItems"
          @save="(v) => savePartner(item, v)"
        />
      </template>

      <!-- 狀態 -->
      <template #[`item.status`]="{ item }">
        <InlineSelect
          :model-value="item.status"
          :items="statusOptions"
          @save="(v) => saveStatus(item, v)"
        />
      </template>

      <!-- 合約 -->
      <template #[`item.contract_signed`]="{ item }">
        <InlineCheckbox :model-value="item.contract_signed" @save="(v) => saveContract(item, v)" />
      </template>

      <!-- 收據 -->
      <template #[`item.receipt_issued`]="{ item }">
        <InlineCheckbox :model-value="item.receipt_issued" @save="(v) => saveReceipt(item, v)" />
      </template>

      <!-- 金額欄（唯讀；後端 amounts） -->
      <template #[`item.receivable`]="{ item }">
        {{ formatTWD(item.amounts?.receivable) }}
      </template>
      <template #[`item.payable_supplier`]="{ item }">
        {{ formatTWD(item.amounts?.payable_supplier) }}
      </template>
      <template #[`item.partner_commission`]="{ item }">
        {{ formatTWD(item.amounts?.partner_commission) }}
      </template>
      <template #[`item.profit`]="{ item }">
        <span :class="{ 'text-error': (item.amounts?.profit ?? 0) < 0 }">
          {{ formatTWD(item.amounts?.profit) }}
        </span>
      </template>
      <template #[`item.outstanding_receivable`]="{ item }">
        {{ formatTWD(item.amounts?.outstanding_receivable) }}
      </template>

      <!-- 備註 -->
      <template #[`item.notes`]="{ item }">
        <InlineText :model-value="item.notes" @save="(v) => saveNotes(item, v)" />
      </template>

      <!-- 動作：LINE 模板 -->
      <template #[`item.actions`]="{ item }">
        <v-menu v-model="lineMenu[item.id]" location="bottom">
          <template #activator="{ props }">
            <v-btn
              v-bind="props"
              size="small"
              variant="text"
              icon="mdi-message-text"
              title="LINE 通知"
            />
          </template>
          <v-list density="compact">
            <v-list-item title="報名確認" @click="copyLine(item, 'signup')" />
            <v-list-item title="收款通知" @click="copyLine(item, 'payment')" />
          </v-list>
        </v-menu>
      </template>

      <!-- 列展開：明細子表 -->
      <template #expanded-row="{ columns, item }">
        <tr>
          <td :colspan="columns.length" class="pa-4 bg-grey-lighten-4">
            <div class="d-flex align-center mb-2">
              <span class="text-subtitle-2">明細</span>
              <v-spacer />
              <v-btn size="small" variant="tonal" prepend-icon="mdi-plus" @click="addItem(item)">
                新增明細
              </v-btn>
            </div>

            <v-table density="compact">
              <thead>
                <tr>
                  <th v-for="h in itemHeaders" :key="h.key" :class="h.align === 'end' ? 'text-right' : 'text-left'">
                    {{ h.title }}
                  </th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="it in item.items" :key="it.id">
                  <!-- 唯讀顯示 vs 整列編輯 -->
                  <template v-if="!isEditing(it.id)">
                    <td>{{ it.batch_no }}</td>
                    <td>{{ it.pax_type_label }}</td>
                    <td class="text-right">{{ it.qty }}</td>
                    <td class="text-right">{{ formatTWD(it.price_sell) }}</td>
                    <td class="text-right">{{ formatTWD(it.price_partner) }}</td>
                    <td class="text-right">{{ formatTWD(it.price_net) }}</td>
                    <td class="text-right">{{ formatTWD(it.extra_fee) }}</td>
                    <td class="text-right">{{ formatTWD(it.extra_cost) }}</td>
                    <td>{{ it.note }}</td>
                    <td>
                      <v-btn size="x-small" variant="text" @click="startItemEdit(it)">編輯</v-btn>
                      <v-btn
                        size="x-small"
                        variant="text"
                        color="error"
                        @click="deleteItem(item, it)"
                      >
                        刪除
                      </v-btn>
                    </td>
                  </template>
                  <template v-else>
                    <td>
                      <v-text-field v-model="draft.batch_no" density="compact" variant="outlined" hide-details />
                    </td>
                    <td>
                      <v-select
                        v-model="draft.pax_type"
                        :items="paxTypeOptions"
                        item-title="label"
                        item-value="value"
                        density="compact"
                        variant="outlined"
                        hide-details
                      />
                    </td>
                    <td><InlineNumber v-model="draft.qty" /></td>
                    <td><InlineNumber v-model="draft.price_sell" /></td>
                    <td><InlineNumber v-model="draft.price_partner" /></td>
                    <td><InlineNumber v-model="draft.price_net" /></td>
                    <td><InlineNumber v-model="draft.extra_fee" /></td>
                    <td><InlineNumber v-model="draft.extra_cost" /></td>
                    <td>
                      <v-text-field v-model="draft.note" density="compact" variant="outlined" hide-details />
                    </td>
                    <td>
                      <v-btn
                        size="x-small"
                        color="primary"
                        :loading="itemSaving"
                        @click="onItemSaveClick(item, it)"
                      >
                        儲存
                      </v-btn>
                      <v-btn size="x-small" variant="text" @click="cancelEdit">取消</v-btn>
                    </td>
                  </template>
                </tr>
              </tbody>
            </v-table>
          </td>
        </tr>
      </template>

      <!-- 空狀態 -->
      <template #no-data>
        <div class="pa-6 text-medium-emphasis">
          目前沒有符合條件的訂單。可調整搜尋條件或點「新增訂單」建立第一筆。
        </div>
      </template>
    </v-data-table-server>

    <!-- 金額修改確認 -->
    <MoneyConfirmDialog
      v-model="moneyDialog"
      title="確認修改金額"
      text="此明細原本已有價格，確定要修改並儲存嗎？"
      @confirm="onMoneyConfirm"
    />

    <!-- 新增訂單 dialog -->
    <v-dialog v-model="createDialog" max-width="900" persistent scrollable>
      <v-card>
        <v-card-title class="text-h6">新增訂單</v-card-title>
        <v-card-text>
          <v-row dense>
            <v-col cols="12" md="6">
              <v-autocomplete
                v-model="form.customer_id"
                v-model:search="customerSearch"
                :items="customerItems"
                :loading="customerLoading"
                label="客戶（輸入即時搜尋，避免重複建檔）"
                hint="找到相似客戶請直接選用；找不到？建立新客戶之後再說"
                persistent-hint
                density="compact"
                variant="outlined"
                no-filter
                clearable
              />
            </v-col>
            <v-col cols="12" md="6">
              <v-select
                v-model="form.tour_id"
                :items="tourItems"
                label="行程"
                density="compact"
                variant="outlined"
                clearable
              />
            </v-col>
            <v-col cols="12" md="4">
              <v-select
                v-model="form.staff_id"
                :items="staffSelectItems"
                item-title="label"
                item-value="value"
                label="業務"
                density="compact"
                variant="outlined"
              />
            </v-col>
            <v-col cols="12" md="4">
              <v-select
                v-model="form.partner_id"
                :items="partnerSelectItems"
                item-title="label"
                item-value="value"
                label="夥伴／直客"
                density="compact"
                variant="outlined"
              />
            </v-col>
            <v-col cols="12" md="4">
              <v-select
                v-model="form.status"
                :items="statusOptions"
                item-title="label"
                item-value="value"
                label="狀態（預設詢價）"
                density="compact"
                variant="outlined"
                clearable
              />
            </v-col>
            <v-col cols="12">
              <v-text-field
                v-model="form.notes"
                label="備註"
                density="compact"
                variant="outlined"
              />
            </v-col>
          </v-row>

          <div class="d-flex align-center mt-2 mb-1">
            <span class="text-subtitle-2">明細</span>
            <v-spacer />
            <v-btn size="small" variant="tonal" prepend-icon="mdi-plus" @click="addFormItem">
              新增明細列
            </v-btn>
          </div>

          <v-table density="compact">
            <thead>
              <tr>
                <th class="text-left">人別</th>
                <th class="text-right">數量</th>
                <th class="text-right">售價</th>
                <th class="text-right">夥伴價</th>
                <th class="text-right">NET</th>
                <th class="text-right">額外費用</th>
                <th class="text-right">額外成本</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(it, idx) in form.items" :key="idx">
                <td>
                  <v-select
                    v-model="it.pax_type"
                    :items="paxTypeOptions"
                    item-title="label"
                    item-value="value"
                    density="compact"
                    variant="outlined"
                    hide-details
                  />
                </td>
                <td><InlineNumber v-model="it.qty" /></td>
                <td><InlineNumber v-model="it.price_sell" /></td>
                <td><InlineNumber v-model="it.price_partner" /></td>
                <td><InlineNumber v-model="it.price_net" /></td>
                <td><InlineNumber v-model="it.extra_fee" /></td>
                <td><InlineNumber v-model="it.extra_cost" /></td>
                <td>
                  <v-btn
                    size="x-small"
                    variant="text"
                    color="error"
                    :disabled="form.items.length <= 1"
                    @click="removeFormItem(idx)"
                  >
                    移除
                  </v-btn>
                </td>
              </tr>
            </tbody>
          </v-table>
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" @click="createDialog = false">取消</v-btn>
          <v-btn color="primary" variant="flat" :loading="creating" :disabled="!canSubmit" @click="submitCreate">
            建立
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-container>
</template>
