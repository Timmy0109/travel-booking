import { defineStore } from 'pinia'
import { ref } from 'vue'
import api, { csrf } from '../lib/api'

// 驗證狀態（Sanctum SPA）。帳號由 artisan 建立，無註冊流程。
export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const ready = ref(false) // 是否已嘗試過 fetchUser（router 守衛用）

  async function fetchUser() {
    try {
      const { data } = await api.get('/user')
      user.value = data.data ?? data
    } catch {
      user.value = null
    } finally {
      ready.value = true
    }
    return user.value
  }

  // 後端 AuthController 以 Auth::attempt(..., true) 強制「記住我」
  async function login(email, password) {
    await csrf()
    const { data } = await api.post('/login', { email, password })
    user.value = data.data ?? data
    return user.value
  }

  async function logout() {
    try {
      await api.post('/logout')
    } finally {
      user.value = null
    }
  }

  return { user, ready, fetchUser, login, logout }
})
