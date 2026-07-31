<script setup>
// 共用歸戶元件：內嵌 v-autocomplete（打字即搜尋既有）＋相似提示＋可選「新增」。
// 純受控元件：不自行呼叫 store／API，所有資料進出都走 props/emits，父層接後端
// （避免與基礎資料頁共用的全域 store state cross-talk）。
// 客人／旅行社／窗口三處共用；OrderEditDialog 與 NewOrderDialog 皆依此介面對接。
import { computed, ref, onBeforeUnmount } from 'vue'
import SimilarNameHint from './SimilarNameHint.vue'

const props = defineProps({
  // 選定的 id（單選）；未選為 null
  modelValue: { type: [Number, String], default: null },
  label: { type: String, default: '' },
  // 候選清單（父層依 search 回填的既有實體陣列）
  items: { type: Array, default: () => [] },
  // 後端搜尋建議：{ exact: [], similar: [] }
  suggest: { type: Object, default: () => ({ exact: [], similar: [] }) },
  // 顯示欄位（旅行社用 'name'、窗口用 'line_name'）
  labelKey: { type: String, default: 'name' },
  // 是否提供「＋ 新增」入口（無 exact 且有輸入時）
  allowCreate: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  hint: { type: String, default: '' },
})

const emit = defineEmits([
  'update:modelValue', // (id)
  'update:selected', // (整個物件或 null)
  'search', // (query 字串) 父層據此呼叫後端 search 並回填 items/suggest
  'create', // (name 字串) 父層據此 POST 建檔後回填並選定
])

const query = ref('')

// 打字 → debounce 300ms → emit('search')
let timer = null
function onSearch(val) {
  query.value = val ?? ''
  if (timer) clearTimeout(timer)
  timer = setTimeout(() => emit('search', query.value), 300)
}
onBeforeUnmount(() => {
  if (timer) clearTimeout(timer)
})

// 選定 → 回拋 id 與整個物件（清空時皆為 null）
function onSelect(id) {
  const next = id ?? null
  emit('update:modelValue', next)
  const obj = next == null ? null : (props.items.find((it) => it.id === next) ?? null)
  emit('update:selected', obj)
}

// 新增：把目前輸入字串交給父層建檔
function onCreate() {
  const name = query.value.trim()
  if (name) emit('create', name)
}

const hasExact = computed(() => (props.suggest?.exact?.length ?? 0) > 0)
// 允許新增且有輸入且後端無 exact 命中 → 顯示「＋ 新增」
const showCreate = computed(
  () => props.allowCreate && query.value.trim().length > 0 && !hasExact.value,
)
</script>

<template>
  <div>
    <v-autocomplete
      :model-value="modelValue"
      :items="items"
      :item-title="labelKey"
      item-value="id"
      :label="label"
      :disabled="disabled"
      :hint="hint"
      :persistent-hint="!!hint"
      no-filter
      clearable
      @update:model-value="onSelect"
      @update:search="onSearch"
    >
      <!-- 有候選時，於清單底部提供新增入口 -->
      <template v-if="showCreate && items.length" #append-item>
        <v-divider />
        <v-list-item
          prepend-icon="mdi-plus"
          :title="`新增「${query}」`"
          @click="onCreate"
        />
      </template>

      <!-- 無候選時的底部：可新增則顯示新增，否則顯示查無資料 -->
      <template #no-data>
        <v-list-item
          v-if="showCreate"
          prepend-icon="mdi-plus"
          :title="`新增「${query}」`"
          @click="onCreate"
        />
        <v-list-item v-else class="text-medium-emphasis" title="查無資料" />
      </template>
    </v-autocomplete>

    <!-- 相似提示（防重複）：後端 suggest.similar 非空時顯示 -->
    <SimilarNameHint
      :query="query"
      :similar="suggest?.similar ?? []"
      :label-key="labelKey"
    />
  </div>
</template>
