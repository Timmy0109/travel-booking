<script setup>
// 新增訂單彈窗（區塊 2；ui-redesign 互動模型改版 §4.5）。
// 歸戶三欄（客人／旅行社／窗口）改用共用 EntityAutocomplete（內嵌 v-autocomplete：
// 打字即搜尋既有＋後端相似提示＋明確「新增」入口），三者體驗一致。
// - 客人：既有選 id，否則以新名 customer_name 送單（後端建新客人；不預先 POST）。
// - 旅行社：新增走 basicData.createAgency 先取 id 再帶入（後端 exists 驗證）。
// - 窗口：需先選旅行社；清單／相似用「本元件 local ref」，勿綁 basicData 全域 contacts
//   （避免與基礎資料頁 cross-talk）；換旅行社即清空窗口。
// 金額不在前端計算；order_no 由後端自動編號。建立成功後 emit('created')，由主表 refetch。
import { computed, reactive, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useOrdersStore } from '../stores/orders'
import { useBasicDataStore } from '../stores/basicData'
import { useUiStore } from '../stores/ui'
import EntityAutocomplete from './EntityAutocomplete.vue'
import { ORDER_STATUSES } from '../constants/order'
import { dateToYmd } from '../utils/date'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
})
const emit = defineEmits(['update:modelValue', 'created'])

const store = useOrdersStore()
const basic = useBasicDataStore()
const ui = useUiStore()
const { workflowStatuses } = storeToRefs(store)

const open = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
})

const workflowOptions = computed(() =>
  (workflowStatuses.value || []).map((w) => ({ title: w.name, value: w.id })),
)

// 三型 9 欄的欄位對照。
const priceGroups = [
  { label: '大人', qty: 'adult_qty', sell: 'adult_sell', net: 'adult_net' },
  { label: '不佔床', qty: 'no_bed_qty', sell: 'no_bed_sell', net: 'no_bed_net' },
  { label: '嬰兒', qty: 'infant_qty', sell: 'infant_sell', net: 'infant_net' },
]

function emptyForm() {
  return {
    customer_id: null,
    customer_name: '', // 既有選定名 或 待建立新名（依 customer_id 是否為 null 區分）
    agency_id: null,
    agency_name: '',
    agency_contact_id: null,
    depart_date: null,
    destination: '',
    group_code: '',
    status: '詢價中',
    workflow_status_id: null,
    notes: '',
    adult_qty: 0,
    adult_sell: 0,
    adult_net: 0,
    no_bed_qty: 0,
    no_bed_sell: 0,
    no_bed_net: 0,
    infant_qty: 0,
    infant_sell: 0,
    infant_net: 0,
  }
}
const form = reactive(emptyForm())
const submitting = ref(false)

// EntityAutocomplete 的 items/suggest 一律用本元件 local ref（含窗口，勿綁全域）。
const emptySuggest = () => ({ items: [], exact: [], similar: [] })
const customerItems = ref([])
const customerSuggest = ref(emptySuggest())
const agencyItems = ref([])
const agencySuggest = ref(emptySuggest())
const contactItems = ref([])
const contactSuggest = ref(emptySuggest())

// 依 id 去重合併多組候選（exact 優先，供 autocomplete 下拉挑選）。
function mergeById(...lists) {
  const seen = new Set()
  const out = []
  for (const list of lists) {
    for (const it of list || []) {
      if (it && it.id != null && !seen.has(it.id)) {
        seen.add(it.id)
        out.push(it)
      }
    }
  }
  return out
}

function resetForm() {
  Object.assign(form, emptyForm())
  customerItems.value = []
  customerSuggest.value = emptySuggest()
  agencyItems.value = []
  agencySuggest.value = emptySuggest()
  contactItems.value = []
  contactSuggest.value = emptySuggest()
}

// 每次開啟清空。
watch(open, (v) => {
  if (v) resetForm()
})

// --- 客人（既有選 id，否則帶 customer_name）--------------------------
async function onCustomerSearch(q) {
  const term = (q || '').trim()
  if (!term) {
    customerItems.value = []
    customerSuggest.value = emptySuggest()
    return
  }
  try {
    const r = await store.searchCustomers(term) // { items, exact, similar }
    customerItems.value = mergeById(r.exact, r.similar, r.items)
    customerSuggest.value = {
      items: r.items ?? [],
      exact: r.exact ?? [],
      similar: r.similar ?? [],
    }
  } catch {
    /* 搜尋失敗不阻擋輸入 */
  }
}
function onCustomerSelect(obj) {
  form.customer_id = obj?.id ?? null
  form.customer_name = obj?.name ?? ''
}
function onCustomerCreate(name) {
  // 不預先 POST；以新名送單，後端建立客人。
  form.customer_id = null
  form.customer_name = (name || '').trim()
}

