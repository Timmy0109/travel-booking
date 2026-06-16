<script setup>
// 基礎資料維護：承辦旅行社 / 合作夥伴 / 業務名冊。
// 各表皆為 client 分頁列表 + 即時內聯編輯（InlineText → PATCH）+ 新增 dialog。
// 註：此處「業務」是承辦名冊，與可登入帳號（users）分開。
import { ref, reactive, onMounted } from 'vue'
import api from '../lib/api'
import { useUiStore } from '../stores/ui'
import { useInlinePatch } from '../composables/useInlinePatch'
import InlineText from '../components/cells/InlineText.vue'

const ui = useUiStore()
const { save: inlineSave } = useInlinePatch()

const tab = ref('suppliers')

// 三類資料的設定：端點、欄位、表頭、新增表單藍圖
const resources = {
  suppliers: {
    endpoint: '/suppliers',
    label: '承辦旅行社',
    fields: ['name', 'contact_name', 'contact_phone'],
    headers: [
      { title: '名稱', key: 'name', sortable: true },
      { title: '聯絡人', key: 'contact_name', sortable: false },
      { title: '聯絡電話', key: 'contact_phone', sortable: false },
    ],
    blank: () => ({ name: '', contact_name: '', contact_phone: '' }),
  },
  partners: {
    endpoint: '/partners',
    label: '合作夥伴',
    fields: ['name', 'bank_account', 'note'],
    headers: [
      { title: '名稱', key: 'name', sortable: true },
      { title: '銀行帳戶', key: 'bank_account', sortable: false },
      { title: '備註', key: 'note', sortable: false },
    ],
    blank: () => ({ name: '', bank_account: '', note: '' }),
  },
  staff: {
    endpoint: '/staff',
    label: '業務',
    fields: ['name', 'phone'],
    headers: [
      { title: '姓名', key: 'name', sortable: true },
      { title: '電話', key: 'phone', sortable: false },
    ],
    blank: () => ({ name: '', phone: '' }),
  },
}

// 各表狀態（items/loading/error）
const state = reactive({
  suppliers: { items: [], loading: false, error: false },
  partners: { items: [], loading: false, error: false },
  staff: { items: [], loading: false, error: false },
})

async function load(key) {
  const cfg = resources[key]
  const st = state[key]
  st.loading = true
  st.error = false
  try {
    const { data } = await api.get(cfg.endpoint)
    st.items = data.data ?? []
  } catch (e) {
    st.error = true
  } finally {
    st.loading = false
  }
}

function replaceRow(key, updated) {
  if (!updated) return
  const items = state[key].items
  const idx = items.findIndex((r) => r.id === updated.id)
  if (idx !== -1) items[idx] = updated
}

// 內聯儲存某欄位
function saveField(key, row, field, value) {
  const cfg = resources[key]
  inlineSave({
    row,
    key: field,
    value,
    request: () => api.patch(cfg.endpoint + '/' + row.id, { [field]: value }),
    onSuccess: (data) => replaceRow(key, data?.data ?? data),
  })
}

// ---- 新增 dialog ----
const dialog = ref(false)
const dialogKey = ref('suppliers')
const saving = ref(false)
const form = reactive({})

function openCreate(key) {
  dialogKey.value = key
  const blank = resources[key].blank()
  // 清空後填入空白藍圖
  Object.keys(form).forEach((k) => delete form[k])
  Object.assign(form, blank)
  dialog.value = true
}

async function submit() {
  const key = dialogKey.value
  const cfg = resources[key]
  if (!form.name) {
    ui.error('請填寫名稱')
    return
  }
  saving.value = true
  // 只送非空欄位（name 一定送）
  const payload = {}
  for (const f of cfg.fields) {
    const v = form[f]
    if (f === 'name' || (v !== '' && v !== null && v !== undefined)) payload[f] = v
  }
  try {
    const { data } = await api.post(cfg.endpoint, payload)
    state[key].items.unshift(data.data ?? data)
    ui.success('已新增' + cfg.label)
    dialog.value = false
  } catch (e) {
    // 攔截器已提示
  } finally {
    saving.value = false
  }
}

onMounted(() => {
  load('suppliers')
  load('partners')
  load('staff')
})
</script>

<template>
  <v-container fluid>
    <h2 class="text-h6 mb-3">基礎資料</h2>

    <v-alert type="info" variant="tonal" density="comfortable" class="mb-4">
      此處的「業務」是承辦名冊，與登入帳號分開；如需新增可登入的帳號，請使用 artisan 指令建立。
    </v-alert>

    <v-tabs v-model="tab" class="mb-2">
      <v-tab v-for="(cfg, key) in resources" :key="key" :value="key">
        {{ cfg.label }}
      </v-tab>
    </v-tabs>

    <v-window v-model="tab">
      <v-window-item v-for="(cfg, key) in resources" :key="key" :value="key">
        <div class="d-flex align-center mb-2">
          <v-spacer />
          <v-btn color="primary" prepend-icon="mdi-plus" @click="openCreate(key)">
            新增{{ cfg.label }}
          </v-btn>
        </div>

        <v-alert v-if="state[key].error" type="error" variant="tonal" class="mb-3">
          載入{{ cfg.label }}失敗。
          <template #append>
            <v-btn size="small" variant="text" @click="load(key)">重試</v-btn>
          </template>
        </v-alert>

        <v-data-table
          :headers="cfg.headers"
          :items="state[key].items"
          :loading="state[key].loading"
          item-value="id"
          density="comfortable"
          :items-per-page="25"
        >
          <template
            v-for="field in cfg.fields"
            #[`item.${field}`]="{ item }"
            :key="field"
          >
            <InlineText
              :model-value="item[field]"
              @save="(v) => saveField(key, item, field, v)"
            />
          </template>

          <template #no-data>
            <div class="pa-6 text-medium-emphasis">
              目前沒有{{ cfg.label }}資料，點右上「新增{{ cfg.label }}」建立第一筆。
            </div>
          </template>
        </v-data-table>
      </v-window-item>
    </v-window>

    <!-- 新增 dialog -->
    <v-dialog v-model="dialog" max-width="480" persistent>
      <v-card>
        <v-card-title class="text-h6">新增{{ resources[dialogKey].label }}</v-card-title>
        <v-card-text>
          <v-text-field
            v-for="(h, idx) in resources[dialogKey].headers"
            :key="h.key"
            v-model="form[h.key]"
            :label="h.key === 'name' ? h.title + ' *' : h.title"
            density="compact"
            variant="outlined"
            :autofocus="idx === 0"
          />
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" @click="dialog = false">取消</v-btn>
          <v-btn color="primary" variant="flat" :loading="saving" @click="submit">建立</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-container>
</template>
