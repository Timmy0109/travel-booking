import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../lib/api'

// 列舉選項（下拉用），標籤與後端同源（GET /meta/enums）。啟動後抓一次快取。
export const useEnumsStore = defineStore('enums', () => {
  const map = ref({})
  const loaded = ref(false)

  async function load() {
    if (loaded.value) return map.value
    const { data } = await api.get('/meta/enums')
    map.value = data
    loaded.value = true
    return map.value
  }

  // 回 [{value,label}]；找不到回空陣列
  function options(key) {
    return map.value[key] ?? []
  }

  // 由 value 找中文 label；找不到回原值
  function label(key, value) {
    return options(key).find((o) => o.value === value)?.label ?? value
  }

  return { map, loaded, load, options, label }
})
