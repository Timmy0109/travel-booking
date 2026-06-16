<script setup>
// 即時內聯下拉：選擇即觸發 save。items 為 [{value,label}]。
const props = defineProps({
  modelValue: { type: [String, Number, null], default: null },
  items: { type: Array, default: () => [] },
})
const emit = defineEmits(['save'])
function onChange(v) {
  if (v !== props.modelValue) emit('save', v)
}
</script>

<template>
  <v-select
    :model-value="modelValue"
    :items="items"
    item-title="label"
    item-value="value"
    density="compact"
    variant="plain"
    hide-details
    @update:model-value="onChange"
  />
</template>
