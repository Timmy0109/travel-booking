import { defineStore } from 'pinia'
import { ref } from 'vue'

// 全域提示（snackbar）。所有 API 成功/失敗訊息集中於此顯示。
export const useUiStore = defineStore('ui', () => {
  const snackbar = ref({ show: false, text: '', color: 'success' })

  function notify(text, color = 'success') {
    snackbar.value = { show: true, text, color }
  }
  const success = (t) => notify(t, 'success')
  const error = (t) => notify(t, 'error')

  return { snackbar, notify, success, error }
})
