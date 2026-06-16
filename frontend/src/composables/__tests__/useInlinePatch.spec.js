import { setActivePinia, createPinia } from 'pinia'
import { beforeEach, describe, it, expect, vi } from 'vitest'
import { useInlinePatch } from '../useInlinePatch'

// useInlinePatch 內部用 useUiStore，需先啟用 pinia
beforeEach(() => setActivePinia(createPinia()))

describe('useInlinePatch（即時內聯：樂觀更新 + 失敗回滾）', () => {
  it('樂觀更新並在成功後呼叫 onSuccess', async () => {
    const { save } = useInlinePatch()
    const row = { status: 'inquiry' }
    const onSuccess = vi.fn()
    const request = vi.fn().mockResolvedValue({ data: { id: 1, status: 'deposit_paid' } })

    await save({ row, key: 'status', value: 'deposit_paid', request, onSuccess })

    expect(row.status).toBe('deposit_paid') // 已更新
    expect(request).toHaveBeenCalledTimes(1)
    expect(onSuccess).toHaveBeenCalledWith({ id: 1, status: 'deposit_paid' })
  })

  it('請求失敗時回滾為原值並拋出錯誤', async () => {
    const { save } = useInlinePatch()
    const row = { status: 'inquiry' }
    const request = vi.fn().mockRejectedValue(new Error('409'))

    await expect(
      save({ row, key: 'status', value: 'deposit_paid', request }),
    ).rejects.toThrow()

    expect(row.status).toBe('inquiry') // 已回滾
  })

  it('值沒有變動時不送出請求', async () => {
    const { save } = useInlinePatch()
    const row = { status: 'inquiry' }
    const request = vi.fn()

    await save({ row, key: 'status', value: 'inquiry', request })

    expect(request).not.toHaveBeenCalled()
  })
})
