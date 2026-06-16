<script setup>
import { toInt } from '../../lib/format'

// 金額/數量整數輸入（v-model 雙向），用於整列編輯的 draft 欄位。金額一律整數。
defineProps({ modelValue: { type: [Number, String, null], default: null } })
const emit = defineEmits(['update:modelValue'])
function onInput(v) {
  emit('update:modelValue', toInt(v))
}
</script>

<template>
  <v-text-field
    :model-value="modelValue"
    type="number"
    density="compact"
    variant="outlined"
    hide-details
    @update:model-value="onInput"
  />
</template>
