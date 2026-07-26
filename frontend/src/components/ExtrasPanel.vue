<script setup>
// 額外費/成本明細小面板：fee=代收代付、cost=自吸成本。
// 兩類各自清單＋加總，可新增一列（選 kind、填 name/amount）、刪除。
// 本元件不碰 store：動作 emit add({kind,name,amount}) / remove(extraId)，由父接到 store。
import { computed, ref } from 'vue'

const props = defineProps({
  orderId: { type: [Number, String], default: null },
  extras: { type: Array, default: () => [] }, // [{id,kind,name,amount}]
})

const emit = defineEmits(['add', 'remove'])

const fees = computed(() => props.extras.filter((e) => e.kind === 'fee'))
const costs = computed(() => props.extras.filter((e) => e.kind === 'cost'))

const feeTotal = computed(() => fees.value.reduce((s, e) => s + Number(e.amount || 0), 0))
const costTotal = computed(() => costs.value.reduce((s, e) => s + Number(e.amount || 0), 0))

// 千分位顯示。
const fmt = (v) => Number(v || 0).toLocaleString('en-US')

// 新增列的暫存表單。
const draft = ref({ kind: 'fee', name: '', amount: '' })
const kindOptions = [
  { value: 'fee', title: '代收代付（fee）' },
  { value: 'cost', title: '自吸成本（cost）' },
]

const canAdd = computed(
  () => draft.value.name.trim() !== '' && draft.value.amount !== '' && draft.value.amount !== null,
)

function add() {
  if (!canAdd.value) return
  emit('add', {
    kind: draft.value.kind,
    name: draft.value.name.trim(),
    amount: Number(draft.value.amount),
  })
  draft.value = { kind: 'fee', name: '', amount: '' }
}

function remove(id) {
  emit('remove', id)
}
</script>

<template>
  <div class="extras-panel">
    <!-- 代收代付 fee -->
    <div class="text-subtitle-2 mt-2">代收代付（fee）合計：{{ fmt(feeTotal) }}</div>
    <v-list density="compact">
      <v-list-item v-for="e in fees" :key="e.id" :title="e.name">
        <template #append>
          <span class="mr-3">{{ fmt(e.amount) }}</span>
          <v-btn icon="mdi-delete" size="x-small" variant="text" @click="remove(e.id)" />
        </template>
      </v-list-item>
      <v-list-item v-if="!fees.length" class="text-caption text-medium-emphasis" title="（無）" />
    </v-list>

    <!-- 自吸成本 cost -->
    <div class="text-subtitle-2 mt-2">自吸成本（cost）合計：{{ fmt(costTotal) }}</div>
    <v-list density="compact">
      <v-list-item v-for="e in costs" :key="e.id" :title="e.name">
        <template #append>
          <span class="mr-3">{{ fmt(e.amount) }}</span>
          <v-btn icon="mdi-delete" size="x-small" variant="text" @click="remove(e.id)" />
        </template>
      </v-list-item>
      <v-list-item v-if="!costs.length" class="text-caption text-medium-emphasis" title="（無）" />
    </v-list>

    <!-- 新增一列 -->
    <div class="d-flex align-center ga-2 mt-2">
      <v-select
        v-model="draft.kind"
        :items="kindOptions"
        density="compact"
        variant="outlined"
        hide-details
        style="max-width: 180px"
      />
      <v-text-field
        v-model="draft.name"
        label="名目"
        density="compact"
        variant="outlined"
        hide-details
      />
      <v-text-field
        v-model="draft.amount"
        label="金額"
        type="number"
        density="compact"
        variant="outlined"
        hide-details
        style="max-width: 140px"
      />
      <v-btn color="primary" variant="tonal" :disabled="!canAdd" @click="add">新增</v-btn>
    </div>
  </div>
</template>
