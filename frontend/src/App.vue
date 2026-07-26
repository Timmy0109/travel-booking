<script setup>
// 區塊 0 應用外框：登入後顯示 app-bar（標題 + 使用者名 + 登出）與空白主頁。
// 導覽抽屜、全域搜尋等待後續區塊有實際頁面時再加。
import { useRouter } from 'vue-router'
import { storeToRefs } from 'pinia'
import { useAuthStore } from './stores/auth'
import { useUiStore } from './stores/ui'

const router = useRouter()
const auth = useAuthStore()
const ui = useUiStore()
const { user } = storeToRefs(auth)
const { snackbar } = storeToRefs(ui)

async function logout() {
  await auth.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <v-app>
    <v-app-bar v-if="user" color="primary" density="comfortable">
      <v-app-bar-title>旅遊報名管理系統</v-app-bar-title>
      <v-btn variant="text" :to="{ name: 'master-table' }">主表</v-btn>
      <v-btn variant="text" :to="{ name: 'basic-data' }">基礎資料</v-btn>
      <v-spacer />
      <span class="mr-3">{{ user.name }}</span>
      <v-btn variant="text" icon="mdi-logout" title="登出" @click="logout" />
    </v-app-bar>

    <v-main>
      <router-view />
    </v-main>

    <v-snackbar v-model="snackbar.show" :color="snackbar.color" :timeout="3000">
      {{ snackbar.text }}
    </v-snackbar>
  </v-app>
</template>
