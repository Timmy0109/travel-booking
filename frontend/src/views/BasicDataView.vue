<script setup>
// 區塊 1 基礎資料設定頁：左欄旅行社、右欄該社的訂單業務窗口。
// 兩欄皆為「搜尋 + 相似提示」「兩步新增（按鈕才建）」「行內改名 / 刪除」。
import { ref, computed, onMounted } from 'vue'
import { storeToRefs } from 'pinia'
import { useBasicDataStore } from '../stores/basicData'
import { useUiStore } from '../stores/ui'
import SimilarNameHint from '../components/SimilarNameHint.vue'

const store = useBasicDataStore()
const ui = useUiStore()
const { agencies, contacts, selectedAgencyId, agencySuggest, contactSuggest } = storeToRefs(store)

// =============== 旅行社 ===============
const agencyQuery = ref('')
const agencyNewName = ref('')
const agencyAddSuggest = ref([])
const editingAgencyId = ref(null)
const editingAgencyName = ref('')

const selectedAgency = computed(
  () => agencies.value.find((a) => a.id === selectedAgencyId.value) || null,
)

// 搜尋框同時：客端過濾清單 + 呼叫後端取相似提示
const filteredAgencies = computed(() => {
  const q = (agencyQuery.value || '').trim()
  if (!q) return agencies.value
  return agencies.value.filter(
    (a) => a.name.includes(q) || (a.note && a.note.includes(q)),
  )
})

async function onAgencySearch() {
  const q = (agencyQuery.value || '').trim()
  if (q) await store.searchAgencies(q)
  else agencySuggest.value = { exact: [], similar: [] }
}

// 新增框：打字只顯示相似提示（不建立）
async function onAgencyAddInput() {
  const q = (agencyNewName.value || '').trim()
  if (q) {
    const payload = await store.searchAgencies(q)
    agencyAddSuggest.value = payload.similar ?? []
  } else {
    agencyAddSuggest.value = []
  }
}

// 第二步：按「新增」鈕才真正建立
async function addAgency() {
  const name = (agencyNewName.value || '').trim()
  if (!name) return
  try {
    await store.createAgency({ name })
    ui.success('已新增旅行社')
    agencyNewName.value = ''
    agencyAddSuggest.value = []
  } catch { /* 422 等錯誤由 api 攔截器統一提示 */ }
}

function startEditAgency(a) {
  editingAgencyId.value = a.id
  editingAgencyName.value = a.name
}
async function saveAgency(a) {
  const name = (editingAgencyName.value || '').trim()
  if (name && name !== a.name) {
    try {
      await store.updateAgency(a.id, { name })
      ui.success('已更新')
    } catch { /* 攔截器提示 */ }
  }
  editingAgencyId.value = null
}
async function removeAgency(a) {
  if (!confirm(`確定刪除「${a.name}」及其所有窗口？`)) return
  try {
    await store.deleteAgency(a.id)
    ui.success('已刪除')
  } catch { /* 攔截器提示 */ }
}

// 點選旅行社 => 設定選中 + 載入其窗口
async function chooseAgency(a) {
  store.selectAgency(a.id)
  contactQuery.value = ''
  contactNewName.value = ''
  contactAddSuggest.value = []
  contactSuggest.value = { exact: [], similar: [] }
  try {
    await store.fetchContacts(a.id)
  } catch { /* 攔截器提示 */ }
}

// =============== 訂單業務窗口 ===============
const contactQuery = ref('')
const contactNewName = ref('')
const contactAddSuggest = ref([])
const editingContactId = ref(null)
const editingContactName = ref('')

const filteredContacts = computed(() => {
  const q = (contactQuery.value || '').trim()
  if (!q) return contacts.value
  return contacts.value.filter(
    (c) => c.line_name.includes(q) || (c.note && c.note.includes(q)),
  )
})

async function onContactSearch() {
  if (!selectedAgencyId.value) return
  const q = (contactQuery.value || '').trim()
  if (q) await store.searchContacts(selectedAgencyId.value, q)
  else contactSuggest.value = { exact: [], similar: [] }
}

async function onContactAddInput() {
  if (!selectedAgencyId.value) return
  const q = (contactNewName.value || '').trim()
  if (q) {
    const payload = await store.searchContacts(selectedAgencyId.value, q)
    contactAddSuggest.value = payload.similar ?? []
  } else {
    contactAddSuggest.value = []
  }
}

async function addContact() {
  const line_name = (contactNewName.value || '').trim()
  if (!line_name || !selectedAgencyId.value) return
  try {
    await store.createContact(selectedAgencyId.value, { line_name })
    ui.success('已新增窗口')
    contactNewName.value = ''
    contactAddSuggest.value = []
  } catch { /* 攔截器提示 */ }
}

