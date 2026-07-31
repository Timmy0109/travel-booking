<script setup>
// 應用外框：登入後顯示 app bar（品牌 + 分頁導覽 + 使用者名 + 登出）與主頁 router-view。
// 分頁一律用 vue-router :to（保留守衛／登入 redirect／深連結）；勿改用變數切頁。
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { storeToRefs } from 'pinia'
import { useAuthStore } from './stores/auth'
import { useUiStore } from './stores/ui'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const ui = useUiStore()
const { user } = storeToRefs(auth)
const { snackbar } = storeToRefs(ui)

// '/'(home) 與 '/orders'(master-table) 皆為主表，導覽以「客人報名表」高亮。
const activeTab = computed(() => (route.name === 'basic-data' ? 'basic-data' : 'home'))

async function logout() {
  await auth.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <v-app>
    <v-app-bar v-if="user" :height="60" flat border color="surface">
      <!-- 左：品牌 -->
      <div class="d-flex align-center px-4" style="gap: 10px">
        <v-avatar size="32" rounded="lg" color="primary">
          <v-icon icon="mdi-airplane" size="20" color="white" />
        </v-avatar>
        <span class="app-title">旅遊報名管理系統</span>
      </div>

      <!-- 中：分頁導覽（pill，router :to） -->
      <v-tabs :model-value="activeTab" color="primary" class="ml-4" density="comfortable">
        <v-tab value="home" :to="{ name: 'home' }" rounded="pill">客人報名表</v-tab>
        <v-tab value="basic-data" :to="{ name: 'basic-data' }" rounded="pill">基礎資料</v-tab>
      </v-tabs>

      <v-spacer />

      <!-- 右：使用者名 + 登出 -->
      <v-chip color="primary" variant="tonal" prepend-icon="mdi-account-circle" class="mr-2">
        {{ user.name }}
      </v-chip>
      <v-btn
        icon="mdi-logout"
        variant="text"
        color="error"
        title="登出"
        class="mr-2"
        @click="logout"
      />
    </v-app-bar>

    <v-main>
      <router-view />
    </v-main>

    <v-snackbar
      v-model="snackbar.show"
      :color="snackbar.color"
      :timeout="snackbar.timeout"
      location="bottom"
    >
      <div class="d-flex align-center">
        <v-icon v-if="snackbar.icon" :icon="snackbar.icon" class="mr-2" />
        <span>{{ snackbar.text }}</span>
      </div>
    </v-snackbar>
  </v-app>
</template>

<style scoped>
.app-title {
  font-size: 15.5px;
  font-weight: 700;
  color: #1d2530;
  white-space: nowrap;
}
</style>
