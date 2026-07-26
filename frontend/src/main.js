import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'
import vuetify from './plugins/vuetify'
import { setupInterceptors } from './lib/api'
import { useUiStore } from './stores/ui'

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(router)
app.use(vuetify)

// 全域 API 錯誤處理（401→登入、409 並發、422 驗證、5xx），訊息走 ui snackbar
setupInterceptors(router, useUiStore(pinia))

app.mount('#app')