// --- 旅行社（新增先取 id 再帶入）------------------------------------
function setAgency(a) {
  form.agency_id = a?.id ?? null
  form.agency_name = a?.name ?? ''
  // 換旅行社：清空窗口與其 local 清單。
  form.agency_contact_id = null
  contactItems.value = []
  contactSuggest.value = emptySuggest()
}
async function onAgencySearch(q) {
  const term = (q || '').trim()
  if (!term) {
    agencyItems.value = []
    agencySuggest.value = emptySuggest()
    return
  }
  try {
    const r = await basic.searchAgencies(term) // { items, exact, similar }
    agencyItems.value = mergeById(r.exact, r.similar, r.items)
    agencySuggest.value = { exact: r.exact ?? [], similar: r.similar ?? [] }
  } catch {
    ui.error('搜尋旅行社失敗')
  }
}
function onAgencySelect(obj) {
  setAgency(obj)
}
async function onAgencyCreate(name) {
  try {
    const agency = await basic.createAgency({ name })
    agencyItems.value = mergeById([agency], agencyItems.value)
    setAgency(agency)
  } catch (e) {
    ui.error(e?.response?.data?.message || '建立旅行社失敗')
  }
}

// --- 窗口（需先選旅行社；local ref，勿綁全域 contacts）--------------
async function onContactSearch(q) {
  const term = (q || '').trim()
  if (!term || !form.agency_id) {
    contactItems.value = []
    contactSuggest.value = emptySuggest()
    return
  }
  try {
    const r = await basic.searchContacts(form.agency_id, term) // { items, exact, similar }
    contactItems.value = mergeById(r.exact, r.similar, r.items)
    contactSuggest.value = { exact: r.exact ?? [], similar: r.similar ?? [] }
  } catch {
    ui.error('搜尋窗口失敗')
  }
}
function onContactSelect(obj) {
  form.agency_contact_id = obj?.id ?? null
}
async function onContactCreate(line_name) {
  if (!form.agency_id) return
  try {
    const c = await basic.createContact(form.agency_id, { line_name })
    contactItems.value = mergeById([c], contactItems.value)
    form.agency_contact_id = c.id
  } catch (e) {
    ui.error(e?.response?.data?.message || '建立窗口失敗')
  }
}

// --- 送出 ---------------------------------------------------------
const hasCustomer = computed(
  () => !!form.customer_id || form.customer_name.trim() !== '',
)
const canSubmit = computed(
  () => hasCustomer.value && !!form.agency_id && !!form.depart_date,
)

const num = (v) => {
  const n = Number(v)
  return Number.isFinite(n) ? n : 0
}

