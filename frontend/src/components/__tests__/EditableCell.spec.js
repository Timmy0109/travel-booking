import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import { createVuetify } from 'vuetify'
import * as components from 'vuetify/components'
import * as directives from 'vuetify/directives'
import { VDateInput } from 'vuetify/labs/VDateInput'
import EditableCell from '../EditableCell.vue'

// jsdom 缺這些瀏覽器 API，Vuetify 掛載需要（沿用 SimilarNameHint.spec.js 的 setup）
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

const vuetify = createVuetify({ components: { ...components, VDateInput }, directives })

function mountCell(props) {
  return mount(EditableCell, { props, global: { plugins: [vuetify] } })
}

describe('EditableCell', () => {
  it('顯示模式：number 型加千分位', () => {
    const wrapper = mountCell({ modelValue: 12000, type: 'number' })
    expect(wrapper.find('.editable-cell__value').text()).toBe('12,000')
  })

  it('顯示模式：空值顯示破折號', () => {
    const wrapper = mountCell({ modelValue: null, type: 'text' })
    expect(wrapper.find('.editable-cell__value').text()).toBe('—')
  })

  it('點擊進編輯、改 number 值、blur → emit save 帶 Number', async () => {
    const wrapper = mountCell({ modelValue: 12000, type: 'number' })
    await wrapper.find('.editable-cell__value').trigger('click')
    const input = wrapper.find('input')
    expect(input.exists()).toBe(true)
    await input.setValue('15000')
    await input.trigger('blur')
    const saved = wrapper.emitted('save')
    expect(saved).toBeTruthy()
    expect(saved[0]).toEqual([15000])
    expect(typeof saved[0][0]).toBe('number')
  })

  it('text 型改值 blur → emit save 帶字串', async () => {
    const wrapper = mountCell({ modelValue: '台北', type: 'text' })
    await wrapper.find('.editable-cell__value').trigger('click')
    const input = wrapper.find('input')
    await input.setValue('東京')
    await input.trigger('blur')
    const saved = wrapper.emitted('save')
    expect(saved).toBeTruthy()
    expect(saved[0]).toEqual(['東京'])
  })

  it('值沒變則不 emit', async () => {
    const wrapper = mountCell({ modelValue: 12000, type: 'number' })
    await wrapper.find('.editable-cell__value').trigger('click')
    const input = wrapper.find('input')
    await input.setValue('12000')
    await input.trigger('blur')
    expect(wrapper.emitted('save')).toBeFalsy()
  })

  it('Esc 取消：不 emit 且還原顯示', async () => {
    const wrapper = mountCell({ modelValue: 12000, type: 'number' })
    await wrapper.find('.editable-cell__value').trigger('click')
    const input = wrapper.find('input')
    await input.setValue('99999')
    await input.trigger('keydown', { key: 'Escape' })
    expect(wrapper.emitted('save')).toBeFalsy()
    expect(wrapper.find('.editable-cell__value').text()).toBe('12,000')
  })

  it('disabled：點擊不進入編輯', async () => {
    const wrapper = mountCell({ modelValue: 12000, type: 'number', disabled: true })
    await wrapper.find('.editable-cell__value').trigger('click')
    expect(wrapper.find('input').exists()).toBe(false)
  })
})
