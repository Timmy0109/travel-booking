// 日期轉換：VDateInput 的 v-model 是 Date 物件，後端一律用 YYYY-MM-DD 字串。
// 用本地時區組字串，避免 new Date('YYYY-MM-DD') 以 UTC 解析造成差一天。

export function ymdToDate(s) {
  if (!s) return null
  const [y, m, d] = String(s).split('-').map(Number)
  if (!y || !m || !d) return null
  return new Date(y, m - 1, d)
}

export function dateToYmd(date) {
  if (!date) return null
  const dt = date instanceof Date ? date : new Date(date)
  if (Number.isNaN(dt.getTime())) return null
  const y = dt.getFullYear()
  const m = String(dt.getMonth() + 1).padStart(2, '0')
  const d = String(dt.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}
