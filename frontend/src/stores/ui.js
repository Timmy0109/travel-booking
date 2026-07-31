import { defineStore } from 'pinia'
import { ref } from 'vue'

// 全域提示（snackbar）。所有 API 成功/失敗訊息集中於此顯示。
// 語意對應 design_handoff §5：新增/儲存（深色）、取消訂單（warning）、
// 復原（success）、409/驗證失敗（error，顯示後端 message）。
const DEFAULT_TIMEOUT = 2200

export const useUiStore = defineStore('ui', () => {
  const snackbar = ref({
    show: false,
    text: '',
    color: 'success',
    icon: null,
    timeout: DEFAULT_TIMEOUT,
  })

  // notify(text, { color, icon, timeout })
  // 相容舊呼叫：第二參數若為字串，視為顏色（早期 notify(text, 'error') 形狀）。
  function notify(text, opts = {}) {
    if (typeof opts === 'string') opts = { color: opts }
    const {
      color = 'info',
      icon = null,
      timeout = DEFAULT_TIMEOUT,
    } = opts
    snackbar.value = { show: true, text, color, icon, timeout }
  }

  // 語意化捷徑；皆接受單一字串（保持既有 ui.success(t)/ui.error(t) 相容），
  // 亦可再帶 opts 覆蓋 icon/timeout。
  const success = (t, opts = {}) =>
    notify(t, { color: 'success', icon: 'mdi-check-circle', ...opts })
  const error = (t, opts = {}) =>
    notify(t, { color: 'error', icon: 'mdi-alert-circle', ...opts })
  const warn = (t, opts = {}) =>
    notify(t, { color: 'warning', icon: 'mdi-alert', ...opts })
  const info = (t, opts = {}) =>
    notify(t, { color: 'info', icon: 'mdi-information', ...opts })

  return { snackbar, notify, success, error, warn, info }
})
