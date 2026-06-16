import { ref } from 'vue'
import { useUiStore } from '../stores/ui'

// 金流欄位整列編輯：複製成 draft，使用者明確「儲存」才送出一次 PATCH，
// 並帶 expected_updated_at（D3 樂觀並發，衝突由 api 攔截器顯示 409 提示）。
export function useRowEdit() {
  const ui = useUiStore()
  const editingId = ref(null)
  const draft = ref({})
  const saving = ref(false)

  function start(row) {
    editingId.value = row.id
    draft.value = { ...row }
  }
  function cancel() {
    editingId.value = null
    draft.value = {}
  }
  function isEditing(id) {
    return editingId.value === id
  }

  // request: (payload) => axios Promise。payload 已含 draft 全欄 + expected_updated_at。
  async function save(request, { successText = '已儲存', onSuccess } = {}) {
    saving.value = true
    try {
      const payload = { ...draft.value, expected_updated_at: draft.value.updated_at }
      const res = await request(payload)
      ui.success(successText)
      cancel()
      onSuccess?.(res?.data)
      return res?.data
    } finally {
      saving.value = false
    }
  }

  return { editingId, draft, saving, start, cancel, isEditing, save }
}
