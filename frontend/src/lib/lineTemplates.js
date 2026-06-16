// LINE 訊息模板（E4）：依訂單資料套版產生報名／收款通知文字。
// 金額顯示一律用 formatTWD（千分位）；金額本身來自後端 OrderResource.amounts，前端不計算。
import { formatTWD } from './format'

// 匯款資訊（代收為「六千金旅行社」channel）。集中於此方便日後調整。
const REMIT_INFO = '六千金旅行社（代收）'

// 共用：組訂單抬頭（單號／客戶／行程／出發日）
function header(order) {
  const dest = order.tour?.destination ?? ''
  const depart = order.tour?.depart_date ?? ''
  const tourLine = depart ? `${dest}（出發 ${depart}）` : dest
  return [
    `訂單編號：${order.order_no}`,
    `客戶：${order.customer?.display_name ?? ''}`,
    `行程：${tourLine}`,
  ]
}

// 報名通知：確認報名＋應收總額
export function orderSignupMessage(order) {
  const a = order.amounts ?? {}
  const lines = [
    '【報名確認通知】',
    ...header(order),
    `應收總額：NT$ ${formatTWD(a.receivable)}`,
    '',
    '感謝您的報名，後續將為您安排相關事宜，謝謝！',
  ]
  return lines.join('\n')
}

// 收款通知：應收／未收尾款＋匯款資訊
export function orderPaymentMessage(order) {
  const a = order.amounts ?? {}
  const lines = [
    '【收款通知】',
    ...header(order),
    `應收總額：NT$ ${formatTWD(a.receivable)}`,
    `未收尾款：NT$ ${formatTWD(a.outstanding_receivable)}`,
    '',
    `匯款資訊：${REMIT_INFO}`,
    '請於匯款後告知後五碼，謝謝您！',
  ]
  return lines.join('\n')
}
