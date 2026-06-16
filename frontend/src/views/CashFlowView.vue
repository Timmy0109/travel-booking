<script setup>
// E3 金流提示：純顯示後端既算欄位（未收尾款、即將撥款），本頁唯讀、不計算金額。
import { ref, computed, onMounted } from 'vue'
import api from '../lib/api'
import { formatTWD } from '../lib/format'

// ── 未收尾款 ───────────────────────────────────────────
// 策略：抓 GET /orders 首頁（後端分頁），前端僅篩 outstanding_receivable>0 且非取消。
// 註：僅取首頁，量大時須改後端提供專屬「未收」端點或逐頁抓；此處依規格標明只抓首頁。
const receivables = ref([])
const loadingR = ref(false)
const erroredR = ref(false)

async function loadReceivables() {
  loadingR.value = true
  erroredR.value = false
  try {
    const { data } = await api.get('/orders')
    receivables.value = data.data.filter(
      (o) => (o.amounts?.outstanding_receivable ?? 0) > 0 && o.status !== 'cancelled',
    )
  } catch (e) {
    erroredR.value = true
  } finally {
    loadingR.value = false
  }
}

const receivableHeaders = [
  { title: '訂單', key: 'order_no', sortable: false },
  { title: '客戶', key: 'customer', sortable: false },
  { title: '應收', key: 'receivable', sortable: false, align: 'end' },
  { title: '未收尾款', key: 'outstanding', sortable: false, align: 'end' },
  { title: '狀態', key: 'status_label', sortable: false },
]

const totalOutstanding = computed(() =>
  receivables.value.reduce((s, o) => s + (o.amounts?.outstanding_receivable ?? 0), 0),
)

// ── 即將撥款 ───────────────────────────────────────────
// 策略：抓 GET /payments?status=pending_settle（後端已過濾待撥款），前端依預計撥款日排序。
const settlements = ref([])
const loadingS = ref(false)
const erroredS = ref(false)

const TODAY = new Date().toISOString().slice(0, 10)

async function loadSettlements() {
  loadingS.value = true
  erroredS.value = false
  try {
    const { data } = await api.get('/payments', { params: { status: 'pending_settle' } })
    settlements.value = data.data
      .filter((p) => p.expected_settle_date)
      .sort((a, b) => a.expected_settle_date.localeCompare(b.expected_settle_date))
  } catch (e) {
    erroredS.value = true
  } finally {
    loadingS.value = false
  }
}

const settlementHeaders = [
  { title: '訂單', key: 'order_no', sortable: false },
  { title: '客戶', key: 'customer', sortable: false },
  { title: '金額', key: 'amount', sortable: false, align: 'end' },
  { title: '預計撥款日', key: 'expected_settle_date', sortable: false },
  { title: '時程', key: 'due', sortable: false },
  { title: '狀態', key: 'status_label', sortable: false },
]

// 近 7 日待撥款筆數（含逾期與今天）
const dueSoonCount = computed(() => {
  const limit = new Date()
  limit.setDate(limit.getDate() + 7)
  const limitStr = limit.toISOString().slice(0, 10)
  return settlements.value.filter((p) => p.expected_settle_date <= limitStr).length
})

// 回傳時程標籤 {text,color}
function dueInfo(dateStr) {
  if (!dateStr) return { text: '—', color: 'default' }
  if (dateStr < TODAY) return { text: '逾期', color: 'error' }
  if (dateStr === TODAY) return { text: '今天', color: 'warning' }
  const d1 = new Date(dateStr)
  const d0 = new Date(TODAY)
  const days = Math.round((d1 - d0) / 86400000)
  return { text: `${days} 天內`, color: days <= 7 ? 'info' : 'default' }
}

onMounted(() => {
  loadReceivables()
  loadSettlements()
})
</script>

<template>
  <v-container fluid>
    <h2 class="text-h6 mb-4">金流提示</h2>

    <!-- KPI -->
    <v-row class="mb-2">
      <v-col cols="12" sm="6" md="4">
        <v-card variant="tonal" color="primary">
          <v-card-text>
            <div class="text-caption">未收尾款總額</div>
            <div class="text-h5">{{ formatTWD(totalOutstanding) }}</div>
          </v-card-text>
        </v-card>
      </v-col>
      <v-col cols="12" sm="6" md="4">
        <v-card variant="tonal" color="warning">
          <v-card-text>
            <div class="text-caption">近 7 日待撥款筆數</div>
            <div class="text-h5">{{ dueSoonCount }}</div>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- 未收尾款 -->
    <v-card class="mb-6">
      <v-card-title class="text-subtitle-1">未收尾款（僅顯示訂單首頁）</v-card-title>
      <v-alert v-if="erroredR" type="error" variant="tonal" class="ma-4">
        載入失敗。
        <template #append>
          <v-btn variant="text" size="small" @click="loadReceivables">重試</v-btn>
        </template>
      </v-alert>
      <v-data-table
        v-else
        :headers="receivableHeaders"
        :items="receivables"
        :loading="loadingR"
        :items-per-page="-1"
        hide-default-footer
      >
        <template #item.order_no="{ item }">
          <RouterLink :to="{ name: 'orders', query: { id: item.id } }">{{ item.order_no }}</RouterLink>
        </template>
        <template #item.customer="{ item }">{{ item.customer?.display_name }}</template>
        <template #item.receivable="{ item }">{{ formatTWD(item.amounts?.receivable) }}</template>
        <template #item.outstanding="{ item }">{{ formatTWD(item.amounts?.outstanding_receivable) }}</template>
        <template #item.status_label="{ item }">{{ item.status_label ?? item.status }}</template>
        <template #no-data>
          <div class="py-8 text-center text-medium-emphasis">目前沒有未收尾款 🎉</div>
        </template>
      </v-data-table>
    </v-card>

    <!-- 撥款即將到期 -->
    <v-card>
      <v-card-title class="text-subtitle-1">撥款即將到期</v-card-title>
      <v-alert v-if="erroredS" type="error" variant="tonal" class="ma-4">
        載入失敗。
        <template #append>
          <v-btn variant="text" size="small" @click="loadSettlements">重試</v-btn>
        </template>
      </v-alert>
      <v-data-table
        v-else
        :headers="settlementHeaders"
        :items="settlements"
        :loading="loadingS"
        :items-per-page="-1"
        hide-default-footer
      >
        <template #item.order_no="{ item }">
          <RouterLink :to="{ name: 'orders', query: { id: item.order?.id } }">
            {{ item.order?.order_no }}
          </RouterLink>
        </template>
        <template #item.customer="{ item }">{{ item.order?.customer_display_name }}</template>
        <template #item.amount="{ item }">{{ formatTWD(item.amount) }}</template>
        <template #item.due="{ item }">
          <v-chip :color="dueInfo(item.expected_settle_date).color" size="small" variant="tonal">
            {{ dueInfo(item.expected_settle_date).text }}
          </v-chip>
        </template>
        <template #item.status_label="{ item }">{{ item.status_label ?? item.status }}</template>
        <template #no-data>
          <div class="py-8 text-center text-medium-emphasis">目前沒有待撥款項目 🎉</div>
        </template>
      </v-data-table>
    </v-card>
  </v-container>
</template>
