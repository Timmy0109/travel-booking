import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createVuetify } from 'vuetify'
import * as components from 'vuetify/components'
import * as directives from 'vuetify/directives'
import { VDateInput } from 'vuetify/labs/VDateInput'
import { setActivePinia, createPinia } from 'pinia'
import MasterTableView from '../MasterTableView.vue'
import OrderEditDialog from '../../components/OrderEditDialog.vue'
import { useOrdersStore } from '../../stores/orders'
import { useBasicDataStore } from '../../stores/basicData'

// jsdom 缺這些瀏覽器 API，Vuetify 掛載需要（沿用 LoginView.spec 慣例）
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
// Vuetify overlay（dialog/menu）的定位策略會讀 visualViewport，jsdom 沒有 → 補 stub
global.visualViewport = global.visualViewport || {
  width: 1024, height: 768, offsetLeft: 0, offsetTop: 0, pageLeft: 0, pageTop: 0, scale: 1,
  addEventListener() {},
  removeEventListener() {},
}

vi.mock('vue-router', () => ({
  useRouter: () => ({ push: vi.fn() }),
  useRoute: () => ({ query: {} }),
}))

// VDateInput 於 3.7 仍屬 labs，需顯式註冊（工具列出發日起/迄用它）
const vuetify = createVuetify({ components: { ...components, VDateInput }, directives })

// 一列假訂單（含後端 calc；金額由後端算好，前端只顯示）
function fakeOrder(over = {}) {
  return {
    id: 1,
    order_no: 'TTR26-0001',
    depart_date: '2026-08-01',
    destination: '東京',
    group_code: 'G-1',
    agency_id: null,
    agency_contact_id: null,
    customer_id: 5,
    workflow_status_id: null,
    adult_qty: 2, no_bed_qty: 0, infant_qty: 0,
    adult_sell: 30000, no_bed_sell: 0, infant_sell: 0,
    adult_net: 25000, no_bed_net: 0, infant_net: 0,
    status: '已付訂金',
    cancelled: false,
    notes: '',
    customer: { id: 5, name: '王小明' },
    agency: null,
    agency_contact: null,
    workflow_status: null,
    extras: [],
    calc: { receivable: 60000, payable: 50000, profit: 12345, paid: null, unpaid_balance: null, unpaid_agency: null },
    ...over,
  }
}

// 掛載並備妥 mock store（一列假資料 + stub 全部會被呼叫的 action）
function setup(orderOver = {}) {
  const store = useOrdersStore()
  const basic = useBasicDataStore()

  store.orders = [fakeOrder(orderOver)]
  store.workflowStatuses = []
  store.fetchOrders = vi.fn().mockResolvedValue([])
  store.fetchWorkflowStatuses = vi.fn().mockResolvedValue([])
  store.patchOrder = vi.fn().mockImplementation((id) => Promise.resolve({ ...store.orders[0], id }))
  store.cancelOrder = vi.fn().mockResolvedValue(fakeOrder({ cancelled: true }))
  store.setSort = vi.fn().mockResolvedValue([])
  store.setFilter = vi.fn().mockResolvedValue([])
  basic.fetchAgencies = vi.fn().mockResolvedValue([])

  const wrapper = mount(MasterTableView, { global: { plugins: [vuetify] } })
  return { wrapper, store }
}

describe('MasterTableView（唯讀主表 + 點列開編輯）', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })

  it('渲染訂單列：顯示 order_no 與千分位金額', async () => {
    const { wrapper } = setup()
    await flushPromises()

    const text = wrapper.text()
    expect(text).toContain('TTR26-0001')
    expect(text).toContain('12,345') // 利潤加千分位
    expect(text).toContain('60,000') // 應收
  })

  it('點任一列 → 開啟 OrderEditDialog（modelValue 轉 true、帶該列 order）', async () => {
    const { wrapper } = setup()
    await flushPromises()

    const dialog = wrapper.findComponent(OrderEditDialog)
    expect(dialog.props('modelValue')).toBe(false)

    await wrapper.find('[data-test="order-row"]').trigger('click')
    await flushPromises()

    expect(dialog.props('modelValue')).toBe(true)
    expect(dialog.props('order')?.id).toBe(1)
  })

  it('點列上「取消」→ 呼叫 store.cancelOrder(id, true) 且不開啟編輯', async () => {
    const { wrapper, store } = setup()
    await flushPromises()

    await wrapper.find('[data-test="cancel-toggle"]').trigger('click')
    await flushPromises()

    expect(store.cancelOrder).toHaveBeenCalledWith(1, true)
    // @click.stop：取消鈕不應同時觸發開啟編輯 dialog
    expect(wrapper.findComponent(OrderEditDialog).props('modelValue')).toBe(false)
  })

  it('隱藏已取消：勾選後過濾掉取消單並反映於「共 N 筆」', async () => {
    const { wrapper, store } = setup()
    store.orders = [fakeOrder(), fakeOrder({ id: 2, order_no: 'TTR26-0002', cancelled: true })]
    await flushPromises()

    expect(wrapper.text()).toContain('共 2 筆')
    const cb = wrapper.find('input[type="checkbox"]')
    await cb.setValue(true)
    await flushPromises()

    expect(wrapper.text()).toContain('共 1 筆')
    expect(wrapper.text()).not.toContain('TTR26-0002')
  })
})
