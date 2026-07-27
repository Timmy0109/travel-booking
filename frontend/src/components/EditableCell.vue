<script setup>
// 格內編輯核心：顯示模式點擊即進入就地編輯，Enter/blur 存、Esc 還原。
// 保持單純好測：不碰 store、不做 API，只 emit save（新值）。
import { computed, nextTick, ref } from 'vue'
import { dateToYmd, ymdToDate } from '../utils/date'

const props = defineProps({
  modelValue: { type: [String, Number, null], default: null },
  type: { type: String, default: 'text' }, // 'text' | 'number' | 'date'
  align: { type: String, default: '' }, // 未給則視 type 決定
  disabled: { type: Boolean, default: false },
})

const emit = defineEmits(['save'])

const editing = ref(false)
const draft = ref('')
const dateDraft = ref(null) // date 型用 Date 物件；送出時轉回 YYYY-MM-DD
const field = ref(null)

// 對齊：number 預設右對齊，其餘左對齊；align 有給則以 align 為準。
const alignClass = computed(() => {
  const a = props.align || (props.type === 'number' ? 'right' : 'left')
  return `text-${a}`
})

// 顯示值：空值顯示破折號；number 加千分位。
const display = computed(() => {
  const v = props.modelValue
  if (v === null || v === undefined || v === '') return '—'
  if (props.type === 'number') {
    const n = Number(v)
    return Number.isNaN(n) ? String(v) : n.toLocaleString('en-US')
  }
  return String(v)
})

const fieldType = computed(() => {
  if (props.type === 'number') return 'number'
  if (props.type === 'date') return 'date'
  return 'text'
})

async function startEdit() {
  if (props.disabled) return
  if (props.type === 'date') {
    dateDraft.value = ymdToDate(props.modelValue)
  } else {
    draft.value = props.modelValue === null || props.modelValue === undefined
      ? ''
      : String(props.modelValue)
  }
  editing.value = true
  await nextTick()
  // v-text-field 的實際 input 需自 ref 內取；autofocus 為輔。
  const el = field.value?.$el?.querySelector?.('input') ?? field.value
  el?.focus?.()
}

// date 型：選定日期即存（VDateInput v-model 為 Date；轉回 YYYY-MM-DD 字串送出）。
function onDatePick(val) {
  if (!editing.value) return
  editing.value = false
  const next = dateToYmd(val)
  const before = props.modelValue || null
  if (next !== before) emit('save', next)
}

// 將草稿正規化為要送出的值：number 轉 Number，空字串視為 null。
function normalized() {
  const raw = draft.value
  if (props.type === 'number') {
    if (raw === '' || raw === null || raw === undefined) return null
    return Number(raw)
  }
  return raw === '' ? null : raw
}

function commit() {
  if (!editing.value) return
  editing.value = false
  const next = normalized()
  // 值沒變則不 emit（以正規化後的值與原值比較）。
  const before = props.type === 'number'
    ? (props.modelValue === null || props.modelValue === undefined || props.modelValue === ''
        ? null
        : Number(props.modelValue))
    : (props.modelValue === null || props.modelValue === undefined || props.modelValue === ''
        ? null
        : props.modelValue)
  if (next !== before) emit('save', next)
}

function cancel() {
  editing.value = false
}
</script>

<template>
  <div
    class="editable-cell"
    :class="[alignClass, { 'is-disabled': disabled }]"
  >
    <!-- 日期：Vuetify 日曆輸入（顯示 yyyy-mm-dd，值仍存 YYYY-MM-DD 字串）-->
    <v-date-input
      v-if="editing && type === 'date'"
      ref="field"
      :model-value="dateDraft"
      input-format="yyyy-mm-dd"
      density="compact"
      variant="outlined"
      hide-details
      prepend-icon=""
      prepend-inner-icon="$calendar"
      @update:model-value="onDatePick"
      @keydown.esc.prevent="cancel"
    />
    <v-text-field
      v-else-if="editing"
      ref="field"
      v-model="draft"
      :type="fieldType"
      density="compact"
      variant="outlined"
      hide-details
      autofocus
      @keydown.enter.prevent="commit"
      @keydown.esc.prevent="cancel"
      @blur="commit"
    />
    <span
      v-else
      class="editable-cell__value"
      @click="startEdit"
    >{{ display }}</span>
  </div>
</template>

<style scoped>
.editable-cell__value {
  display: inline-block;
  width: 100%;
  cursor: pointer;
  min-height: 1.2em;
}
.editable-cell.is-disabled .editable-cell__value {
  cursor: default;
}
</style>
