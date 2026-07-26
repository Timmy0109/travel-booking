import { describe, it, expect, vi, beforeEach } from 'vitest'

// 用可控的假 auth store 驅動守衛（避免真的打 API）
const state = { ready: false, user: null }
const fetchUser = vi.fn(async () => {
  state.ready = true
})
vi.mock('../../stores/auth', () => ({
  useAuthStore: () => ({
    get ready() {
      return state.ready
    },
    get user() {
      return state.user
    },
    fetchUser,
  }),
}))

// eslint-disable-next-line import/first
import router from '../index'

describe('router 守衛', () => {
  beforeEach(() => {
    state.ready = false
    state.user = null
    fetchUser.mockClear()
  })

  it('未登入存取受保護頁 → 導向 /login 並嘗試 fetchUser', async () => {
    await router.push('/')
    await router.isReady()
    expect(fetchUser).toHaveBeenCalled()
    expect(router.currentRoute.value.name).toBe('login')
  })

  it('已登入可進空白主頁', async () => {
    state.user = { id: 1, name: '測試' }
    state.ready = true
    await router.push('/')
    await router.isReady()
    expect(router.currentRoute.value.name).toBe('home')
  })
})
