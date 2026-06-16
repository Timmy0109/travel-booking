import { useUiStore } from '../stores/ui'

// 低風險欄位即時內聯儲存：樂觀更新 + 失敗回滾 + snackbar。
// 用於狀態/旗標/備註/房型等非金流欄位。
export function useInlinePatch() {
  const ui = useUiStore()

  // row: 反應式物件；key: 欄位名；value: 新值；
  // request: () => axios Promise；onSuccess?: (resData)=>void
  async function save({ row, key, value, request, onSuccess, successText = '已儲存' }) {
    const prev = row[key]
    if (prev === value) return
    row[key] = value // 樂觀更新
    try {
      const res = await request()
      ui.success(successText)
      onSuccess?.(res?.data)
    } catch (e) {
      row[key] = prev // 失敗回滾（錯誤訊息由 api 攔截器顯示）
      throw e
    }
  }

  return { save }
}
