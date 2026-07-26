<script setup>
// 歸戶／旅行社／窗口 通用選擇彈窗：搜尋既有 + 相似提示 + 新建。
// 本元件不碰 store：輸入時 emit search(query)，由父元件呼叫對應 store 搜尋，
// 再把結果透過 :items / :suggest 傳回；選既有 emit select(項目)、新建 emit create(name)。
import { computed, ref, watch } from 'vue'
import SimilarNameHint from './SimilarNameHint.vue'

const props = defineProps({
  modelValue: { type: Boolean, default: false }, // 是否開啟
  title: { type: String, default: '選擇' },
  current: { type: Object, default: null }, // 現值物件或 null
  allowCreate: { type: Boolean, default: true },
  labelKey: { type: String, default: 'name' },
  items: { type: Array, default: () => [] }, // 可選清單
  suggest: { type: Object, default: () => ({ exact: [], similar: [] }) },
})

const emit = defineEmits(['update:modelValue', 'search', 'select', 'create'])

const query = ref('')

// v-dialog 的開關同步。
const open = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
})

const labelOf = (item) => item?.[props.labelKey] ?? ''

const exact = computed(() => props.suggest?.exact ?? [])
const similar = computed(() => props.suggest?.similar ?? [])

// 已有完全同名（exact）時不再顯示「建立新的」，避免重複建檔。
const canCreate = computed(
  () => props.allowCreate && query.value.trim().length > 0 && exact.value.length === 0,
)

// 每次開啟時清空搜尋字串。
watch(open, (v) => {
  if (v) query.value = ''
})

function onInput(v) {
  query.value = v ?? ''
  emit('search', query.value)
}

function choose(item) {
  emit('select', item)
  open.value = false
}

function create() {
  const name = query.value.trim()
  if (!name) return
  emit('create', name)
  open.value = false
}
</script>

<template>
  <v-dialog v-model="open" max-width="480">
    <v-card>
      <v-card-title>{{ title }}</v-card-title>
      <v-card-text>
        <div v-if="current" class="text-caption mb-2">
          目前：{{ labelOf(current) || '（無）' }}
        </div>

        <v-text-field
          :model-value="query"
          label="搜尋或輸入新名稱"
          density="compact"
          variant="outlined"
          hide-details
          autofocus
          clearable
          @update:model-value="onInput"
        />

        <SimilarNameHint
          :query="query"
          :similar="similar"
          :label-key="labelKey"
        />

        <v-list v-if="items.length" density="compact" class="mt-2">
          <v-list-item
            v-for="item in items"
            :key="item.id"
            :title="labelOf(item)"
            @click="choose(item)"
          />
        </v-list>
        <div v-else class="text-caption text-medium-emphasis mt-2">
          無相符項目
        </div>
      </v-card-text>

      <v-card-actions>
        <v-btn
          v-if="canCreate"
          color="primary"
          variant="tonal"
          @click="create"
        >
          建立「{{ query.trim() }}」
        </v-btn>
        <v-spacer />
        <v-btn variant="text" @click="open = false">取消</v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>
