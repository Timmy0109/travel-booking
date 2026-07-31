import 'vuetify/styles'
import '@mdi/font/css/materialdesignicons.css'
import { createVuetify } from 'vuetify'
// VDateInput 於 Vuetify 3.7 仍屬 labs，需顯式註冊（出發日期用日曆輸入）——勿移除
import { VDateInput } from 'vuetify/labs/VDateInput'

// Vuetify 3 設定：繁體中文介面、P1 靛藍（Indigo）淺色主題 + 寬鬆友善卡片風造型預設。
// 色票依 docs/設計規範-UI.md §1；財務語意色與狀態 chip 色不入主題（各視圖用 CSS 變數處理，
// 避免與 success/error 等主題色用途衝突）。
export default createVuetify({
  components: { VDateInput },
  theme: {
    defaultTheme: 'light',
    themes: {
      light: {
        colors: {
          background: '#F5F6F8',
          surface: '#FFFFFF',
          primary: '#4F46E5',
          secondary: '#64748B',
          success: '#15803D',
          warning: '#B45309',
          error: '#C0392B',
          info: '#0369A1',
        },
      },
    },
  },
  defaults: {
    // 卡片：16px 圓角 + 柔和兩層陰影（設計規範 §2）。以 inline style 落樣式，
    // 不論使用端是否 flat/rounded 皆生效；使用端若自帶 :style 才會覆蓋。
    VCard: {
      style:
        'border-radius: 16px; box-shadow: 0 1px 2px rgba(16,24,40,.04), 0 8px 24px rgba(16,24,40,.06);',
    },
    // 輸入類控件統一 outlined + comfortable
    VTextField: { variant: 'outlined', density: 'comfortable' },
    VSelect: { variant: 'outlined', density: 'comfortable' },
    VCombobox: { variant: 'outlined', density: 'comfortable' },
    VAutocomplete: { variant: 'outlined', density: 'comfortable' },
    VTextarea: { variant: 'outlined', density: 'comfortable' },
    // 日期輸入（labs）：與其他欄位一致的 outlined 外框
    VDateInput: { variant: 'outlined', density: 'comfortable' },
    // 按鈕實心、chip 藥丸
    VBtn: { variant: 'flat' },
    VChip: { rounded: 'pill' },
  },
})
