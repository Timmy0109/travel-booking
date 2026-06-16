<script setup>
// 出團總表：選團 → 載入該團旅客名單，房型/餐食即時內聯編輯；
// 行程 CRUD（新增/編輯 dialog）；E2 匯出 CSV（含 BOM 防中文亂碼）與列印（@media print）。
// 註：金額不在此頁顯示計算，護照號碼僅顯示後端遮罩值。
import { ref, reactive, computed, watch, onMounted } from 'vue'
import api from '../lib/api'
import { useUiStore } from '../stores/ui'
import { useEnumsStore } from '../stores/enums'
import { useInlinePatch } from '../composables/useInlinePatch'
import InlineSelect from '../components/cells/InlineSelect.vue'
import InlineText from '../components/cells/InlineText.vue'

const ui = useUiStore()
const enums = useEnumsStore()
const { save: inlineSave } = useInlinePatch()

const roomTypeOptions = computed(() => enums.options('room_type'))
const tourTypeOptions = computed(() => enums.options('tour_type'))

// ---- 選團 autocomplete（GET /tours?search=）----
const tourSelectId = ref(null)
const tourSearch = ref('')
const tourItems = ref([])
const tourSearchLoading = ref(false)
let tourTimer = null

function tourTitle(t) {
  const parts = []
  if (t.group_code) parts.push(t.group_code)
  parts.push(t.destination)
  if (t.depart_date) parts.push(t.depart_date)
  return parts.join(' / ')
}

async function searchTours(q) {
  tourSearchLoading.value = true
  try {
    const { data } = await api.get('/tours', { params: { search: q || undefined } })
    tourItems.value = (data.data ?? []).map((t) => ({ value: t.id, title: tourTitle(t), raw: t }))
  } catch (e) {
    tourItems.value = []
  } finally {
    tourSearchLoading.value = false
  }
}
watch(tourSearch, (q) => {
  clearTimeout(tourTimer)
  tourTimer = setTimeout(() => searchTours(q), 300)
})
watch(tourSelectId, (id) => {
  if (id) loadRoster(id)
})

// ---- 名單載入（GET /tours/{id}/roster）----
const tour = ref(null)
const roster = ref([])
const loading = ref(false)
const loadError = ref(false)

async function loadRoster(id) {
  loading.value = true
  loadError.value = false
  try {
    const { data } = await api.get('/tours/' + id + '/roster')
    tour.value = data.tour
    roster.value = data.roster ?? []
  } catch (e) {
    loadError.value = true
    tour.value = null
    roster.value = []
  } finally {
    loading.value = false
  }
}

// ---- 團資訊摘要 ----
const paxCount = computed(() => roster.value.length)
const roomCount = computed(() => {
  // 房數：依 room_no 去重（排除空房號），空房號者各算一筆未配房
  const filled = new Set()
  let unassigned = 0
  for (const r of roster.value) {
    if (r.room_no) filled.add(r.room_no)
    else unassigned += 1
  }
  return { rooms: filled.size, unassigned }
})

// ---- 名單表（client 分頁，本團人數有限）----
const headers = [
  { title: '訂單', key: 'order_no', sortable: true },
  { title: '中文姓名', key: 'name_cn', sortable: true },
  { title: '護照英文名', key: 'name_passport', sortable: true },
  { title: '人別', key: 'pax_type', sortable: true, width: 100 },
  { title: '房號', key: 'room_no', sortable: true, width: 110 },
  { title: '房型', key: 'room_type', sortable: false, width: 130 },
  { title: '餐食備註', key: 'meal_note', sortable: false, width: 160 },
  { title: '護照', key: 'passport', sortable: false, width: 140 },
  { title: '飲食需求', key: 'diet_needs', sortable: false },
  { title: '座位偏好', key: 'seat_pref', sortable: false },
]

// 就地替換名單中的一列（PATCH 回傳更新後資源）
function replaceRow(updated) {
  if (!updated) return
  const idx = roster.value.findIndex((r) => r.id === updated.id)
  if (idx !== -1) roster.value[idx] = updated
}

function saveRoomNo(row, value) {
  inlineSave({
    row,
    key: 'room_no',
    value,
    request: () => api.patch('/order-travelers/' + row.id, { room_no: value }),
    onSuccess: replaceRow,
  })
}
function saveRoomType(row, value) {
  inlineSave({
    row,
    key: 'room_type',
    value,
    request: () => api.patch('/order-travelers/' + row.id, { room_type: value }),
    onSuccess: replaceRow,
  })
}
function saveMealNote(row, value) {
  inlineSave({
    row,
    key: 'meal_note',
    value,
    request: () => api.patch('/order-travelers/' + row.id, { meal_note: value }),
    onSuccess: replaceRow,
  })
}

