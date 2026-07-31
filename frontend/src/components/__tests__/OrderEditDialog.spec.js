import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createVuetify } from 'vuetify'
import * as components from 'vuetify/components'
import * as directives from 'vuetify/directives'
import { VDateInput } from 'vuetify/labs/VDateInput'
import { setActivePinia, createPinia } from 'pinia'
import OrderEditDialog from '../OrderEditDialog.vue'
import { useOrdersStore } from '../../stores/orders'
import { useBasicDataStore } from '../../stores/basicData'
import { ORDER_STATUSES } from '../../constants/order'

// jsdom 缺這些瀏覽器 API，Vuetify 掛載需要（沿用專案既有 spec 慣例）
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

const vuetify = createVuetify({ components: { ...components, VDateInput }, directives })

function fakeOrder(over = {}) {
  return {
    id: 7,
    order_no: 'TTR26-0007',
    depart_date: '2026-09-01',
    destination: '大阪',
    group_code: 'G-7',
    agency_id: 3,
    agency_contact_id: 9,
    customer_id: 5,
    workflow_status_id: null,
    adult_qty: 2, no_bed_qty: 0, infant_qty: 0,
    adult_sell: 30000, no_bed_sell: 0, infant_sell: 0,
    adult_net: 25000, no_bed_net: 0, infant_net: 0,
    status: '已付訂金',
    cancelled: false,
    notes: '',
    customer: { id: 5, name: '王小明' },
    agency: { id: 3, name: '雄獅旅遊' },
    agency_contact: { id: 9, line_name: '小林' },
    workflow_status: null,
    extras: [],
    calc: { receivable: 60000, payable: 50000, profit: 10000, paid: null, unpaid_balance: null, unpaid_agency: null },
    ...over,
  }
}

// v-dialog 內容 Teleport 到 document.body，故掛到 body 後改查 document.body（不用 wrapper.find）
let mounted = []
function setup(orderOver = {}) {
  const store = useOrdersStore()
  const basic = useBasicDataStore()

  store.workflowStatuses = []
  store.patchOrder = vi.fn().mockImplementation((id, patch) =>
    Promise.resolve(fakeOrder({ id, ...patch })),
  )
  store.cancelOrder = vi.fn().mockImplementation((id, cancelled) =>
    Promise.resolve(fakeOrder({ id, cancelled })),
  )
  store.addExtra = vi.fn().mockResolvedValue(fakeOrder())
  store.updateExtra = vi.fn().mockResolvedValue(fakeOrder())
  store.deleteExtra = vi.fn().mockResolvedValue(fakeOrder())
  store.searchCustomers = vi.fn().mockResolvedValue({ items: [], exact: [], similar: [] })
  store.createCustomer = vi.fn().mockResolvedValue({ id: 99, name: '新客' })
  basic.searchAgencies = vi.fn().mockResolvedValue({ items: [], exact: [], similar: [] })
  basic.searchContacts = vi.fn().mockResolvedValue({ items: [], exact: [], similar: [] })
  basic.createAgency = vi.fn().mockResolvedValue({ id: 88, name: '新社' })
  basic.createContact = vi.fn().mockResolvedValue({ id: 77, line_name: '新窗口' })

  const wrapper = mount(OrderEditDialog, {
    props: {
      modelValue: true,
      order: fakeOrder(orderOver),
      statusOptions: [...ORDER_STATUSES],
    },
    attachTo: document.body,
    global: { plugins: [vuetify] },
  })
  mounted.push(wrapper)
  return { wrapper, store }
}

describe('OrderEditDialog', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })
  afterEach(() => {
    mounted.forEach((w) => w.unmount())
    mounted = []
    document.body.innerHTML = ''
  })

  it('顯示標題與唯讀金額摘要（後端 calc）', async () => {
    setup()
    await flushPromises()

    const text = document.body.textContent
    expect(text).toContain('訂單編輯')
    expect(text).toContain('TTR26-0007')
    expect(text).toContain('60,000') // 應收
    expect(text).toContain('+10,000') // 利潤（正 → 加 +）
  })

  it('按「儲存」→ 呼叫 store.patchOrder（帶該列 id 與三型 9 欄）', async () => {
    const { wrapper, store } = setup()
    await flushPromises()

    document.body.querySelector('[data-test="save-order"]').click()
    await flushPromises()

    expect(store.patchOrder).toHaveBeenCalled()
    const [id, patch] = store.patchOrder.mock.calls[0]
    expect(id).toBe(7)
    expect(patch).toHaveProperty('adult_qty', 2)
    expect(patch).toHaveProperty('adult_sell', 30000)
    expect(wrapper.emitted('updated')).toBeTruthy()
  })

  it('按「取消訂單」→ 呼叫 store.cancelOrder(id, true) 並 emit cancelled', async () => {
    const { wrapper, store } = setup()
    await flushPromises()

    document.body.querySelector('[data-test="cancel-order"]').click()
    await flushPromises()

    expect(store.cancelOrder).toHaveBeenCalledWith(7, true)
    expect(wrapper.emitted('cancelled')).toBeTruthy()
  })

  it('已取消訂單：底部鈕顯示「復原訂單」', async () => {
    setup({ cancelled: true })
    await flushPromises()

    expect(document.body.querySelector('[data-test="cancel-order"]').textContent).toContain('復原訂單')
  })
})
