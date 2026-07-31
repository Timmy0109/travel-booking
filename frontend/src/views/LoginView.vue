<script setup>
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()

const email = ref('')
const password = ref('')
const remember = ref(true)
const loading = ref(false)
const error = ref('')
// 密碼顯示/隱藏切換（僅切換既有 input 的 type，不新增 input）
const showPassword = ref(false)

async function submit() {
  loading.value = true
  error.value = ''
  try {
    await auth.login(email.value, password.value, remember.value)
    router.push(route.query.redirect || { name: 'home' })
  } catch (e) {
    error.value = e.response?.data?.message || '登入失敗'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <v-container class="fill-height" fluid>
    <v-row justify="center" align="center">
      <v-col cols="12" class="d-flex justify-center">
        <div class="login-col">
          <!-- 品牌區 -->
          <div class="text-center mb-6">
            <v-avatar size="52" color="primary" class="mb-3">
              <v-icon size="28" icon="mdi-airplane" />
            </v-avatar>
            <h1 class="text-h6 font-weight-bold mb-1">旅遊報名管理系統</h1>
            <p class="text-caption text-medium-emphasis mb-0">內部業務登入</p>
          </div>

          <v-card class="pa-6" border>
            <v-form @submit.prevent="submit">
              <v-text-field
                v-model="email"
                label="Email"
                type="email"
                autocomplete="username"
                prepend-inner-icon="mdi-email-outline"
                class="mb-1"
              />
              <v-text-field
                v-model="password"
                label="密碼"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="current-password"
                prepend-inner-icon="mdi-lock-outline"
                :append-inner-icon="showPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
                @click:append-inner="showPassword = !showPassword"
              />
              <v-checkbox
                v-model="remember"
                label="記住我"
                density="compact"
                hide-details
                class="mb-3"
              />
              <v-alert v-if="error" type="error" variant="tonal" density="compact" class="mb-4">
                {{ error }}
              </v-alert>
              <v-btn type="submit" color="primary" block size="large" :loading="loading">
                登入
              </v-btn>
            </v-form>
          </v-card>
        </div>
      </v-col>
    </v-row>
  </v-container>
</template>

<style scoped>
.login-col {
  width: 100%;
  max-width: 404px;
}
</style>
