import axios from 'axios'

// 與後端溝通的 axios 實例。
// withCredentials=true 讓瀏覽器帶上 Sanctum 的 session cookie（SPA 驗證）。
const api = axios.create({
  baseURL: '/api/v1',
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
})

// Sanctum SPA 登入前需先取得 CSRF cookie
export async function csrf() {
  await axios.get('/sanctum/csrf-cookie', { withCredentials: true })
}

// 由 main.js 在 pinia/router 就緒後呼叫，掛上全域錯誤處理：
// 401→轉登入；409→並發衝突提示；422→驗證錯誤；5xx→伺服器錯誤。
export function setupInterceptors(router, ui) {
  api.interceptors.response.use(
    (res) => res,
    (error) => {
      const status = error.response?.status
      const data = error.response?.data
      if (status === 401) {
        if (router.currentRoute.value.name !== 'login') {
          router.push({ name: 'login' })
        }
      } else if (status === 409) {
        ui.error(data?.message || '資料已被他人更新，請重新整理')
      } else if (status === 422) {
        const first = data?.errors ? Object.values(data.errors)[0]?.[0] : data?.message
        ui.error(first || '輸入有誤，請檢查欄位')
      } else if (status >= 500) {
        ui.error('伺服器錯誤，請稍後再試')
      } else if (data?.message) {
        ui.error(data.message)
      }
      return Promise.reject(error)
    },
  )
}

export default api
