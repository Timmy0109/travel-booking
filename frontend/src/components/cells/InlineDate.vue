<script setup>
import { ref, watch } from 'vue'

// 即時內聯日期（原生 date input，後端一律 Y-m-d）：變更且有差異才 save。
const props = defineProps({ modelValue: { type: [String, null], default: null } })
const emit = defineEmits(['save'])
const local = ref(props.modelValue)
watch(
  () => props.modelValue,
  (v) => { local.value = v },
)
function onChange() {
  if (local.value !== props.modelValue) emit('save', local.value || null)
}
</script>

<template>
  <input type="date" v-model="local" class="inline-date" @change="onChange" />
</template>

<style scoped>
.inline-date {
  border: none;
  background: transparent;
  font: inherit;
  color: inherit;
  cursor: pointer;
}
</style>
