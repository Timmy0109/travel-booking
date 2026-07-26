import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createVuetify } from 'vuetify'
import * as components from 'vuetify/components'
import * as directives from 'vuetify/directives'
import { setActivePinia, createPinia } from 'pinia'
import LoginView from '../LoginView.vue'
import { useAuthStore } from '../../stores/auth'

// jsdom 缺這些瀏覽器 API，Vuetify 掛載需要
global.ResizeObserver = class {
  observe() {}
  unobserve() {}
  disconnect() {}
}
global.matchMedia = global.matchMedia || (() => ({
  matches: false,
  addEventListener() {},
  removeEventListener() {},
}))

const push = vi.fn()
vi.mock('vue-router', () => ({
  useRouter: () => ({ push }),
  useRoute: () => ({ query: {} }),
}))

const vuetify = createVuetify({ components, directives })

describe('LoginView', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    push.mockClear()
  })

  it('送出表單會呼叫 auth.login（含記住我）並導向首頁', async () => {
    const auth = useAuthStore()
    auth.login = vi.fn().mockResolvedValue({ id: 1, name: '測試' })

    const wrapper = mount(LoginView, { global: { plugins: [vuetify] } })
    const inputs = wrapper.findAll('input')
    await inputs[0].setValue('a@b.com') // email
    await inputs[1].setValue('secret') // 密碼
    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(auth.login).toHaveBeenCalledWith('a@b.com', 'secret', true)
    expect(push).toHaveBeenCalledWith({ name: 'home' })
  })

  it('登入失敗顯示錯誤訊息', async () => {
    const auth = useAuthStore()
    auth.login = vi.fn().mockRejectedValue({ response: { data: { message: '帳號或密碼錯誤' } } })

    const wrapper = mount(LoginView, { global: { plugins: [vuetify] } })
    const inputs = wrapper.findAll('input')
    await inputs[0].setValue('a@b.com')
    await inputs[1].setValue('bad')
    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(wrapper.text()).toContain('帳號或密碼錯誤')
    expect(push).not.toHaveBeenCalled()
  })
})
