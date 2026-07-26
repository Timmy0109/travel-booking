import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../lib/api'

// 區塊 2 客人報名表主表：orders 為唯一主表，其餘視圖皆從它衍生。
// 全部沿用 lib/api 的 axios 實例（withCredentials + Sanctum session）。
// 後端回應統一 { data: ... }；搜尋端點回 { data: { items, exact, similar } }。
// 解包一律：const d = res.data; const payload = d.data ?? d。
export const useOrdersStore = defineStore('orders', () => {
  const orders = ref([])
  const filters = ref({
    status: [],
    date_from: null,
    date_to: null,
    agency_id: null,
    q: '',
  })
  const sort = ref({ by: 'depart_date', dir: 'asc' })
  const loading = ref(false)

  // 搜尋建議暫存（歸戶／流程狀態），供 EntityPickerDialog 透過父元件取用。
  const customerSuggest = ref({ items: [], exact: [], similar: [] })
  const workflowStatuses = ref([])

  // 把回傳的整張 order 就地取代 orders 中同 id 的列（找不到則不動）。
  function replaceOrder(order) {
    if (!order || order.id == null) return
    const i = orders.value.findIndex((o) => o.id === order.id)
    if (i !== -1) orders.value[i] = order
  }

  // --- 主表讀取 -----------------------------------------------------
  // 帶入目前 filters + sort 組 query 呼叫 GET /orders。
  async function fetchOrders() {
    loading.value = true
    try {
      const f = filters.value
      const params = {
        status: f.status?.length ? f.status.join(',') : undefined,
        date_from: f.date_from || undefined,
        date_to: f.date_to || undefined,
        agency_id: f.agency_id || undefined,
        q: f.q || undefined,
        sort_by: sort.value.by,
        sort_dir: sort.value.dir,
      }
      const res = await api.get('/orders', { params })
      const d = res.data
      const payload = d.data ?? d
      orders.value = Array.isArray(payload) ? payload : payload.items ?? []
      return orders.value
    } finally {
      loading.value = false
    }
  }

  // --- 訂單 CRUD ----------------------------------------------------
  async function createOrder(payload) {
    const res = await api.post('/orders', payload)
    const d = res.data
    const order = d.data ?? d
    orders.value.push(order)
    return order
  }

  // PATCH 任一可編輯欄位子集；成功後用回傳（含最新 calc）就地取代該列。
  async function patchOrder(id, patch) {
    const res = await api.patch(`/orders/${id}`, patch)
    const d = res.data
    const order = d.data ?? d
    replaceOrder(order)
    return order
  }

  // 取消／復原：POST /orders/{id}/cancel {cancelled}；替換該列（利潤等 calc 會變）。
  async function cancelOrder(id, cancelled) {
    const res = await api.post(`/orders/${id}/cancel`, { cancelled })
    const d = res.data
    const order = d.data ?? d
    replaceOrder(order)
    return order
  }

  async function deleteOrder(id) {
    await api.delete(`/orders/${id}`)
    orders.value = orders.value.filter((o) => o.id !== id)
  }

  // --- 額外費/成本明細（extras）------------------------------------
  // 三個端點皆回「整張訂單」{data:order}；用回傳整張 order 替換該列，calc 會更新。
  async function addExtra(orderId, { kind, name, amount }) {
    const res = await api.post(`/orders/${orderId}/extras`, { kind, name, amount })
    const d = res.data
    const order = d.data ?? d
    replaceOrder(order)
    return order
  }

  async function updateExtra(extraId, payload) {
    const res = await api.put(`/order-extras/${extraId}`, payload)
    const d = res.data
    const order = d.data ?? d
    replaceOrder(order)
    return order
  }

  async function deleteExtra(extraId, orderId) {
    const res = await api.delete(`/order-extras/${extraId}`)
    const d = res.data
    const order = d.data ?? d
    // 後端回整張 order；若無 body 則以 orderId 保底重抓（此處僅替換）。
    if (order && order.id != null) replaceOrder(order)
    return order
  }

  // --- 歸戶（客戶）搜尋／建立 --------------------------------------
  async function searchCustomers(q) {
    const res = await api.get('/customers', { params: { q } })
    const d = res.data
    const payload = d.data ?? d
    customerSuggest.value = {
      items: payload.items ?? [],
      exact: payload.exact ?? [],
      similar: payload.similar ?? [],
    }
    return customerSuggest.value
  }

  async function createCustomer(name) {
    const res = await api.post('/customers', { name })
    const d = res.data
    const customer = d.data ?? d
    customerSuggest.value = { items: [], exact: [], similar: [] }
    return customer
  }

  // --- 訂單作業流程狀態（可自增下拉選項）--------------------------
  async function fetchWorkflowStatuses() {
    const res = await api.get('/workflow-statuses')
    const d = res.data
    const payload = d.data ?? d
    workflowStatuses.value = Array.isArray(payload) ? payload : payload.items ?? []
    return workflowStatuses.value
  }

  async function createWorkflowStatus(name) {
    const res = await api.post('/workflow-statuses', { name })
    const d = res.data
    const status = d.data ?? d
    await fetchWorkflowStatuses()
    return status
  }

  async function updateWorkflowStatus(id, { name }) {
    const res = await api.put(`/workflow-statuses/${id}`, { name })
    const d = res.data
    const status = d.data ?? d
    await fetchWorkflowStatuses()
    return status
  }

  // 使用中禁刪：後端回 409，交由 lib/api 攔截器顯示訊息，呼叫端 catch 即可。
  async function deleteWorkflowStatus(id) {
    await api.delete(`/workflow-statuses/${id}`)
    await fetchWorkflowStatuses()
  }

  // --- 篩選／排序 ---------------------------------------------------
  // 更新後自動重抓，讓主表跟著條件變動。
  async function setFilter(partial) {
    filters.value = { ...filters.value, ...partial }
    return fetchOrders()
  }

  async function setSort(by, dir) {
    sort.value = { by, dir }
    return fetchOrders()
  }

  return {
    // state
    orders,
    filters,
    sort,
    loading,
    customerSuggest,
    workflowStatuses,
    // actions
    fetchOrders,
    createOrder,
    patchOrder,
    cancelOrder,
    deleteOrder,
    addExtra,
    updateExtra,
    deleteExtra,
    searchCustomers,
    createCustomer,
    fetchWorkflowStatuses,
    createWorkflowStatus,
    updateWorkflowStatus,
    deleteWorkflowStatus,
    setFilter,
    setSort,
  }
})
