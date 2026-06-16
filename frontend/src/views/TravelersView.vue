<script setup>
// 旅客資料（含護照）：伺服器分頁列表、非護照欄位即時內聯（PATCH /travelers/{id}）、
// 護照敏感操作（檢視完整號碼／改號／上傳·檢視·刪除護照圖）——每次存取後端都會寫 access log，
// 故所有敏感操作前先提示「護照為個資、存取均留紀錄」。禁 v-html，姓名/備註一律插值。
import { ref, computed, watch, onUnmounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '../lib/api'
import { useUiStore } from '../stores/ui'
import { useEnumsStore } from '../stores/enums'
import { useInlinePatch } from '../composables/useInlinePatch'
import InlineSelect from '../components/cells/InlineSelect.vue'
import InlineText from '../components/cells/InlineText.vue'
import InlineDate from '../components/cells/InlineDate.vue'

const route = useRoute()
const ui = useUiStore()
const enums = useEnumsStore()
const { save: inlineSave } = useInlinePatch()

// ---- 列表狀態（三態）----
const items = ref([])
const total = ref(0)
const loading = ref(false)
const loadError = ref(false)

const search = ref(route.query.search ?? '')
const options = ref({ page: 1, itemsPerPage: 20 })

const ocrStatusOptions = computed(() => enums.options('ocr_status'))

const headers = [
  { title: '客戶', key: 'customer', sortable: false, width: 130 },
  { title: '中文姓名', key: 'name_cn', sortable: false, width: 130 },
  { title: '護照英文姓名', key: 'name_passport', sortable: false, width: 160 },
  { title: '生日', key: 'birthday', sortable: false, width: 150 },
  { title: '護照號碼', key: 'passport_no', sortable: false, width: 200 },
  { title: '效期', key: 'passport_expiry', sortable: false, width: 150 },
  { title: '飲食', key: 'diet_needs', sortable: false, width: 120 },
  { title: '房型偏好', key: 'room_pref', sortable: false, width: 120 },
  { title: '座位偏好', key: 'seat_pref', sortable: false, width: 120 },
  { title: 'OCR 狀態', key: 'ocr_status', sortable: false, width: 130 },
  { title: '來源', key: 'data_source', sortable: false, width: 100 },
  { title: '護照圖', key: 'passport_image', sortable: false, width: 200 },
]

// ---- 載入列表 ----
async function loadTravelers() {
  loading.value = true
  loadError.value = false
  try {
    const { data } = await api.get('/travelers', {
      params: {
        search: search.value || undefined,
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

function onOptions(opts) {
  options.value = opts
  loadTravelers()
}

let searchTimer = null
watch(search, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    options.value.page = 1
    loadTravelers()
  }, 350)
})

// ---- 非護照欄位內聯（PATCH /travelers/{id}）----
function savePatch(row, key, value) {
  inlineSave({
    row,
    key,
    value,
    request: () => api.patch('/travelers/' + row.id, { [key]: value }),
  })
}

// ---- 檢視完整護照號碼 / 改號（會寫 access log）----
const numberDialog = ref(false)
const numberRow = ref(null)
const fullNumber = ref('')
const numberLoading = ref(false)
const editNumber = ref('') // 改號輸入框
const savingNumber = ref(false)

// 先確認「此存取將被記錄」，確認後才取完整值
const numberConfirm = ref(false)
function askViewNumber(row) {
  numberRow.value = row
  numberConfirm.value = true
}
async function confirmViewNumber() {
  numberConfirm.value = false
  const row = numberRow.value
  if (!row) return
  numberLoading.value = true
  fullNumber.value = ''
  editNumber.value = ''
  numberDialog.value = true
  try {
    const { data } = await api.get('/travelers/' + row.id + '/passport-number')
    fullNumber.value = data?.passport_no ?? ''
    editNumber.value = fullNumber.value
  } catch (e) {
    numberDialog.value = false
  } finally {
    numberLoading.value = false
  }
}

async function saveNumber() {
  const row = numberRow.value
  if (!row) return
  savingNumber.value = true
  try {
    const { data } = await api.patch('/travelers/' + row.id + '/passport-number', {
      passport_no: editNumber.value,
    })
    // 後端回傳遮罩值，就地更新列表
    const masked = data?.data?.passport_no ?? data?.passport_no
    if (masked !== undefined) row.passport_no = masked
    fullNumber.value = editNumber.value
    ui.success('已更新護照號碼（已記錄存取）')
    numberDialog.value = false
  } catch (e) {
    // 攔截器已提示
  } finally {
    savingNumber.value = false
  }
}

// ---- 護照圖：上傳 / 檢視 / 刪除（檢視會寫 access log）----
const fileInput = ref(null) // 隱藏 file input
let uploadRow = null
const uploadingId = ref(null)

function triggerUpload(row) {
  uploadRow = row
  fileInput.value?.click()
}
async function onFileChange(e) {
  const file = e.target.files?.[0]
  e.target.value = '' // 允許重選同一檔
  const row = uploadRow
  if (!file || !row) return
  uploadingId.value = row.id
  try {
    const fd = new FormData()
    fd.append('image', file)
    // Content-Type 交由瀏覽器設定（含 boundary）
    await api.post('/travelers/' + row.id + '/passport-image', fd)
    row.has_passport_image = true
    ui.success('已上傳護照圖')
  } catch (e2) {
    // 攔截器已提示
  } finally {
    uploadingId.value = null
    uploadRow = null
  }
}

// 檢視護照圖：先提示存取將被記錄
const imageConfirm = ref(false)
const imageRow = ref(null)
const imageDialog = ref(false)
const imageUrl = ref('')
const imageLoading = ref(false)

function askViewImage(row) {
  imageRow.value = row
  imageConfirm.value = true
}
async function confirmViewImage() {
  imageConfirm.value = false
  const row = imageRow.value
  if (!row) return
  imageLoading.value = true
  revokeImageUrl()
  imageDialog.value = true
  try {
    const res = await api.get('/travelers/' + row.id + '/passport-image', {
      responseType: 'blob',
    })
    imageUrl.value = URL.createObjectURL(res.data)
  } catch (e) {
    imageDialog.value = false
  } finally {
    imageLoading.value = false
  }
}
function revokeImageUrl() {
  if (imageUrl.value) {
    URL.revokeObjectURL(imageUrl.value)
    imageUrl.value = ''
  }
}
function closeImageDialog() {
  imageDialog.value = false
  revokeImageUrl()
}
onUnmounted(revokeImageUrl)

// 刪除護照圖
const deleteConfirm = ref(false)
const deleteRow = ref(null)
const deletingId = ref(null)
function askDeleteImage(row) {
  deleteRow.value = row
  deleteConfirm.value = true
}
async function confirmDeleteImage() {
  deleteConfirm.value = false
  const row = deleteRow.value
  if (!row) return
  deletingId.value = row.id
  try {
    await api.delete('/travelers/' + row.id + '/passport-image')
    row.has_passport_image = false
    ui.success('已刪除護照圖')
  } catch (e) {
    // 攔截器已提示
  } finally {
    deletingId.value = null
  }
}
</script>

<template>
  <v-container fluid>
    <h2 class="text-h6 mb-1">旅客資料</h2>
    <v-alert type="info" variant="tonal" density="compact" class="mb-3">
      護照號碼與圖檔屬個人資料，「檢視完整／圖檔」等敏感操作每次都會留下存取紀錄。
    </v-alert>

    <!-- 工具列：搜尋 -->
    <v-row class="mb-2" dense align="center">
      <v-col cols="12" sm="6" md="5">
        <v-text-field
          v-model="search"
          label="搜尋（姓名／客戶）"
          density="compact"
          variant="outlined"
          clearable
          hide-details
          prepend-inner-icon="mdi-magnify"
        />
      </v-col>
    </v-row>

    <!-- 載入失敗：可重試 -->
    <v-alert v-if="loadError" type="error" variant="tonal" class="mb-3">
      載入旅客失敗。
      <template #append>
        <v-btn size="small" variant="text" @click="loadTravelers">重試</v-btn>
      </template>
    </v-alert>

    <v-data-table-server
      :headers="headers"
      :items="items"
      :items-length="total"
      :items-per-page="options.itemsPerPage"
      :loading="loading"
      item-value="id"
      density="comfortable"
      @update:options="onOptions"
    >
      <!-- 客戶（唯讀） -->
      <template #[`item.customer`]="{ item }">
        {{ item.customer?.display_name }}
      </template>

      <!-- 中文姓名 -->
      <template #[`item.name_cn`]="{ item }">
        <InlineText :model-value="item.name_cn" @save="(v) => savePatch(item, 'name_cn', v)" />
      </template>

      <!-- 護照英文姓名 -->
      <template #[`item.name_passport`]="{ item }">
        <InlineText :model-value="item.name_passport" @save="(v) => savePatch(item, 'name_passport', v)" />
      </template>

      <!-- 生日 -->
      <template #[`item.birthday`]="{ item }">
        <InlineDate :model-value="item.birthday" @save="(v) => savePatch(item, 'birthday', v)" />
      </template>

      <!-- 護照號碼：遮罩顯示 ＋ 檢視完整 -->
      <template #[`item.passport_no`]="{ item }">
        <div class="d-flex align-center">
          <span class="font-monospace">{{ item.passport_no || '—' }}</span>
          <v-btn
            size="x-small"
            variant="text"
            class="ml-1"
            prepend-icon="mdi-eye"
            @click="askViewNumber(item)"
          >
            檢視完整
          </v-btn>
        </div>
      </template>

      <!-- 護照效期 -->
      <template #[`item.passport_expiry`]="{ item }">
        <InlineDate :model-value="item.passport_expiry" @save="(v) => savePatch(item, 'passport_expiry', v)" />
      </template>

      <!-- 飲食 -->
      <template #[`item.diet_needs`]="{ item }">
        <InlineText :model-value="item.diet_needs" @save="(v) => savePatch(item, 'diet_needs', v)" />
      </template>

      <!-- 房型偏好 -->
      <template #[`item.room_pref`]="{ item }">
        <InlineText :model-value="item.room_pref" @save="(v) => savePatch(item, 'room_pref', v)" />
      </template>

      <!-- 座位偏好 -->
      <template #[`item.seat_pref`]="{ item }">
        <InlineText :model-value="item.seat_pref" @save="(v) => savePatch(item, 'seat_pref', v)" />
      </template>

      <!-- OCR 狀態 -->
      <template #[`item.ocr_status`]="{ item }">
        <InlineSelect
          :model-value="item.ocr_status"
          :items="ocrStatusOptions"
          @save="(v) => savePatch(item, 'ocr_status', v)"
        />
      </template>

      <!-- 資料來源（唯讀） -->
      <template #[`item.data_source`]="{ item }">
        {{ item.data_source_label || item.data_source }}
      </template>

      <!-- 護照圖：依 has_passport_image 顯示上傳／檢視·刪除 -->
      <template #[`item.passport_image`]="{ item }">
        <template v-if="item.has_passport_image">
          <v-btn
            size="x-small"
            variant="text"
            prepend-icon="mdi-eye"
            :loading="imageLoading && imageRow?.id === item.id"
            @click="askViewImage(item)"
          >
            檢視
          </v-btn>
          <v-btn
            size="x-small"
            variant="text"
            prepend-icon="mdi-upload"
            :loading="uploadingId === item.id"
            @click="triggerUpload(item)"
          >
            重新上傳
          </v-btn>
          <v-btn
            size="x-small"
            variant="text"
            color="error"
            prepend-icon="mdi-delete"
            :loading="deletingId === item.id"
            @click="askDeleteImage(item)"
          >
            刪除
          </v-btn>
        </template>
        <template v-else>
          <v-btn
            size="x-small"
            variant="tonal"
            prepend-icon="mdi-upload"
            :loading="uploadingId === item.id"
            @click="triggerUpload(item)"
          >
            上傳護照圖
          </v-btn>
        </template>
      </template>

      <!-- 空狀態 -->
      <template #no-data>
        <div class="pa-6 text-medium-emphasis">
          目前沒有符合條件的旅客。可調整搜尋條件。
        </div>
      </template>
    </v-data-table-server>

    <!-- 隱藏 file input（護照圖上傳） -->
    <input
      ref="fileInput"
      type="file"
      accept="image/*"
      style="display: none"
      @change="onFileChange"
    />

    <!-- 確認：檢視完整號碼將被記錄 -->
    <v-dialog v-model="numberConfirm" max-width="420">
      <v-card>
        <v-card-title class="text-h6">檢視完整護照號碼</v-card-title>
        <v-card-text>
          護照號碼屬個人資料，此次存取將被記錄（誰／何時／哪位旅客）。確定要檢視嗎？
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" @click="numberConfirm = false">取消</v-btn>
          <v-btn color="primary" variant="flat" @click="confirmViewNumber">確認檢視</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- 完整號碼 dialog（含改號） -->
    <v-dialog v-model="numberDialog" max-width="480">
      <v-card>
        <v-card-title class="text-h6">護照號碼</v-card-title>
        <v-card-text>
          <div v-if="numberLoading" class="d-flex justify-center pa-4">
            <v-progress-circular indeterminate />
          </div>
          <template v-else>
            <div class="mb-2">
              旅客：{{ numberRow?.name_cn || numberRow?.name_passport || '—' }}
            </div>
            <div class="mb-3">
              完整號碼：<span class="font-monospace text-h6">{{ fullNumber || '（無）' }}</span>
            </div>
            <v-divider class="mb-3" />
            <v-text-field
              v-model="editNumber"
              label="修改護照號碼"
              density="compact"
              variant="outlined"
              hint="修改並儲存會寫入存取紀錄"
              persistent-hint
            />
          </template>
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" @click="numberDialog = false">關閉</v-btn>
          <v-btn
            color="primary"
            variant="flat"
            :loading="savingNumber"
            :disabled="numberLoading || editNumber === fullNumber"
            @click="saveNumber"
          >
            儲存修改
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- 確認：檢視護照圖將被記錄 -->
    <v-dialog v-model="imageConfirm" max-width="420">
      <v-card>
        <v-card-title class="text-h6">檢視護照圖</v-card-title>
        <v-card-text>
          護照圖檔屬個人資料，此次存取將被記錄。確定要檢視嗎？
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" @click="imageConfirm = false">取消</v-btn>
          <v-btn color="primary" variant="flat" @click="confirmViewImage">確認檢視</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- 護照圖 dialog -->
    <v-dialog v-model="imageDialog" max-width="720" @after-leave="revokeImageUrl">
      <v-card>
        <v-card-title class="text-h6">護照圖</v-card-title>
        <v-card-text>
          <div v-if="imageLoading" class="d-flex justify-center pa-6">
            <v-progress-circular indeterminate />
          </div>
          <v-img v-else-if="imageUrl" :src="imageUrl" max-height="600" contain />
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" @click="closeImageDialog">關閉</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- 確認：刪除護照圖 -->
    <v-dialog v-model="deleteConfirm" max-width="420">
      <v-card>
        <v-card-title class="text-h6">刪除護照圖</v-card-title>
        <v-card-text>
          確定要刪除此旅客的護照圖檔嗎？此操作將被記錄。
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" @click="deleteConfirm = false">取消</v-btn>
          <v-btn color="error" variant="flat" @click="confirmDeleteImage">確認刪除</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-container>
</template>
