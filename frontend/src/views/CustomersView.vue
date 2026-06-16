<script setup>
// 客戶歸戶：伺服器分頁列表、低風險欄位即時內聯（display_name/real_name/phone/source/anchor_type/tags）、
// 別名唯讀顯示（別名只增不改不刪）、新增客戶 dialog 含即時相似客戶提示（防重複建檔）。
// 注意：別名/備註/別名含 emoji，一律用插值顯示，禁 v-html。
import { ref, reactive, computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import api from '../lib/api'
import { useUiStore } from '../stores/ui'
import { useEnumsStore } from '../stores/enums'
import { useInlinePatch } from '../composables/useInlinePatch'
import InlineSelect from '../components/cells/InlineSelect.vue'
import InlineText from '../components/cells/InlineText.vue'

const route = useRoute()
const ui = useUiStore()
const enums = useEnumsStore()
const { save: inlineSave } = useInlinePatch()

// ---- 列表狀態（三態：loading/empty/error）----
const items = ref([])
const total = ref(0)
const loading = ref(false)
const loadError = ref(false)

// 搜尋（E1：初始值取自網址 ?search）
const search = ref(route.query.search ?? '')

// 伺服器分頁選項
const options = ref({ page: 1, itemsPerPage: 20 })

const anchorTypeOptions = computed(() => enums.options('anchor_type'))

const headers = [
  { title: '主要稱呼', key: 'display_name', sortable: false, width: 160 },
  { title: '真實姓名', key: 'real_name', sortable: false, width: 140 },
  { title: '電話', key: 'phone', sortable: false, width: 140 },
  { title: 'LINE UID', key: 'line_user_id', sortable: false, width: 160 },
  { title: '來源', key: 'source', sortable: false, width: 120 },
  { title: '歸戶依據', key: 'anchor_type', sortable: false, width: 130 },
  { title: '標籤', key: 'tags', sortable: false, width: 220 },
  { title: '別名（唯讀）', key: 'aliases', sortable: false, width: 240 },
]

// ---- 載入列表 ----
async function loadCustomers() {
  loading.value = true
  loadError.value = false
  try {
    const { data } = await api.get('/customers', {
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
  loadCustomers()
}

let searchTimer = null
watch(search, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    options.value.page = 1
    loadCustomers()
  }, 350)
})

// 以更新後的客戶資料就地替換列表中的該列
function replaceCustomer(updated) {
  if (!updated) return
  const idx = items.value.findIndex((c) => c.id === updated.id)
  if (idx !== -1) items.value[idx] = updated
}

// ---- 低風險內聯欄位（PUT /customers/{id}）----
function savePut(row, key, value) {
  inlineSave({
    row,
    key,
    value,
    request: () => api.put('/customers/' + row.id, { [key]: value }),
    onSuccess: (data) => replaceCustomer(data?.data ?? data),
  })
}

// 標籤以 v-combobox 編輯：套用後 PUT tags 陣列
function saveTags(row, value) {
  inlineSave({
    row,
    key: 'tags',
    value,
    request: () => api.put('/customers/' + row.id, { tags: value }),
    onSuccess: (data) => replaceCustomer(data?.data ?? data),
  })
}

// ---- 新增客戶 dialog ----
const createDialog = ref(false)
const creating = ref(false)
const form = reactive({
  display_name: '',
  real_name: '',
  phone: '',
  anchor_type: 'phone',
  source: '',
  line_user_id: '',
})

const canSubmit = computed(() => !!form.display_name.trim())

function openCreate() {
  Object.assign(form, {
    display_name: '',
    real_name: '',
    phone: '',
    anchor_type: 'phone',
    source: '',
    line_user_id: '',
  })
  similar.value = []
  createDialog.value = true
}

// 即時相似客戶提示：使用者輸入 display_name/phone 時 debounce 搜尋，防重複建檔
const similar = ref([])
const similarLoading = ref(false)
let similarTimer = null
function probeSimilar() {
  clearTimeout(similarTimer)
  const q = (form.display_name || '').trim() || (form.phone || '').trim()
  if (!q) {
    similar.value = []
    return
  }
  similarTimer = setTimeout(async () => {
    similarLoading.value = true
    try {
      const { data } = await api.get('/customers', { params: { search: q } })
      similar.value = data.data ?? []
    } catch (e) {
      similar.value = []
    } finally {
      similarLoading.value = false
    }
  }, 300)
}
watch(() => form.display_name, probeSimilar)
watch(() => form.phone, probeSimilar)

async function submitCreate() {
  if (!canSubmit.value) {
    ui.error('請填寫主要稱呼')
    return
  }
  creating.value = true
  try {
    await api.post('/customers', {
      display_name: form.display_name.trim(),
      real_name: form.real_name || undefined,
      phone: form.phone || undefined,
      anchor_type: form.anchor_type || undefined,
      source: form.source || undefined,
      line_user_id: form.line_user_id || undefined,
    })
    ui.success('已建立客戶')
    createDialog.value = false
    options.value.page = 1
    loadCustomers()
  } catch (e) {
    // 攔截器已提示（422 驗證、409 line_user_id 重複等）
  } finally {
    creating.value = false
  }
}
</script>

<template>
  <v-container fluid>
    <h2 class="text-h6 mb-4">客戶歸戶</h2>

    <!-- 工具列：搜尋／新增 -->
    <v-row class="mb-2" dense align="center">
      <v-col cols="12" sm="6" md="5">
        <v-text-field
          v-model="search"
          label="搜尋（稱呼／真名／電話／別名）"
          density="compact"
          variant="outlined"
          clearable
          hide-details
          prepend-inner-icon="mdi-magnify"
        />
      </v-col>
      <v-col cols="12" sm="6" md="7" class="text-right">
        <v-btn color="primary" prepend-icon="mdi-plus" @click="openCreate">新增客戶</v-btn>
      </v-col>
    </v-row>

    <!-- 載入失敗：可重試 -->
    <v-alert v-if="loadError" type="error" variant="tonal" class="mb-3">
      載入客戶失敗。
      <template #append>
        <v-btn size="small" variant="text" @click="loadCustomers">重試</v-btn>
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
      <!-- 主要稱呼 -->
      <template #[`item.display_name`]="{ item }">
        <InlineText :model-value="item.display_name" @save="(v) => savePut(item, 'display_name', v)" />
      </template>

      <!-- 真實姓名 -->
      <template #[`item.real_name`]="{ item }">
        <InlineText :model-value="item.real_name" @save="(v) => savePut(item, 'real_name', v)" />
      </template>

      <!-- 電話 -->
      <template #[`item.phone`]="{ item }">
        <InlineText :model-value="item.phone" @save="(v) => savePut(item, 'phone', v)" />
      </template>

      <!-- LINE UID（唯讀顯示，目前無 OA） -->
      <template #[`item.line_user_id`]="{ item }">
        <span class="text-medium-emphasis">{{ item.line_user_id || '—' }}</span>
      </template>

      <!-- 來源 -->
      <template #[`item.source`]="{ item }">
        <InlineText :model-value="item.source" @save="(v) => savePut(item, 'source', v)" />
      </template>

      <!-- 歸戶依據 -->
      <template #[`item.anchor_type`]="{ item }">
        <InlineSelect
          :model-value="item.anchor_type"
          :items="anchorTypeOptions"
          @save="(v) => savePut(item, 'anchor_type', v)"
        />
      </template>

      <!-- 標籤：v-chip 顯示，v-combobox 編輯後 PUT -->
      <template #[`item.tags`]="{ item }">
        <v-combobox
          :model-value="item.tags ?? []"
          multiple
          chips
          closable-chips
          density="compact"
          variant="plain"
          hide-details
          placeholder="新增標籤"
          @update:model-value="(v) => saveTags(item, v)"
        >
          <template #chip="{ props, item: chipItem }">
            <v-chip v-bind="props" size="small">{{ chipItem.raw }}</v-chip>
          </template>
        </v-combobox>
      </template>

      <!-- 別名（唯讀，只增不改不刪）：用插值避免 emoji/HTML 注入 -->
      <template #[`item.aliases`]="{ item }">
        <template v-if="item.aliases && item.aliases.length">
          <v-chip
            v-for="a in item.aliases"
            :key="a.id"
            size="small"
            class="mr-1 mb-1"
            variant="tonal"
            :title="a.alias_type_label || a.alias_type"
          >
            {{ a.alias_name }}
          </v-chip>
        </template>
        <span v-else class="text-medium-emphasis">—</span>
      </template>

      <!-- 空狀態 -->
      <template #no-data>
        <div class="pa-6 text-medium-emphasis">
          目前沒有符合條件的客戶。可調整搜尋條件或點「新增客戶」建立第一筆。
        </div>
      </template>
    </v-data-table-server>

    <!-- 新增客戶 dialog -->
    <v-dialog v-model="createDialog" max-width="640" persistent>
      <v-card>
        <v-card-title class="text-h6">新增客戶</v-card-title>
        <v-card-text>
          <v-row dense>
            <v-col cols="12" md="6">
              <v-text-field
                v-model="form.display_name"
                label="主要稱呼 *"
                density="compact"
                variant="outlined"
                :rules="[(v) => !!(v && v.trim()) || '必填']"
              />
            </v-col>
            <v-col cols="12" md="6">
              <v-text-field v-model="form.real_name" label="真實姓名" density="compact" variant="outlined" />
            </v-col>
            <v-col cols="12" md="6">
              <v-text-field v-model="form.phone" label="電話" density="compact" variant="outlined" />
            </v-col>
            <v-col cols="12" md="6">
              <v-select
                v-model="form.anchor_type"
                :items="anchorTypeOptions"
                item-title="label"
                item-value="value"
                label="歸戶依據"
                density="compact"
                variant="outlined"
              />
            </v-col>
            <v-col cols="12" md="6">
              <v-text-field v-model="form.source" label="來源" density="compact" variant="outlined" />
            </v-col>
            <v-col cols="12" md="6">
              <v-text-field
                v-model="form.line_user_id"
                label="LINE UID（選填）"
                density="compact"
                variant="outlined"
              />
            </v-col>
          </v-row>

          <!-- 即時相似客戶提示：防重複建檔 -->
          <v-alert
            v-if="similar.length"
            type="warning"
            variant="tonal"
            density="compact"
            class="mt-1"
          >
            <div class="text-subtitle-2 mb-1">
              可能重複（已有相似客戶 {{ similarLoading ? '…' : '' }}）：
            </div>
            <div class="d-flex flex-wrap ga-1">
              <v-chip v-for="c in similar" :key="c.id" size="small">
                {{ c.display_name }}<template v-if="c.phone"> · {{ c.phone }}</template>
              </v-chip>
            </div>
            <div class="text-caption mt-1">若為同一人，請改用既有客戶，避免重複建檔。</div>
          </v-alert>
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" @click="createDialog = false">取消</v-btn>
          <v-btn
            color="primary"
            variant="flat"
            :loading="creating"
            :disabled="!canSubmit"
            @click="submitCreate"
          >
            建立
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-container>
</template>
