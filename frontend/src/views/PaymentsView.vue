<script setup>
// 收款登記（跨訂單列表 + 登記收款 + 低風險內聯編輯）。
// 金額一律由後端計算與回傳，前端只顯示（formatTWD），不自行計算。
import { ref, reactive, watch, onMounted } from 'vue'
import api from '../lib/api'
import { formatTWD, toInt } from '../lib/format'
import { useUiStore } from '../stores/ui'
import { useEnumsStore } from '../stores/enums'
import { useInlinePatch } from '../composables/useInlinePatch'
import InlineSelect from '../components/cells/InlineSelect.vue'
import InlineDate from '../components/cells/InlineDate.vue'

const ui = useUiStore()
const enums = useEnumsStore()
const { save } = useInlinePatch()

// ── 列表狀態 ───────────────────────────────────────────
const items = ref([])
const total = ref(0)
const loading = ref(false)
const errored = ref(false)
const search = ref('')
const statusFilter = ref(null)

// v-data-table-server 的分頁/排序狀態
const options = ref({ page: 1, itemsPerPage: 20 })

const headers = [
  { title: '訂單', key: 'order_no', sortable: false },
  { title: '客戶', key: 'customer', sortable: false },
  { title: '方向', key: 'direction_label', sortable: false },
  { title: '對象', key: 'counterparty_label', sortable: false },
  { title: '項目', key: 'item_label', sortable: false },
  { title: '方式', key: 'method_label', sortable: false },
  { title: '金額', key: 'amount', sortable: false, align: 'end' },
  { title: '客付日', key: 'customer_paid_date', sortable: false },
  { title: '預計撥款日', key: 'expected_settle_date', sortable: false },
  { title: '實際結算日', key: 'settled_date', sortable: false },
  { title: '狀態', key: 'status', sortable: false },
  { title: '收據號', key: 'receipt_no', sortable: false },
]

async function load() {
  loading.value = true
  errored.value = false
  try {
    const { data } = await api.get('/payments', {
      params: {
        search: search.value || undefined,
        status: statusFilter.value || undefined,
        page: options.value.page,
      },
    })
    items.value = data.data
    total.value = data.meta?.total ?? data.data.length
  } catch (e) {
    errored.value = true // 錯誤訊息由 api 攔截器顯示
  } finally {
    loading.value = false
  }
}

// v-data-table-server 觸發（含初次載入）
function onTableUpdate(opts) {
  options.value.page = opts.page
  options.value.itemsPerPage = opts.itemsPerPage
  load()
}

// 搜尋/篩選改變時回到第一頁重查（debounce 搜尋）
let searchTimer = null
watch(search, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    options.value.page = 1
    load()
  }, 300)
})
watch(statusFilter, () => {
  options.value.page = 1
  load()
})

// ── 內聯編輯（低風險：結算日、狀態；仍帶 expected_updated_at）──
function saveSettledDate(row, value) {
  save({
    row,
    key: 'settled_date',
    value,
    request: () =>
      api.patch('/payments/' + row.id, {
        settled_date: value,
        expected_updated_at: row.updated_at,
      }),
    onSuccess: (data) => Object.assign(row, data),
  })
}

function saveStatus(row, value) {
  save({
    row,
    key: 'status',
    value,
    request: () =>
      api.patch('/payments/' + row.id, {
        status: value,
        expected_updated_at: row.updated_at,
      }),
    onSuccess: (data) => Object.assign(row, data),
  })
}

// ── 登記收款 dialog ────────────────────────────────────
const dialog = ref(false)
const submitting = ref(false)
const orderOptions = ref([])
const orderSearchLoading = ref(false)

const blankForm = () => ({
  order: null, // 選中的訂單物件（v-autocomplete）
  direction: 'in',
  counterparty: 'customer',
  item: 'deposit',
  method: 'transfer',
  amount: null,
  customer_paid_date: null,
  bank_fee: null,
  issue_receipt: false,
})
const form = reactive(blankForm())

function openDialog() {
  Object.assign(form, blankForm())
  orderOptions.value = []
  dialog.value = true
}

// 訂單搜尋（v-autocomplete）
let orderTimer = null
function onOrderSearch(text) {
  clearTimeout(orderTimer)
  if (!text || text.length < 1) return
  orderTimer = setTimeout(async () => {
    orderSearchLoading.value = true
    try {
      const { data } = await api.get('/orders', { params: { search: text } })
      orderOptions.value = data.data.map((o) => ({
        id: o.id,
        title: `${o.order_no}　${o.customer?.display_name ?? ''}`,
      }))
    } catch (e) {
      // 攔截器處理
    } finally {
      orderSearchLoading.value = false
    }
  }, 300)
}

async function submit() {
  if (!form.order) {
    ui.error('請先選擇訂單')
    return
  }
  if (!toInt(form.amount)) {
    ui.error('請填寫金額')
    return
  }
  submitting.value = true
  try {
    await api.post('/orders/' + form.order + '/payments', {
      direction: form.direction,
      counterparty: form.counterparty,
      item: form.item,
      method: form.method,
      amount: toInt(form.amount),
      customer_paid_date: form.customer_paid_date || undefined,
      bank_fee: toInt(form.bank_fee) ?? undefined,
      issue_receipt: form.issue_receipt,
    })
    ui.success('收款已登記')
    dialog.value = false
    options.value.page = 1
    await load()
  } catch (e) {
    // 攔截器顯示錯誤
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  enums.load()
})
</script>

