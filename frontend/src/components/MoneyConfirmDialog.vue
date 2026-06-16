<script setup>
// 改動「已有金額」的價格欄、儲存前的再確認對話框（D1 決策）。
defineProps({
  modelValue: { type: Boolean, default: false },
  title: { type: String, default: '確認修改金額' },
  text: { type: String, default: '此欄位原本已有金額，確定要修改並儲存嗎？' },
})
const emit = defineEmits(['update:modelValue', 'confirm'])
</script>

<template>
  <v-dialog
    :model-value="modelValue"
    max-width="420"
    @update:model-value="(v) => emit('update:modelValue', v)"
  >
    <v-card>
      <v-card-title class="text-h6">{{ title }}</v-card-title>
      <v-card-text>{{ text }}</v-card-text>
      <v-card-actions>
        <v-spacer />
        <v-btn variant="text" @click="emit('update:modelValue', false)">取消</v-btn>
        <v-btn color="primary" variant="flat" @click="emit('confirm')">確定修改</v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>
