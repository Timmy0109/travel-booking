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
      <v-col cols="12" sm="8" md="4">
        <v-card>
          <v-card-title class="text-h6 text-center py-4">旅遊報名管理系統</v-card-title>
          <v-card-text>
            <v-form @submit.prevent="submit">
              <v-text-field
                v-model="email"
                label="Email"
                type="email"
                autocomplete="username"
                prepend-inner-icon="mdi-email"
              />
              <v-text-field
                v-model="password"
                label="密碼"
                type="password"
                autocomplete="current-password"
                prepend-inner-icon="mdi-lock"
              />
              <v-checkbox v-model="remember" label="記住我" density="compact" hide-details class="mb-2" />
              <v-alert v-if="error" type="error" variant="tonal" class="mb-3">{{ error }}</v-alert>
              <v-btn type="submit" color="primary" block size="large" :loading="loading">登入</v-btn>
            </v-form>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>
  </v-container>
</template>