<template>
  <v-container fluid>
    <div class="d-flex align-center mb-4 flex-wrap ga-3">
      <h2 class="text-h6 me-auto">收款登記</h2>
      <v-text-field
        v-model="search"
        label="搜尋訂單編號"
        density="compact"
        variant="outlined"
        hide-details
        clearable
        style="max-width: 240px"
        prepend-inner-icon="mdi-magnify"
      />
      <v-select
        v-model="statusFilter"
        :items="enums.options('payment_status')"
        item-title="label"
        item-value="value"
        label="狀態"
        density="compact"
        variant="outlined"
        hide-details
        clearable
        style="max-width: 180px"
      />
      <v-btn color="primary" prepend-icon="mdi-cash-plus" @click="openDialog">登記收款</v-btn>
    </div>

    <v-alert v-if="errored" type="error" variant="tonal" class="mb-4">
      載入失敗，請稍後再試。
      <template #append>
        <v-btn variant="text" size="small" @click="load">重試</v-btn>
      </template>
    </v-alert>

    <v-data-table-server
      :headers="headers"
      :items="items"
      :items-length="total"
      :loading="loading"
      :page="options.page"
      :items-per-page="options.itemsPerPage"
      :items-per-page-options="[20]"
      @update:options="onTableUpdate"
    >
      <template #item.order_no="{ item }">
        <RouterLink :to="{ name: 'orders', query: { id: item.order?.id } }">
          {{ item.order?.order_no }}
        </RouterLink>
      </template>

      <template #item.customer="{ item }">
        {{ item.order?.customer_display_name }}
      </template>

      <template #item.amount="{ item }">{{ formatTWD(item.amount) }}</template>

      <template #item.expected_settle_date="{ item }">
        <span class="text-medium-emphasis">{{ item.expected_settle_date }}</span>
      </template>

      <template #item.settled_date="{ item }">
        <InlineDate
          :model-value="item.settled_date"
          @save="(v) => saveSettledDate(item, v)"
        />
      </template>

      <template #item.status="{ item }">
        <InlineSelect
          :model-value="item.status"
          :items="enums.options('payment_status')"
          @save="(v) => saveStatus(item, v)"
        />
      </template>

      <template #item.receipt_no="{ item }">
        {{ item.receipt_no || '—' }}
      </template>

      <template #no-data>
        <div class="py-8 text-center text-medium-emphasis">目前沒有收款紀錄</div>
      </template>
    </v-data-table-server>

    <!-- 登記收款 dialog -->
    <v-dialog v-model="dialog" max-width="560" persistent>
      <v-card>
        <v-card-title class="text-h6">登記收款</v-card-title>
        <v-card-text>
          <v-autocomplete
            v-model="form.order"
            :items="orderOptions"
            item-title="title"
            item-value="id"
            label="訂單"
            placeholder="輸入訂單編號或客戶名稱搜尋"
            :loading="orderSearchLoading"
            no-filter
            density="comfortable"
            variant="outlined"
            class="mb-2"
            @update:search="onOrderSearch"
          />
          <div class="d-flex ga-3 flex-wrap">
            <v-select
              v-model="form.direction"
              :items="enums.options('payment_direction')"
              item-title="label"
              item-value="value"
              label="方向"
              density="comfortable"
              variant="outlined"
              style="min-width: 160px; flex: 1"
            />
            <v-select
              v-model="form.counterparty"
              :items="enums.options('counterparty')"
              item-title="label"
              item-value="value"
              label="對象"
              density="comfortable"
              variant="outlined"
              style="min-width: 160px; flex: 1"
            />
          </div>
          <div class="d-flex ga-3 flex-wrap">
            <v-select
              v-model="form.item"
              :items="enums.options('payment_item')"
              item-title="label"
              item-value="value"
              label="項目"
              density="comfortable"
              variant="outlined"
              style="min-width: 160px; flex: 1"
            />
            <v-select
              v-model="form.method"
              :items="enums.options('payment_method')"
              item-title="label"
              item-value="value"
              label="方式"
              density="comfortable"
              variant="outlined"
              style="min-width: 160px; flex: 1"
            />
          </div>
          <div class="d-flex ga-3 flex-wrap">
            <v-text-field
              v-model="form.amount"
              type="number"
              label="金額"
              density="comfortable"
              variant="outlined"
              style="min-width: 160px; flex: 1"
            />
            <v-text-field
              v-model="form.bank_fee"
              type="number"
              label="手續費"
              density="comfortable"
              variant="outlined"
              style="min-width: 160px; flex: 1"
            />
          </div>
          <v-text-field
            v-model="form.customer_paid_date"
            type="date"
            label="客付日"
            density="comfortable"
            variant="outlined"
          />
          <v-switch
            v-model="form.issue_receipt"
            label="同時開立收據"
            color="primary"
            hide-details
            inset
          />
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" :disabled="submitting" @click="dialog = false">取消</v-btn>
          <v-btn color="primary" variant="flat" :loading="submitting" @click="submit">登記</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-container>
</template>
