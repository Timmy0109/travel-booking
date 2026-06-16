<script setup>
import { ref, watch } from 'vue'

// 即時內聯文字：失焦或 Enter 且有變動才觸發 save。
const props = defineProps({ modelValue: { type: [String, null], default: '' } })
const emit = defineEmits(['save'])
const local = ref(props.modelValue ?? '')
watch(
  () => props.modelValue,
  (v) => { local.value = v ?? '' },
)
function commit() {
  if ((local.value ?? '') !== (props.modelValue ?? '')) emit('save', local.value)
}
</script>

<template>
  <v-text-field
    v-model="local"
    density="compact"
    variant="plain"
    hide-details
    @blur="commit"
    @keyup.enter="commit"
  />
</template>
