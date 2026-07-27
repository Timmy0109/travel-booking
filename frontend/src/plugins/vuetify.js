import 'vuetify/styles'
import '@mdi/font/css/materialdesignicons.css'
import { createVuetify } from 'vuetify'
// VDateInput 於 Vuetify 3.7 仍屬 labs，需顯式註冊（出發日期用日曆輸入）
import { VDateInput } from 'vuetify/labs/VDateInput'

// Vuetify 3 設定：繁體中文介面、預設淺色主題
export default createVuetify({
  components: { VDateInput },
  theme: {
    defaultTheme: 'light',
  },
  defaults: {
    VTextField: { variant: 'outlined', density: 'comfortable' },
    VBtn: { variant: 'flat' },
  },
})
