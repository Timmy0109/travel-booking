import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../lib/api'

// 區塊 1 基礎資料：旅行社（agencies）與其訂單業務窗口（agency_contacts）。
// 全部沿用 lib/api 的 axios 實例（withCredentials + Sanctum session）。
// 後端回應統一為 { data: ... }；搜尋端點回 { data: { items, exact, similar } }。
export const useBasicDataStore = defineStore('basicData', () => {
  const agencies = ref([])
  const contacts = ref([])
  const selectedAgencyId = ref(null)
  const agencySuggest = ref({ exact: [], similar: [] })
  const contactSuggest = ref({ exact: [], similar: [] })

  // --- 旅行社 -------------------------------------------------------
  // 取回清單（q 空 => 全部依 name 排序）。
  async function fetchAgencies(q = '') {
    const { data } = await api.get('/agencies', { params: { q } })
    const payload = data.data ?? data
    agencies.value = payload.items ?? []
    return agencies.value
  }

  // 打字防重複用：只更新建議（不動清單），並回傳完整 payload 供呼叫端取用。
  async function searchAgencies(q) {
    const { data } = await api.get('/agencies', { params: { q } })
    const payload = data.data ?? data
    agencySuggest.value = { exact: payload.exact ?? [], similar: payload.similar ?? [] }
    return payload
  }

  async function createAgency({ name, note = '' }) {
    const { data } = await api.post('/agencies', { name, note })
    const agency = data.data ?? data
    await fetchAgencies()
    agencySuggest.value = { exact: [], similar: [] }
    return agency
  }

  async function updateAgency(id, payload) {
    const { data } = await api.put(`/agencies/${id}`, payload)
    const agency = data.data ?? data
    const i = agencies.value.findIndex((a) => a.id === id)
    if (i !== -1) agencies.value[i] = agency
    return agency
  }

  // 後端連帶刪除其窗口；若刪的是選中者，清空右欄。
  async function deleteAgency(id) {
    await api.delete(`/agencies/${id}`)
    agencies.value = agencies.value.filter((a) => a.id !== id)
    if (selectedAgencyId.value === id) {
      selectedAgencyId.value = null
      contacts.value = []
      contactSuggest.value = { exact: [], similar: [] }
    }
  }

  function selectAgency(id) {
    selectedAgencyId.value = id
  }

  // --- 訂單業務窗口 -------------------------------------------------
  async function fetchContacts(agencyId, q = '') {
    const { data } = await api.get(`/agencies/${agencyId}/contacts`, { params: { q } })
    const payload = data.data ?? data
    contacts.value = payload.items ?? []
    return contacts.value
  }

  async function searchContacts(agencyId, q) {
    const { data } = await api.get(`/agencies/${agencyId}/contacts`, { params: { q } })
    const payload = data.data ?? data
    contactSuggest.value = { exact: payload.exact ?? [], similar: payload.similar ?? [] }
    return payload
  }

  async function createContact(agencyId, { line_name, note = '' }) {
    const { data } = await api.post(`/agencies/${agencyId}/contacts`, { line_name, note })
    const contact = data.data ?? data
    await fetchContacts(agencyId)
    contactSuggest.value = { exact: [], similar: [] }
    return contact
  }

  async function updateContact(id, payload) {
    const { data } = await api.put(`/agency-contacts/${id}`, payload)
    const contact = data.data ?? data
    const i = contacts.value.findIndex((c) => c.id === id)
    if (i !== -1) contacts.value[i] = contact
    return contact
  }

  async function deleteContact(id) {
    await api.delete(`/agency-contacts/${id}`)
    contacts.value = contacts.value.filter((c) => c.id !== id)
  }

  return {
    agencies,
    contacts,
    selectedAgencyId,
    agencySuggest,
    contactSuggest,
    fetchAgencies,
    searchAgencies,
    createAgency,
    updateAgency,
    deleteAgency,
    selectAgency,
    fetchContacts,
    searchContacts,
    createContact,
    updateContact,
    deleteContact,
  }
})
