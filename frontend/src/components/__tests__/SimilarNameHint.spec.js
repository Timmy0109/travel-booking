import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import { createVuetify } from 'vuetify'
import * as components from 'vuetify/components'
import * as directives from 'vuetify/directives'
import SimilarNameHint from '../SimilarNameHint.vue'

// jsdom 缺這些瀏覽器 API，Vuetify 掛載需要（沿用 LoginView.spec.js 的 setup）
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

const vuetify = createVuetify({ components, directives })

function mountHint(props) {
  return mount(SimilarNameHint, { props, global: { plugins: [vuetify] } })
}

describe('SimilarNameHint', () => {
  it('有相似項目時顯示警示且含相似名稱', () => {
    const wrapper = mountHint({
      query: '大興',
      similar: [
        { id: 1, name: '大興旅行社' },
        { id: 2, name: '大興運通' },
      ],
    })
    expect(wrapper.find('.v-alert').exists()).toBe(true)
    expect(wrapper.text()).toContain('可能重複')
    expect(wrapper.text()).toContain('大興旅行社')
    expect(wrapper.text()).toContain('大興運通')
  })

  it('無相似項目時不顯示任何警示', () => {
    const wrapper = mountHint({ query: '全新旅行社', similar: [] })
    expect(wrapper.find('.v-alert').exists()).toBe(false)
  })

  it('可用 labelKey 指定顯示欄位（line_name）', () => {
    const wrapper = mountHint({
      query: '小美',
      similar: [{ id: 1, line_name: '小美' }],
      labelKey: 'line_name',
    })
    expect(wrapper.find('.v-alert').exists()).toBe(true)
    expect(wrapper.text()).toContain('小美')
  })
})
