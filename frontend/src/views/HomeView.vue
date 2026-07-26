<script setup>
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
</script>

<template>
  <v-container class="py-8">
    <v-card max-width="640" class="mx-auto">
      <v-card-title class="text-h6">歡迎，{{ auth.user?.name }}</v-card-title>
      <v-card-text>
        旅遊報名管理系統 v2 — 區塊 0 骨架已就緒。<br>
        後續功能（基礎資料、客人報名表主表、對帳金流…）將依區塊逐一上線。
      </v-card-text>
    </v-card>
  </v-container>
</template>
