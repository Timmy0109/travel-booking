import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const routes = [
  { path: '/', redirect: '/orders' },
  { path: '/login', name: 'login', meta: { public: true }, component: () => import('../views/LoginView.vue') },
  { path: '/orders', name: 'orders', component: () => import('../views/OrdersView.vue') },
  { path: '/payments', name: 'payments', component: () => import('../views/PaymentsView.vue') },
  { path: '/cashflow', name: 'cashflow', component: () => import('../views/CashFlowView.vue') },
  { path: '/customers', name: 'customers', component: () => import('../views/CustomersView.vue') },
  { path: '/travelers', name: 'travelers', component: () => import('../views/TravelersView.vue') },
  { path: '/roster', name: 'roster', component: () => import('../views/TourRosterView.vue') },
  { path: '/settings', name: 'settings', component: () => import('../views/SettingsView.vue') },
]

const router = createRouter({ history: createWebHistory(), routes })

// 守衛：非公開頁需登入；App 啟動先 fetchUser 一次
router.beforeEach(async (to) => {
  if (to.meta.public) return true
  const auth = useAuthStore()
  if (!auth.ready) await auth.fetchUser()
  if (!auth.user) return { name: 'login', query: { redirect: to.fullPath } }
  return true
})

export default router
