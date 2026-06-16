<script setup>
// 即時內聯勾選：變更即觸發 save。
defineProps({ modelValue: { type: Boolean, default: false } })
const emit = defineEmits(['save'])
</script>

<template>
  <v-checkbox
    :model-value="modelValue"
    density="compact"
    hide-details
    @update:model-value="(v) => emit('save', !!v)"
  />
</template>
