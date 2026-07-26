import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

// 區塊 0 骨架：僅登入頁與登入後的空白主頁；業務頁面於後續區塊加入。
const routes = [
  { path: '/', name: 'home', component: () => import('../views/HomeView.vue') },
  { path: '/login', name: 'login', meta: { public: true }, component: () => import('../views/LoginView.vue') },
  { path: '/settings/basic-data', name: 'basic-data', meta: { requiresAuth: true }, component: () => import('../views/BasicDataView.vue') },
]

const router = createRouter({ history: createWebHistory(), routes })

// 守衛：非公開頁需登入；啟動時先 fetchUser 一次
router.beforeEach(async (to) => {
  if (to.meta.public) return true
  const auth = useAuthStore()
  if (!auth.ready) await auth.fetchUser()
  if (!auth.user) return { name: 'login', query: { redirect: to.fullPath } }
  return true
})

export default router
