<script setup>
// 新增訂單彈窗（區塊 2）。
// 客人：打字即時顯示相似既有客戶（防重複），選既有帶 customer_id，否則以新名 customer_name 交後端建立。
// 旅行社／窗口：沿用區塊 1 basicData 的打字搜尋＋相似提示＋建檔（EntityPickerDialog）。
// order_no 由後端自動編，不填；三型 9 欄為非負整數。金額不在前端計算。
import { computed, reactive, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useOrdersStore } from '../stores/orders'
import { useBasicDataStore } from '../stores/basicData'
import { useUiStore } from '../stores/ui'
import SimilarNameHint from './SimilarNameHint.vue'
import EntityPickerDialog from './EntityPickerDialog.vue'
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

function emptyForm() {
  return {
    customer_id: null,
    customer_name: '',
    agency: null,
    agency_id: null,
    agency_contact: null,
    agency_contact_id: null,
    depart_date: null,
    destination: '',
    group_code: '',
    status: '詢價中',
    workflow_status_id: null,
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

// 客人相似提示暫存。
const custSuggest = ref({ items: [], exact: [], similar: [] })
let custTimer = null

function resetForm() {
  Object.assign(form, emptyForm())
  custSuggest.value = { items: [], exact: [], similar: [] }
}

// 每次開啟清空。
watch(open, (v) => {
  if (v) resetForm()
})

// 打字搜尋既有客人（防重複）。輸入即視為「新名」，選了既有才綁 id。
function onCustInput(v) {
  form.customer_name = v || ''
  form.customer_id = null
  clearTimeout(custTimer)
  const term = (v || '').trim()
  if (!term) {
    custSuggest.value = { items: [], exact: [], similar: [] }
    return
  }
  custTimer = setTimeout(async () => {
    try {
      custSuggest.value = await store.searchCustomers(term)
    } catch {
      /* 搜尋失敗不阻擋輸入 */
    }
  }, 300)
}
function pickCustomer(c) {
  form.customer_id = c.id
  form.customer_name = c.name
  custSuggest.value = { items: [], exact: [], similar: [] }
}

// 客人建議清單（合併 exact + similar + items，去重）。
const customerCandidates = computed(() => {
  const seen = new Set()
  const out = []
  for (const c of [...custSuggest.value.exact, ...custSuggest.value.similar, ...custSuggest.value.items]) {
    if (c && !seen.has(c.id)) {
      seen.add(c.id)
      out.push(c)
    }
  }
  return out
})

// --- 旅行社 picker ------------------------------------------------
const agencyPicker = ref(false)
const agencyItems = ref([])
const agencySuggest = ref({ exact: [], similar: [] })
async function onAgencySearch(q) {
  const term = (q || '').trim()
  if (!term) {
    agencyItems.value = []
    agencySuggest.value = { exact: [], similar: [] }
    return
  }
  try {
    const r = await basic.searchAgencies(term)
    agencyItems.value = r.items ?? []
    agencySuggest.value = { exact: r.exact ?? [], similar: r.similar ?? [] }
  } catch (e) {
    ui.error('搜尋旅行社失敗')
  }
}
function setAgency(a) {
  form.agency = a
  form.agency_id = a?.id ?? null
  form.agency_contact = null
  form.agency_contact_id = null
}
function onAgencySelect(a) {
  setAgency(a)
}
async function onAgencyCreate(name) {
  try {
    setAgency(await basic.createAgency({ name }))
  } catch (e) {
    ui.error(e?.response?.data?.message || '建立旅行社失敗')
  }
}

// --- 窗口 picker（需先選旅行社）-----------------------------------
const contactPicker = ref(false)
const contactItems = ref([])
const contactSuggest = ref({ exact: [], similar: [] })
function openContactPicker() {
  if (!form.agency_id) {
    ui.error('請先選擇旅行社')
    return
  }
  contactItems.value = []
  contactSuggest.value = { exact: [], similar: [] }
  contactPicker.value = true
}
async function onContactSearch(q) {
  const term = (q || '').trim()
  if (!term || !form.agency_id) {
    contactItems.value = []
    contactSuggest.value = { exact: [], similar: [] }
    return
  }
  try {
    const r = await basic.searchContacts(form.agency_id, term)
    contactItems.value = r.items ?? []
    contactSuggest.value = { exact: r.exact ?? [], similar: r.similar ?? [] }
  } catch (e) {
    ui.error('搜尋窗口失敗')
  }
}
function onContactSelect(c) {
  form.agency_contact = c
  form.agency_contact_id = c?.id ?? null
}
async function onContactCreate(line_name) {
  try {
    const c = await basic.createContact(form.agency_id, { line_name })
    form.agency_contact = c
    form.agency_contact_id = c.id
  } catch (e) {
    ui.error(e?.response?.data?.message || '建立窗口失敗')
  }
}

// --- 送出 ---------------------------------------------------------
const canSubmit = computed(() => !!form.customer_id || form.customer_name.trim() !== '')
const num = (v) => {
  const n = Number(v)
  return Number.isFinite(n) ? n : 0
}

async function submit() {
  if (!canSubmit.value) {
    ui.error('請輸入客人姓名')
    return
  }
  const payload = {
    depart_date: form.depart_date ? dateToYmd(form.depart_date) : null,
    destination: form.destination || null,
    group_code: form.group_code || null,
    status: form.status || null,
    workflow_status_id: form.workflow_status_id || null,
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
    emit('created')
    open.value = false
  } catch (e) {
    ui.error(e?.response?.data?.message || '建立訂單失敗')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <v-dialog v-model="open" max-width="900" scrollable>
    <v-card>
      <v-card-title>新增訂單</v-card-title>
      <v-card-text>
        <!-- 客人 -->
        <div class="text-subtitle-2 mb-1">客人</div>
        <v-text-field
          :model-value="form.customer_name"
          label="客人姓名（打字搜尋既有，或直接以新名建立）"
          density="compact"
          variant="outlined"
          hide-details
          clearable
          @update:model-value="onCustInput"
        />
        <div v-if="form.customer_id" class="text-caption text-success mt-1">
          已選既有客人：{{ form.customer_name }}
        </div>
        <SimilarNameHint :query="form.customer_name" :similar="custSuggest.similar" label-key="name" />
        <v-list v-if="customerCandidates.length && !form.customer_id" density="compact" class="mt-1">
          <v-list-item
            v-for="c in customerCandidates"
            :key="c.id"
            :title="c.name"
            @click="pickCustomer(c)"
          />
        </v-list>

        <!-- 旅行社／窗口 -->
        <v-row class="mt-2">
          <v-col cols="12" sm="6">
            <div class="text-subtitle-2 mb-1">旅行社</div>
            <div class="d-flex align-center ga-2">
              <span class="text-body-2">{{ form.agency?.name || '（未選）' }}</span>
              <v-btn size="small" variant="tonal" @click="agencyPicker = true">選擇/建立</v-btn>
            </div>
          </v-col>
          <v-col cols="12" sm="6">
            <div class="text-subtitle-2 mb-1">訂單業務（窗口）</div>
            <div class="d-flex align-center ga-2">
              <span class="text-body-2">{{ form.agency_contact?.line_name || '（未選）' }}</span>
              <v-btn size="small" variant="tonal" :disabled="!form.agency_id" @click="openContactPicker">
                選擇/建立
              </v-btn>
            </div>
          </v-col>
        </v-row>

        <!-- 基本欄 -->
        <v-row class="mt-1">
          <v-col cols="12" sm="4">
            <v-date-input
              v-model="form.depart_date"
              label="出發日期"
              input-format="yyyy-mm-dd"
              density="compact"
              variant="outlined"
              hide-details
              prepend-icon=""
              prepend-inner-icon="$calendar"
              clearable
            />
          </v-col>
          <v-col cols="12" sm="4">
            <v-text-field v-model="form.destination" label="目的地" density="compact" variant="outlined" hide-details />
          </v-col>
          <v-col cols="12" sm="4">
            <v-text-field v-model="form.group_code" label="團號" density="compact" variant="outlined" hide-details />
          </v-col>
        </v-row>

        <!-- 三型 9 欄 -->
        <div class="text-subtitle-2 mt-3 mb-1">人數／客報／NET</div>
        <v-row v-for="grp in [
          { label: '大人', qty: 'adult_qty', sell: 'adult_sell', net: 'adult_net' },
          { label: '不佔床', qty: 'no_bed_qty', sell: 'no_bed_sell', net: 'no_bed_net' },
          { label: '嬰兒', qty: 'infant_qty', sell: 'infant_sell', net: 'infant_net' },
        ]" :key="grp.label" dense class="align-center">
          <v-col cols="12" sm="1" class="py-1">
            <span class="text-body-2">{{ grp.label }}</span>
          </v-col>
          <v-col cols="4" sm="3" class="py-1">
            <v-text-field v-model.number="form[grp.qty]" label="人數" type="number" min="0" density="compact" variant="outlined" hide-details />
          </v-col>
          <v-col cols="4" sm="4" class="py-1">
            <v-text-field v-model.number="form[grp.sell]" label="客報" type="number" min="0" density="compact" variant="outlined" hide-details />
          </v-col>
          <v-col cols="4" sm="4" class="py-1">
            <v-text-field v-model.number="form[grp.net]" label="NET" type="number" min="0" density="compact" variant="outlined" hide-details />
          </v-col>
        </v-row>

        <!-- 狀態／作業流程 -->
        <v-row class="mt-1">
          <v-col cols="12" sm="6">
            <v-combobox
              v-model="form.status"
              :items="ORDER_STATUSES"
              label="狀態（五階段，亦可自訂）"
              density="compact"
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
              density="compact"
              variant="outlined"
              hide-details
              clearable
            />
          </v-col>
        </v-row>
      </v-card-text>

      <v-card-actions>
        <v-spacer />
        <v-btn variant="text" @click="open = false">取消</v-btn>
        <v-btn color="primary" :disabled="!canSubmit" :loading="submitting" data-test="submit-order" @click="submit">
          建立
        </v-btn>
      </v-card-actions>
    </v-card>

    <!-- 旅行社選擇/建立 -->
    <EntityPickerDialog
      v-model="agencyPicker"
      title="選擇旅行社"
      label-key="name"
      :current="form.agency"
      :items="agencyItems"
      :suggest="agencySuggest"
      @search="onAgencySearch"
      @select="onAgencySelect"
      @create="onAgencyCreate"
    />

    <!-- 窗口選擇/建立 -->
    <EntityPickerDialog
      v-model="contactPicker"
      title="選擇訂單業務窗口"
      label-key="line_name"
      :current="form.agency_contact"
      :items="contactItems"
      :suggest="contactSuggest"
      @search="onContactSearch"
      @select="onContactSelect"
      @create="onContactCreate"
    />
  </v-dialog>
</template>
