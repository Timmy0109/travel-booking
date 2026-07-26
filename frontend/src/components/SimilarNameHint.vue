<script setup>
// 打字防重複提示：similar 非空時顯示警示；空時整個 render 空。
// labelKey 指定要顯示的欄位（旅行社用 'name'、窗口用 'line_name'）。
import { computed } from 'vue'

const props = defineProps({
  query: { type: String, default: '' },
  similar: { type: Array, default: () => [] },
  labelKey: { type: String, default: 'name' },
})

const names = computed(() =>
  props.similar.map((item) => item?.[props.labelKey]).filter(Boolean),
)
const show = computed(() => names.value.length > 0)
</script>

<template>
  <v-alert
    v-if="show"
    type="warning"
    variant="tonal"
    density="compact"
    class="mt-1"
  >
    可能重複：{{ names.join('、') }}
  </v-alert>
</template>
