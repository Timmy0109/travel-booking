import 'vuetify/styles'
import '@mdi/font/css/materialdesignicons.css'
import { createVuetify } from 'vuetify'

// Vuetify 3 設定：繁體中文介面、預設淺色主題
export default createVuetify({
  theme: {
    defaultTheme: 'light',
  },
  defaults: {
    VTextField: { variant: 'outlined', density: 'comfortable' },
    VBtn: { variant: 'flat' },
  },
})
