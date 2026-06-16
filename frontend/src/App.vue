<script setup>
// 應用外框：導覽抽屜 + app-bar（含 E1 全域搜尋）+ 全域 snackbar。
// 樣式以 Vuetify 預設為主、少自訂 CSS，方便日後交設計師重做外觀。
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { storeToRefs } from 'pinia'
import { useAuthStore } from './stores/auth'
import { useUiStore } from './stores/ui'
import { useEnumsStore } from './stores/enums'

const router = useRouter()
const auth = useAuthStore()
const ui = useUiStore()
const enums = useEnumsStore()
const { user } = storeToRefs(auth)
const { snackbar } = storeToRefs(ui)

const drawer = ref(true)
const search = ref('')

const navItems = [
  { title: '訂單總表', to: '/orders', icon: 'mdi-file-document-multiple' },
  { title: '收款登記', to: '/payments', icon: 'mdi-cash-register' },
  { title: '金流提示', to: '/cashflow', icon: 'mdi-chart-line' },
  { title: '客戶歸戶', to: '/customers', icon: 'mdi-account-group' },
  { title: '旅客資料', to: '/travelers', icon: 'mdi-card-account-details' },
  { title: '出團總表', to: '/roster', icon: 'mdi-airplane' },
  { title: '基礎資料', to: '/settings', icon: 'mdi-cog' },
]

onMounted(() => {
  if (auth.user) enums.load()
})

// E1 全域搜尋：導到訂單總表帶 ?search=
function doSearch() {
  if (!search.value) return
  router.push({ name: 'orders', query: { search: search.value } })
}

async function logout() {
  await auth.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <v-app>
    <template v-if="user">
      <v-navigation-drawer v-model="drawer">
        <v-list nav>
          <v-list-item
            v-for="item in navItems"
            :key="item.to"
            :to="item.to"
            :title="item.title"
            :prepend-icon="item.icon"
          />
        </v-list>
      </v-navigation-drawer>

      <v-app-bar color="primary" density="comfortable">
        <v-app-bar-nav-icon @click="drawer = !drawer" />
        <v-app-bar-title>旅遊報名管理系統</v-app-bar-title>
        <v-text-field
          v-model="search"
          placeholder="全域搜尋：單號/團號/客戶/旅客/出發日"
          density="compact"
          variant="solo-inverted"
          flat
          hide-details
          prepend-inner-icon="mdi-magnify"
          style="max-width: 420px"
          class="mr-4"
          @keyup.enter="doSearch"
        />
        <span class="mr-3">{{ user.name }}</span>
        <v-btn variant="text" icon="mdi-logout" title="登出" @click="logout" />
      </v-app-bar>
    </template>

    <v-main>
      <router-view />
    </v-main>

    <v-snackbar v-model="snackbar.show" :color="snackbar.color" :timeout="3000">
      {{ snackbar.text }}
    </v-snackbar>
  </v-app>
</template>
