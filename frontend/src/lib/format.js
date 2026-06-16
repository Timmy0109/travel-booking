// 金額顯示與輸入工具。金額一律新台幣整數（無小數）。

// 千分位顯示；null/undefined/空字串回空字串
export function formatTWD(n) {
  if (n === null || n === undefined || n === '') return ''
  return Number(n).toLocaleString('en-US')
}

// 將任意輸入轉為整數（去除非數字字元）；無效回 null
export function toInt(v) {
  if (v === null || v === undefined || v === '') return null
  const n = parseInt(String(v).replace(/[^\d-]/g, ''), 10)
  return Number.isNaN(n) ? null : n
}
