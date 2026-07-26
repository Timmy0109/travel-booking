import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

// 區塊 2：客人報名表主表（唯一主表）＝登入後首頁。
// '/' 沿用 name 'home'（LoginView 導向 {name:'home'}，且守衛測試以此為準）但改渲染主表；
// 另掛 '/orders' name 'master-table' 作為導覽入口與正式主表路由。兩者皆為同一主表視圖。
const routes = [
  { path: '/', name: 'home', meta: { requiresAuth: true }, component: () => import('../views/MasterTableView.vue') },
  { path: '/orders', name: 'master-table', meta: { requiresAuth: true }, component: () => import('../views/MasterTableView.vue') },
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