// ---- E2 匯出 CSV ----
function csvCell(v) {
  const s = v === null || v === undefined ? '' : String(v)
  // 含逗號/引號/換行則以雙引號包裹並跳脫
  if (/[",\n]/.test(s)) return '"' + s.replace(/"/g, '""') + '"'
  return s
}

function exportCsv() {
  if (!roster.value.length) {
    ui.error('目前沒有名單可匯出')
    return
  }
  const cols = ['訂單', '中文姓名', '護照英文名', '房號', '房型', '餐食', '飲食需求', '座位']
  const rows = roster.value.map((r) => [
    r.order_no,
    r.traveler?.name_cn,
    r.traveler?.name_passport,
    r.room_no,
    r.room_type_label,
    r.meal_note,
    r.traveler?.diet_needs,
    r.traveler?.seat_pref,
  ])
  const lines = [cols, ...rows].map((row) => row.map(csvCell).join(','))
  // 前置 BOM 防 Excel 中文亂碼
  const content = '﻿' + lines.join('\r\n')
  const blob = new Blob([content], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  const dest = tour.value?.destination ?? '出團'
  const date = tour.value?.depart_date ?? ''
  a.download = `出團總表_${dest}_${date}.csv`
  document.body.appendChild(a)
  a.click()
  document.body.removeChild(a)
  URL.revokeObjectURL(url)
}

function printRoster() {
  window.print()
}

// ---- 行程 dialog（新增/編輯）----
const tourDialog = ref(false)
const tourDialogMode = ref('create') // create | edit
const tourSaving = ref(false)
const tourForm = reactive({
  id: null,
  group_code: '',
  destination: '',
  depart_date: '',
  days: null,
  tour_type: null,
  airline: '',
  itinerary_url: '',
  supplier_id: null,
})

// 承辦旅行社下拉（GET /suppliers）
const supplierItems = ref([])
async function loadSuppliers() {
  try {
    const { data } = await api.get('/suppliers')
    supplierItems.value = (data.data ?? []).map((s) => ({ value: s.id, title: s.name }))
  } catch (e) {
    supplierItems.value = []
  }
}

function openCreateTour() {
  tourDialogMode.value = 'create'
  Object.assign(tourForm, {
    id: null,
    group_code: '',
    destination: '',
    depart_date: '',
    days: null,
    tour_type: tourTypeOptions.value[0]?.value ?? null,
    airline: '',
    itinerary_url: '',
    supplier_id: null,
  })
  loadSuppliers()
  tourDialog.value = true
}

function openEditTour() {
  if (!tour.value) return
  tourDialogMode.value = 'edit'
  Object.assign(tourForm, {
    id: tour.value.id,
    group_code: tour.value.group_code ?? '',
    destination: tour.value.destination ?? '',
    depart_date: tour.value.depart_date ?? '',
    days: tour.value.days ?? null,
    tour_type: tour.value.tour_type ?? null,
    airline: tour.value.airline ?? '',
    itinerary_url: tour.value.itinerary_url ?? '',
    supplier_id: tour.value.supplier?.id ?? null,
  })
  loadSuppliers()
  tourDialog.value = true
}

const canSubmitTour = computed(
  () => tourForm.destination && tourForm.depart_date && tourForm.days,
)

async function submitTour() {
  if (!canSubmitTour.value) {
    ui.error('請填寫目的地、出發日與天數')
    return
  }
  tourSaving.value = true
  const days = parseInt(tourForm.days, 10)
  const payload = {
    group_code: tourForm.group_code || undefined,
    destination: tourForm.destination,
    depart_date: tourForm.depart_date,
    days: Number.isNaN(days) ? undefined : days,
    tour_type: tourForm.tour_type || undefined,
    airline: tourForm.airline || undefined,
    itinerary_url: tourForm.itinerary_url || undefined,
    supplier_id: tourForm.supplier_id || undefined,
  }
  try {
    if (tourDialogMode.value === 'create') {
      const { data } = await api.post('/tours', payload)
      ui.success('已新增行程')
      const created = data.data ?? data
      tourDialog.value = false
      // 自動選用新建行程
      if (created?.id) {
        tourItems.value = [
          { value: created.id, title: tourTitle(created), raw: created },
          ...tourItems.value,
        ]
        tourSelectId.value = created.id
      }
    } else {
      await api.patch('/tours/' + tourForm.id, payload)
      ui.success('已更新行程')
      tourDialog.value = false
      if (tourSelectId.value) loadRoster(tourSelectId.value)
    }
  } catch (e) {
    // 攔截器已提示
  } finally {
    tourSaving.value = false
  }
}

onMounted(() => searchTours(''))
</script>

<template>
  <v-container fluid>
    <div class="no-print">
      <div class="d-flex align-center mb-4">
        <h2 class="text-h6">出團總表</h2>
      </div>

      <!-- 選團工具列 -->
      <v-row dense align="center" class="mb-2">
        <v-col cols="12" sm="6" md="5">
          <v-autocomplete
            v-model="tourSelectId"
            v-model:search="tourSearch"
            :items="tourItems"
            :loading="tourSearchLoading"
            label="選擇出團（團號／目的地／出發日）"
            density="compact"
            variant="outlined"
            hide-details
            no-filter
            clearable
            prepend-inner-icon="mdi-magnify"
          />
        </v-col>
        <v-col cols="12" sm="6" md="7" class="text-sm-right">
          <v-btn color="primary" prepend-icon="mdi-plus" class="me-2" @click="openCreateTour">
            新增行程
          </v-btn>
          <v-btn
            variant="tonal"
            prepend-icon="mdi-pencil"
            :disabled="!tour"
            @click="openEditTour"
          >
            編輯行程
          </v-btn>
        </v-col>
      </v-row>
    </div>

    <!-- 未選團提示 -->
    <v-alert v-if="!tourSelectId && !loading" type="info" variant="tonal" class="no-print">
      請先選擇出團，即可查看該團旅客名單與房型安排。
    </v-alert>

    <!-- 載入失敗 -->
    <v-alert v-if="loadError" type="error" variant="tonal" class="mb-3 no-print">
      載入名單失敗。
      <template #append>
        <v-btn size="small" variant="text" @click="loadRoster(tourSelectId)">重試</v-btn>
      </template>
    </v-alert>

    <!-- 團資訊卡（含列印抬頭） -->
    <v-card v-if="tour" class="mb-3 print-area" variant="outlined">
      <v-card-text>
        <div class="text-h6 mb-2">
          {{ tour.group_code ? tour.group_code + '　' : '' }}{{ tour.destination }}
        </div>
        <v-row dense>
          <v-col cols="6" sm="4" md="2">
            <div class="text-caption text-medium-emphasis">出發日</div>
            <div>{{ tour.depart_date }}</div>
          </v-col>
          <v-col cols="6" sm="4" md="2">
            <div class="text-caption text-medium-emphasis">天數</div>
            <div>{{ tour.days }} 天</div>
          </v-col>
          <v-col cols="6" sm="4" md="2">
            <div class="text-caption text-medium-emphasis">類型</div>
            <div>{{ tour.tour_type_label }}</div>
          </v-col>
          <v-col cols="6" sm="4" md="2">
            <div class="text-caption text-medium-emphasis">航空</div>
            <div>{{ tour.airline || '—' }}</div>
          </v-col>
          <v-col cols="6" sm="4" md="2">
            <div class="text-caption text-medium-emphasis">承辦社</div>
            <div>{{ tour.supplier?.name || '—' }}</div>
          </v-col>
          <v-col cols="6" sm="4" md="2">
            <div class="text-caption text-medium-emphasis">總人數</div>
            <div>{{ paxCount }} 人</div>
          </v-col>
        </v-row>
        <div class="text-caption text-medium-emphasis mt-2">
          房數摘要：已配 {{ roomCount.rooms }} 房<span v-if="roomCount.unassigned">
            ，未配房 {{ roomCount.unassigned }} 人</span>
        </div>
      </v-card-text>
    </v-card>

    <!-- 工具列：匯出／列印 -->
    <div v-if="tour" class="d-flex mb-2 no-print">
      <v-spacer />
      <v-btn variant="text" prepend-icon="mdi-download" class="me-2" @click="exportCsv">
        匯出 CSV
      </v-btn>
      <v-btn variant="text" prepend-icon="mdi-printer" @click="printRoster">列印</v-btn>
    </div>

    <!-- 名單表 -->
    <v-data-table
      v-if="tour"
      class="print-area"
      :headers="headers"
      :items="roster"
      :loading="loading"
      item-value="id"
      density="comfortable"
      :items-per-page="-1"
    >
      <template #[`item.pax_type`]="{ item }">
        {{ item.pax_type_label }}
      </template>

      <template #[`item.room_no`]="{ item }">
        <InlineText :model-value="item.room_no" @save="(v) => saveRoomNo(item, v)" />
      </template>

      <template #[`item.room_type`]="{ item }">
        <InlineSelect
          :model-value="item.room_type"
          :items="roomTypeOptions"
          @save="(v) => saveRoomType(item, v)"
        />
      </template>

      <template #[`item.meal_note`]="{ item }">
        <InlineText :model-value="item.meal_note" @save="(v) => saveMealNote(item, v)" />
      </template>

      <template #[`item.name_cn`]="{ item }">
        {{ item.traveler?.name_cn }}
      </template>
      <template #[`item.name_passport`]="{ item }">
        {{ item.traveler?.name_passport }}
      </template>
      <template #[`item.diet_needs`]="{ item }">
        {{ item.traveler?.diet_needs }}
      </template>
      <template #[`item.seat_pref`]="{ item }">
        {{ item.traveler?.seat_pref }}
      </template>

      <!-- 護照狀態：有圖示／到期日（號碼為遮罩唯讀） -->
      <template #[`item.passport`]="{ item }">
        <div class="d-flex align-center">
          <v-icon
            :icon="item.traveler?.has_passport_image ? 'mdi-image-check' : 'mdi-image-off-outline'"
            :color="item.traveler?.has_passport_image ? 'success' : 'grey'"
            size="small"
            class="me-1"
            :title="item.traveler?.has_passport_image ? '已上傳護照影本' : '尚無護照影本'"
          />
          <span class="text-caption">
            {{ item.traveler?.passport_no || '—' }}
            <template v-if="item.traveler?.passport_expiry">
              ／{{ item.traveler.passport_expiry }}
            </template>
          </span>
        </div>
      </template>

      <template #no-data>
        <div class="pa-6 text-medium-emphasis">此團目前沒有旅客名單。</div>
      </template>
    </v-data-table>

    <!-- 行程 dialog -->
    <v-dialog v-model="tourDialog" max-width="640" persistent>
      <v-card>
        <v-card-title class="text-h6">
          {{ tourDialogMode === 'create' ? '新增行程' : '編輯行程' }}
        </v-card-title>
        <v-card-text>
          <v-row dense>
            <v-col cols="12" sm="6">
              <v-text-field
                v-model="tourForm.group_code"
                label="團號（選填）"
                density="compact"
                variant="outlined"
              />
            </v-col>
            <v-col cols="12" sm="6">
              <v-text-field
                v-model="tourForm.destination"
                label="目的地 *"
                density="compact"
                variant="outlined"
              />
            </v-col>
            <v-col cols="12" sm="6">
              <v-text-field
                v-model="tourForm.depart_date"
                label="出發日 *"
                type="date"
                density="compact"
                variant="outlined"
              />
            </v-col>
            <v-col cols="6" sm="3">
              <v-text-field
                v-model="tourForm.days"
                label="天數 *"
                type="number"
                min="1"
                density="compact"
                variant="outlined"
              />
            </v-col>
            <v-col cols="6" sm="3">
              <v-select
                v-model="tourForm.tour_type"
                :items="tourTypeOptions"
                item-title="label"
                item-value="value"
                label="類型"
                density="compact"
                variant="outlined"
              />
            </v-col>
            <v-col cols="12" sm="6">
              <v-text-field
                v-model="tourForm.airline"
                label="航空公司"
                density="compact"
                variant="outlined"
              />
            </v-col>
            <v-col cols="12" sm="6">
              <v-select
                v-model="tourForm.supplier_id"
                :items="supplierItems"
                label="承辦旅行社"
                density="compact"
                variant="outlined"
                clearable
              />
            </v-col>
            <v-col cols="12">
              <v-text-field
                v-model="tourForm.itinerary_url"
                label="行程網址"
                density="compact"
                variant="outlined"
              />
            </v-col>
          </v-row>
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" @click="tourDialog = false">取消</v-btn>
          <v-btn
            color="primary"
            variant="flat"
            :loading="tourSaving"
            :disabled="!canSubmitTour"
            @click="submitTour"
          >
            {{ tourDialogMode === 'create' ? '建立' : '儲存' }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-container>
</template>

<style scoped>
/* 列印時只顯示名單與團資訊抬頭 */
@media print {
  .no-print {
    display: none !important;
  }
}
</style>

<style>
/* 列印：隱藏應用外框（工具列／導覽），只留出團總表內容 */
@media print {
  .v-app-bar,
  .v-navigation-drawer {
    display: none !important;
  }
  /* 抽屜收合時 v-main 仍有左側 padding，列印時歸零 */
  .v-main {
    padding: 0 !important;
  }
}
</style>