async function submit() {
  if (!canSubmit.value) return
  const payload = {
    depart_date: form.depart_date ? dateToYmd(form.depart_date) : null,
    destination: form.destination || null,
    group_code: form.group_code || null,
    status: form.status || null,
    workflow_status_id: form.workflow_status_id || null,
    notes: form.notes || null,
    agency_id: form.agency_id || null,
    agency_contact_id: form.agency_contact_id || null,
    adult_qty: num(form.adult_qty),
    adult_sell: num(form.adult_sell),
    adult_net: num(form.adult_net),
    no_bed_qty: num(form.no_bed_qty),
    no_bed_sell: num(form.no_bed_sell),
    no_bed_net: num(form.no_bed_net),
    infant_qty: num(form.infant_qty),
    infant_sell: num(form.infant_sell),
    infant_net: num(form.infant_net),
  }
  if (form.customer_id) payload.customer_id = form.customer_id
  else payload.customer_name = form.customer_name.trim()

  submitting.value = true
  try {
    await store.createOrder(payload)
    emit('created') // 主表 refetch（勿在此本地 push）
    open.value = false
  } catch (e) {
    ui.error(e?.response?.data?.message || '建立訂單失敗')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <v-dialog v-model="open" max-width="880" scrollable>
    <v-card class="order-dialog-card">
      <!-- 標題列 -->
      <v-toolbar color="primary" density="comfortable">
        <v-toolbar-title class="text-white">
          <div class="text-h6 font-weight-bold">新增訂單</div>
          <div class="text-caption" style="opacity: 0.78">訂單編號由系統自動編號</div>
        </v-toolbar-title>
        <template #append>
          <v-btn icon="mdi-close" variant="text" color="white" @click="open = false" />
        </template>
      </v-toolbar>

      <v-card-text class="pa-6">
        <!-- 歸戶三欄（EntityAutocomplete：打字搜尋既有＋相似提示＋新增） -->
        <v-row dense>
          <v-col cols="12" md="4">
            <EntityAutocomplete
              :model-value="form.customer_id"
              label="客人姓名"
              :items="customerItems"
              :suggest="customerSuggest"
              label-key="name"
              allow-create
              @search="onCustomerSearch"
              @update:selected="onCustomerSelect"
              @create="onCustomerCreate"
            />
            <div v-if="form.customer_id" class="text-caption text-success mt-1">
              已選既有客人：{{ form.customer_name }}
            </div>
            <div
              v-else-if="form.customer_name.trim()"
              class="text-caption text-primary mt-1"
            >
              將新增客人：{{ form.customer_name }}
            </div>
          </v-col>

          <v-col cols="12" md="4">
            <EntityAutocomplete
              :model-value="form.agency_id"
              label="旅行社"
              :items="agencyItems"
              :suggest="agencySuggest"
              label-key="name"
              allow-create
              @search="onAgencySearch"
              @update:selected="onAgencySelect"
              @create="onAgencyCreate"
            />
          </v-col>

          <v-col cols="12" md="4">
            <EntityAutocomplete
              :model-value="form.agency_contact_id"
              label="訂單業務窗口（LINE 名）"
              :items="contactItems"
              :suggest="contactSuggest"
              label-key="line_name"
              allow-create
              :disabled="!form.agency_id"
              :hint="form.agency_id ? '' : '請先選擇旅行社'"
              @search="onContactSearch"
              @update:selected="onContactSelect"
              @create="onContactCreate"
            />
          </v-col>
        </v-row>

        <v-divider class="my-5" />

        <!-- 基本欄 -->
        <v-row dense>
          <v-col cols="12" sm="4">
            <v-date-input
              v-model="form.depart_date"
              label="出發日期"
              input-format="yyyy-mm-dd"
              density="comfortable"
              variant="outlined"
              hide-details
              prepend-icon=""
              prepend-inner-icon="$calendar"
              clearable
            />
          </v-col>
          <v-col cols="12" sm="4">
            <v-text-field
              v-model="form.destination"
              label="目的地"
              density="comfortable"
              variant="outlined"
              hide-details
            />
          </v-col>
          <v-col cols="12" sm="4">
            <v-text-field
              v-model="form.group_code"
              label="團號"
              density="comfortable"
              variant="outlined"
              hide-details
            />
          </v-col>
        </v-row>

        <!-- 三型 9 欄 -->
        <div class="text-subtitle-2 mt-5 mb-2">人數／客報／NET</div>
        <v-card variant="outlined" rounded="lg">
          <v-table density="compact">
            <thead>
              <tr>
                <th class="text-left">類型</th>
                <th class="text-right">人數</th>
                <th class="text-right">客報</th>
                <th class="text-right">NET</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="grp in priceGroups" :key="grp.label">
                <td class="text-left">{{ grp.label }}</td>
                <td>
                  <v-text-field
                    v-model.number="form[grp.qty]"
                    type="number"
                    min="0"
                    reverse
                    density="compact"
                    variant="outlined"
                    hide-details
                  />
                </td>
                <td>
                  <v-text-field
                    v-model.number="form[grp.sell]"
                    type="number"
                    min="0"
                    reverse
                    density="compact"
                    variant="outlined"
                    hide-details
                  />
                </td>
                <td>
                  <v-text-field
                    v-model.number="form[grp.net]"
                    type="number"
                    min="0"
                    reverse
                    density="compact"
                    variant="outlined"
                    hide-details
                  />
                </td>
              </tr>
            </tbody>
          </v-table>
        </v-card>

        <!-- 狀態／作業流程 -->
        <v-row dense class="mt-4">
          <v-col cols="12" sm="6">
            <v-combobox
              v-model="form.status"
              :items="ORDER_STATUSES"
              label="狀態（可自訂）"
              density="comfortable"
              variant="outlined"
              hide-details
              clearable
            />
          </v-col>
          <v-col cols="12" sm="6">
            <v-select
              v-model="form.workflow_status_id"
              :items="workflowOptions"
              label="作業流程"
              density="comfortable"
              variant="outlined"
              hide-details
              clearable
            />
          </v-col>
        </v-row>

        <!-- 備註 -->
        <v-textarea
          v-model="form.notes"
          label="備註"
          rows="2"
          class="mt-4"
          density="comfortable"
          variant="outlined"
          hide-details
        />
      </v-card-text>

      <v-card-actions class="px-6 py-4" style="background-color: #fafbfc">
        <span v-if="!canSubmit" class="text-caption text-medium-emphasis">
          請填客人、旅行社與出發日期
        </span>
        <v-spacer />
        <v-btn variant="text" @click="open = false">取消</v-btn>
        <v-btn
          color="primary"
          variant="flat"
          size="large"
          :disabled="!canSubmit"
          :loading="submitting"
          data-test="submit-order"
          @click="submit"
        >
          建立訂單
        </v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<style scoped>
.order-dialog-card {
  border-radius: 16px;
}
</style>