function startEditContact(c) {
  editingContactId.value = c.id
  editingContactName.value = c.line_name
}
async function saveContact(c) {
  const line_name = (editingContactName.value || '').trim()
  if (line_name && line_name !== c.line_name) {
    try {
      await store.updateContact(c.id, { line_name })
      ui.success('已更新')
    } catch { /* 攔截器提示 */ }
  }
  editingContactId.value = null
}
async function removeContact(c) {
  if (!confirm(`確定刪除窗口「${c.line_name}」？`)) return
  try {
    await store.deleteContact(c.id)
    ui.success('已刪除')
  } catch { /* 攔截器提示 */ }
}

onMounted(() => {
  store.fetchAgencies().catch(() => { /* 攔截器提示 */ })
})
</script>

<template>
  <v-container fluid class="py-6">
    <div class="mx-auto page-wrap">
      <div class="mb-5">
        <h2 class="text-h5 font-weight-bold mb-1">基礎資料</h2>
        <p class="text-body-2 text-medium-emphasis mb-0">
          管理下單的旅行社與其訂單業務窗口（LINE 名）。
        </p>
      </div>

      <v-row>
        <!-- 左欄：旅行社 -->
        <v-col cols="12" md="6">
          <v-card border>
            <v-card-item>
              <template #prepend>
                <v-avatar color="primary" variant="tonal" rounded="lg">
                  <v-icon icon="mdi-domain" />
                </v-avatar>
              </template>
              <v-card-title class="text-subtitle-1 font-weight-bold">旅行社</v-card-title>
            </v-card-item>

            <v-card-text class="pt-2">
              <v-text-field
                v-model="agencyQuery"
                label="搜尋旅行社"
                prepend-inner-icon="mdi-magnify"
                clearable
                hide-details
                @update:model-value="onAgencySearch"
              />
              <SimilarNameHint :query="agencyQuery || ''" :similar="agencySuggest.similar" label-key="name" />

              <div class="d-flex align-center ga-2 mt-4">
                <v-text-field
                  v-model="agencyNewName"
                  label="新增旅行社名稱"
                  hide-details
                  @update:model-value="onAgencyAddInput"
                  @keyup.enter="addAgency"
                />
                <v-btn
                  color="primary"
                  size="large"
                  prepend-icon="mdi-plus"
                  :disabled="!(agencyNewName || '').trim()"
                  @click="addAgency"
                >
                  新增
                </v-btn>
              </div>
              <SimilarNameHint :query="agencyNewName" :similar="agencyAddSuggest" label-key="name" />

              <v-divider class="my-4" />

              <v-list class="pa-0" bg-color="transparent">
                <v-list-item
                  v-for="a in filteredAgencies"
                  :key="a.id"
                  :active="a.id === selectedAgencyId"
                  active-color="primary"
                  rounded="lg"
                  class="mb-1 list-row"
                  @click="chooseAgency(a)"
                >
                  <v-text-field
                    v-if="editingAgencyId === a.id"
                    v-model="editingAgencyName"
                    density="compact"
                    hide-details
                    autofocus
                    @click.stop
                    @keyup.enter="saveAgency(a)"
                    @keyup.esc="editingAgencyId = null"
                  />
                  <template v-else>
                    <v-list-item-title>{{ a.name }}</v-list-item-title>
                    <v-list-item-subtitle v-if="a.note">{{ a.note }}</v-list-item-subtitle>
                  </template>

                  <template #append>
                    <template v-if="editingAgencyId === a.id">
                      <v-btn icon="mdi-check" size="small" variant="text" color="primary" @click.stop="saveAgency(a)" />
                      <v-btn icon="mdi-close" size="small" variant="text" @click.stop="editingAgencyId = null" />
                    </template>
                    <template v-else>
                      <v-btn icon="mdi-pencil" size="small" variant="text" @click.stop="startEditAgency(a)" />
                      <v-btn icon="mdi-delete" size="small" variant="text" color="error" @click.stop="removeAgency(a)" />
                      <v-icon icon="mdi-chevron-right" class="text-medium-emphasis ms-1" />
                    </template>
                  </template>
                </v-list-item>

                <v-list-item v-if="!filteredAgencies.length" class="text-center py-6">
                  <v-icon icon="mdi-domain" size="32" class="text-disabled mb-2" />
                  <v-list-item-title class="text-medium-emphasis">尚無旅行社，請於上方新增。</v-list-item-title>
                </v-list-item>
              </v-list>
            </v-card-text>
          </v-card>
        </v-col>

        <!-- 右欄：訂單業務窗口 -->
        <v-col cols="12" md="6">
          <v-card border>
            <v-card-item>
              <template #prepend>
                <v-avatar color="primary" variant="tonal" rounded="lg">
                  <v-icon icon="mdi-account-tie-outline" />
                </v-avatar>
              </template>
              <v-card-title class="text-subtitle-1 font-weight-bold d-flex align-center flex-wrap">
                訂單業務窗口
                <span v-if="selectedAgency" class="text-body-2 text-medium-emphasis ms-1">
                  — {{ selectedAgency.name }}
                </span>
              </v-card-title>
            </v-card-item>

            <v-card-text class="pt-2">
              <template v-if="selectedAgencyId">
                <v-text-field
                  v-model="contactQuery"
                  label="搜尋窗口（LINE 名）"
                  prepend-inner-icon="mdi-magnify"
                  clearable
                  hide-details
                  @update:model-value="onContactSearch"
                />
                <SimilarNameHint :query="contactQuery || ''" :similar="contactSuggest.similar" label-key="line_name" />

                <div class="d-flex align-center ga-2 mt-4">
                  <v-text-field
                    v-model="contactNewName"
                    label="新增窗口 LINE 名"
                    hide-details
                    @update:model-value="onContactAddInput"
                    @keyup.enter="addContact"
                  />
                  <v-btn
                    color="primary"
                    size="large"
                    prepend-icon="mdi-plus"
                    :disabled="!(contactNewName || '').trim()"
                    @click="addContact"
                  >
                    新增
                  </v-btn>
                </div>
                <SimilarNameHint :query="contactNewName" :similar="contactAddSuggest" label-key="line_name" />

                <v-divider class="my-4" />

                <v-list class="pa-0" bg-color="transparent">
                  <v-list-item
                    v-for="c in filteredContacts"
                    :key="c.id"
                    rounded="lg"
                    class="mb-1 list-row"
                  >
                    <template #prepend>
                      <v-avatar color="primary" variant="tonal" size="36" class="text-subtitle-2">
                        {{ (c.line_name || '?').slice(0, 1) }}
                      </v-avatar>
                    </template>

                    <v-text-field
                      v-if="editingContactId === c.id"
                      v-model="editingContactName"
                      density="compact"
                      hide-details
                      autofocus
                      @keyup.enter="saveContact(c)"
                      @keyup.esc="editingContactId = null"
                    />
                    <template v-else>
                      <v-list-item-title>{{ c.line_name }}</v-list-item-title>
                      <v-list-item-subtitle v-if="c.note">{{ c.note }}</v-list-item-subtitle>
                    </template>

                    <template #append>
                      <template v-if="editingContactId === c.id">
                        <v-btn icon="mdi-check" size="small" variant="text" color="primary" @click="saveContact(c)" />
                        <v-btn icon="mdi-close" size="small" variant="text" @click="editingContactId = null" />
                      </template>
                      <template v-else>
                        <v-btn icon="mdi-pencil" size="small" variant="text" @click="startEditContact(c)" />
                        <v-btn icon="mdi-delete" size="small" variant="text" color="error" @click="removeContact(c)" />
                      </template>
                    </template>
                  </v-list-item>

                  <v-list-item v-if="!filteredContacts.length" class="text-center py-6">
                    <v-icon icon="mdi-account-tie-outline" size="32" class="text-disabled mb-2" />
                    <v-list-item-title class="text-medium-emphasis">此旅行社尚無窗口，請於上方新增。</v-list-item-title>
                  </v-list-item>
                </v-list>
              </template>

              <v-sheet
                v-else
                class="d-flex flex-column align-center justify-center text-center py-10 px-4 rounded-lg"
                color="transparent"
              >
                <v-icon icon="mdi-arrow-left-circle-outline" size="36" class="text-disabled mb-3" />
                <p class="text-body-2 text-medium-emphasis mb-0">
                  請先於左側選擇一家旅行社，<br />以檢視或新增其訂單業務窗口。
                </p>
              </v-sheet>
            </v-card-text>
          </v-card>
        </v-col>
      </v-row>
    </div>
  </v-container>
</template>

<style scoped>
.page-wrap {
  max-width: 1180px;
}

/* 選取中的旅行社：淡靛藍底 + 左側主色條，一眼看出目前操作對象 */
.list-row.v-list-item--active {
  background-color: #eef0fe;
}
.list-row.v-list-item--active::before {
  opacity: 0;
}
</style>
