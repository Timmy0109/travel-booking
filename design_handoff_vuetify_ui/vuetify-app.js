/* 旅遊報名管理系統 — Vue 3 + Vuetify 3 實作（自訂元素 <vuetify-order-app>） */
(function () {
  const VUE_SRC = 'https://cdn.jsdelivr.net/npm/vue@3.5.13/dist/vue.global.prod.js';
  const VTF_JS = 'https://cdn.jsdelivr.net/npm/vuetify@3.7.6/dist/vuetify.min.js';
  const VTF_CSS = 'https://cdn.jsdelivr.net/npm/vuetify@3.7.6/dist/vuetify.min.css';
  const MDI_CSS = 'https://cdn.jsdelivr.net/npm/@mdi/font@7.4.47/css/materialdesignicons.min.css';

  function css(href) {
    if (document.querySelector('link[href="' + href + '"]')) return;
    const l = document.createElement('link');
    l.rel = 'stylesheet'; l.href = href;
    document.head.appendChild(l);
  }
  function js(src) {
    return new Promise((res, rej) => {
      const found = document.querySelector('script[src="' + src + '"]');
      if (found) { found.dataset.done ? res() : found.addEventListener('load', () => res()); return; }
      const s = document.createElement('script');
      s.src = src;
      s.onload = () => { s.dataset.done = '1'; res(); };
      s.onerror = rej;
      document.head.appendChild(s);
    });
  }
  function ready() {
    if (window.__vtfReady) return window.__vtfReady;
    window.__vtfReady = (async () => {
      css(VTF_CSS); css(MDI_CSS);
      if (!window.Vue) await js(VUE_SRC);
      if (!window.Vuetify) await js(VTF_JS);
    })();
    return window.__vtfReady;
  }

  const STATUS = {
    '詢價中': { bg: '#EEF1F5', fg: '#475569' },
    '收訂金中': { bg: '#E0F2FE', fg: '#0369A1' },
    '已付訂金': { bg: '#E0E7FF', fg: '#4338CA' },
    '請收尾款': { bg: '#FEF3C7', fg: '#B45309' },
    '已付尾款': { bg: '#DCFCE7', fg: '#15803D' },
    '退款中': { bg: '#FCE7F3', fg: '#BE185D' },
  };
  const STATUS_LIST = Object.keys(STATUS);
  const fmt = (n) => Number(n || 0).toLocaleString('en-US');
  const signed = (n) => (n > 0 ? '+' + fmt(n) : n < 0 ? '−' + fmt(Math.abs(n)) : '0');
  const paidRatio = (s) => (s === '已付尾款' ? 1 : s === '請收尾款' ? 0.4 : s === '已付訂金' ? 0.3 : 0);

  const A = ['雄獅旅遊', '可樂旅遊', '東南旅遊', '易遊網'];
  const mk = (id, order_no, depart_date, customer, ai, contact, group_code, destination, status, workflow, a, nb, inf, extras, cancelled, notes) => ({
    id, order_no, depart_date, customer, agency: A[ai], contact, group_code, destination, status, workflow,
    adult: a, no_bed: nb, infant: inf, extras, cancelled, notes,
  });
  const seedOrders = () => [
    mk(1, 'TTR26-0118', '2026-08-04', '陳美玲', 0, '小林 Lin', 'CI-0804A', '北海道', '已付尾款', '已開票', [2, 48800, 42500], [0, 0, 0], [0, 0, 0], [{ id: 11, kind: 'fee', name: '機場接送', amount: 1600 }], false, '希望同房，靠窗'),
    mk(2, 'TTR26-0121', '2026-08-12', '林建豪', 1, 'Kevin 柯', 'JX-0812', '首爾', '請收尾款', '待開票', [4, 26800, 23200], [1, 18800, 16500], [0, 0, 0], [{ id: 12, kind: 'cost', name: '加購保險', amount: 2400 }], false, '尾款 8/1 前收'),
    mk(3, 'TTR26-0126', '2026-08-19', '王雅婷', 0, '阿美 May', 'CI-0819B', '沖繩', '已付訂金', '待報名', [2, 32800, 28900], [0, 0, 0], [1, 6800, 5200], [], false, ''),
    mk(4, 'TTR26-0130', '2026-09-02', '黃志明', 2, '阿德', 'BR-0902', '曼谷', '收訂金中', '待報名', [6, 21800, 19400], [0, 0, 0], [0, 0, 0], [{ id: 13, kind: 'fee', name: '簽證費', amount: 1800 }], false, '公司團，需開發票'),
    mk(5, 'TTR26-0134', '2026-09-18', '陳美琳', 3, 'Wendy', 'CX-0918', '大阪', '詢價中', '未指定', [2, 39800, 36800], [0, 0, 0], [0, 0, 0], [], false, '比價中，客人還在考慮'),
    mk(6, 'TTR26-0137', '2026-09-24', '張心怡', 1, '小婷', 'JX-0924', '峇里島', '已付尾款', '已完成', [2, 45800, 38200], [0, 0, 0], [0, 0, 0], [{ id: 14, kind: 'cost', name: '房型升等', amount: 3200 }], false, ''),
    mk(7, 'TTR26-0141', '2026-10-06', '李文彬', 0, '小林 Lin', 'CI-1006', '東京', '請收尾款', '已開票', [3, 42800, 37600], [1, 28800, 25400], [0, 0, 0], [], false, '需靠走道座位'),
    mk(8, 'TTR26-0145', '2026-10-15', '吳佩珊', 3, '小柯', 'CX-1015', '越南峴港', '退款中', '待處理', [2, 28800, 26400], [0, 0, 0], [0, 0, 0], [{ id: 15, kind: 'fee', name: '手續費', amount: 1200 }], false, '客人臨時無法出發，走退款'),
    mk(9, 'TTR26-0149', '2026-10-28', '鄭俊傑', 2, '阿德', 'BR-1028', '新加坡', '已付訂金', '待開票', [2, 35800, 33900], [0, 0, 0], [0, 0, 0], [], false, ''),
    mk(10, 'TTR26-0152', '2026-11-05', '許雅雯', 1, 'Kevin 柯', 'JX-1105', '普吉島', '詢價中', '未指定', [4, 31800, 28800], [0, 0, 0], [1, 5800, 4600], [], true, '客人取消，改明年再議'),
    mk(11, 'TTR26-0156', '2026-11-19', '劉建國', 0, '阿美 May', 'CI-1119', '京都賞楓', '收訂金中', '待報名', [8, 52800, 46900], [2, 34800, 31200], [0, 0, 0], [{ id: 16, kind: 'fee', name: '和服體驗', amount: 4800 }], false, '大團，分兩批付款'),
    mk(12, 'TTR26-0160', '2026-12-24', '謝宜庭', 3, 'Wendy', 'CX-1224', '首爾聖誕', '詢價中', '未指定', [2, 33800, 31200], [0, 0, 0], [0, 0, 0], [], false, ''),
  ];

  const DateField = {
    inheritAttrs: false,
    props: { modelValue: String, label: String, density: String, width: String },
    emits: ['update:modelValue'],
    data() { return { menu: false }; },
    computed: {
      dateObj() { return this.modelValue ? new Date(this.modelValue + 'T00:00:00') : null; },
    },
    methods: {
      pick(v) {
        if (!v) return;
        const d = new Date(v);
        const s = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        this.$emit('update:modelValue', s);
        this.menu = false;
      },
    },
    template: `
<v-menu v-model="menu" :close-on-content-click="false" location="bottom start" min-width="0">
  <template #activator="{ props }">
    <v-text-field v-bind="props" :model-value="modelValue" :label="label" :density="density || 'comfortable'"
      :style="width ? 'max-width:' + width : ''" prepend-inner-icon="mdi-calendar-blank-outline"
      readonly clearable @click:clear="$emit('update:modelValue', '')"></v-text-field>
  </template>
  <v-date-picker :model-value="dateObj" color="primary" show-adjacent-months hide-header
    @update:model-value="pick"></v-date-picker>
</v-menu>`,
  };

  const DateRangeField = {
    inheritAttrs: false,
    props: { from: String, to: String, label: String, density: String, width: String },
    emits: ['update:from', 'update:to'],
    data() { return { menu: false }; },
    computed: {
      display() {
        if (!this.from && !this.to) return '';
        return (this.from || '…') + ' → ' + (this.to || '…');
      },
      range() {
        if (!this.from) return [];
        const out = [];
        const end = new Date((this.to || this.from) + 'T00:00:00');
        for (let d = new Date(this.from + 'T00:00:00'); d <= end; d.setDate(d.getDate() + 1)) out.push(new Date(d));
        return out;
      },
    },
    methods: {
      str(d) {
        const x = new Date(d);
        return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0');
      },
      pick(v) {
        if (!v || !v.length) { this.$emit('update:from', ''); this.$emit('update:to', ''); return; }
        const sorted = v.slice().sort((a, b) => new Date(a) - new Date(b));
        this.$emit('update:from', this.str(sorted[0]));
        this.$emit('update:to', this.str(sorted[sorted.length - 1]));
      },
      clear() { this.$emit('update:from', ''); this.$emit('update:to', ''); },
    },
    template: `
<v-menu v-model="menu" :close-on-content-click="false" location="bottom start" min-width="0">
  <template #activator="{ props }">
    <v-text-field v-bind="props" :model-value="display" :label="label" :density="density || 'comfortable'"
      :style="width ? 'max-width:' + width : ''" prepend-inner-icon="mdi-calendar-range-outline"
      readonly clearable placeholder="選取出發日區間" @click:clear="clear"></v-text-field>
  </template>
  <v-date-picker :model-value="range" multiple="range" color="primary" show-adjacent-months hide-header
    @update:model-value="pick"></v-date-picker>
</v-menu>`,
  };

  const TPL = `
<v-app style="font-family:'PingFang TC','Microsoft JhengHei','Noto Sans TC',system-ui,sans-serif;">
  <v-app-bar v-if="screen !== 'login'" flat border height="60" color="surface">
    <template #prepend>
      <v-avatar color="primary" rounded="lg" size="32" class="ml-2"><v-icon size="19">mdi-airplane</v-icon></v-avatar>
    </template>
    <v-app-bar-title style="flex:0 0 auto; font-weight:700; font-size:15.5px;">旅遊報名管理系統</v-app-bar-title>
    <v-tabs v-model="screen" color="primary" density="comfortable" class="ml-4">
      <v-tab value="master" rounded="pill">客人報名表</v-tab>
      <v-tab value="basic" rounded="pill">基礎資料</v-tab>
    </v-tabs>
    <v-spacer></v-spacer>
    <v-chip variant="tonal" color="primary" class="mr-1">
      <v-avatar start color="primary" size="22"><span style="font-size:11px;">{{ userName.slice(0,1) }}</span></v-avatar>
      {{ userName }}
    </v-chip>
    <v-btn icon="mdi-logout" variant="text" color="error" density="comfortable" class="mr-2" @click="logout"></v-btn>
  </v-app-bar>

  <v-main style="background:#F5F6F8;">
    <!-- ===== 主表 ===== -->
    <v-container v-if="screen === 'master'" fluid class="pa-5">
      <div class="d-flex flex-wrap align-center ga-2 mb-4">
        <v-text-field v-model="q" placeholder="搜尋訂單編號／團號／客名／出發日" prepend-inner-icon="mdi-magnify"
          density="compact" clearable style="max-width:320px; min-width:220px;"></v-text-field>
        <v-select v-model="statuses" :items="statusList" label="狀態" multiple chips closable-chips
          density="compact" style="max-width:280px; min-width:170px;">
          <template #selection="{ item, index }">
            <v-chip v-if="index < 1" size="small" :color="statusMeta(item.title).fg" variant="tonal">{{ item.title }}</v-chip>
            <span v-else-if="index === 1" class="text-caption text-medium-emphasis ms-1">+{{ statuses.length - 1 }}</span>
          </template>
        </v-select>
        <date-range-field v-model:from="from" v-model:to="to" label="出發日區間" density="compact" width="250px"></date-range-field>
        <v-select v-model="agency" :items="agencyNames" label="全部旅行社" clearable density="compact" style="max-width:170px;"></v-select>
        <v-btn variant="text" color="primary" @click="clearFilters">清除篩選</v-btn>
        <v-spacer></v-spacer>
        <v-btn variant="tonal" color="primary" prepend-icon="mdi-cog-outline" @click="wfOpen = true">作業流程</v-btn>
        <v-btn color="primary" prepend-icon="mdi-plus" @click="openNew">新增訂單</v-btn>
      </div>

      <v-card rounded="lg" border flat>
        <v-toolbar color="surface" density="comfortable" class="px-2">
          <v-toolbar-title style="font-size:15px; font-weight:700; flex:0 0 auto;">客人報名表</v-toolbar-title>
          <span class="text-caption text-medium-emphasis ms-3">共 {{ filtered.length }} 筆</span>
          <v-spacer></v-spacer>
          <span class="text-caption text-disabled mr-3">點任一列開啟訂單編輯</span>
          <v-checkbox v-model="hideCancelled" label="隱藏已取消" density="compact" hide-details color="primary"></v-checkbox>
        </v-toolbar>
        <v-divider></v-divider>

        <v-table fixed-header fixed-footer :density="density" height="calc(100vh - 268px)" class="order-table">
          <thead>
            <tr>
              <th v-for="h in headers" :key="h.key" :style="thStyle(h)" @click="h.sortable !== false && sort(h.key)">
                {{ h.title }}<v-icon v-if="sortBy === h.key" size="14" class="ml-1">{{ sortDir === 'asc' ? 'mdi-arrow-up' : 'mdi-arrow-down' }}</v-icon>
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="o in filtered" :key="o.id" style="cursor:pointer;" :style="o.cancelled ? 'background:#F2F3F5;' : ''" @click="openDetail(o)">
              <td class="text-no-wrap" :style="inkStyle(o)">{{ o.depart_date }}</td>
              <td style="overflow:hidden;">
                <div class="text-truncate" style="font-weight:600;" :style="inkStyle(o)">{{ o.order_no }}</div>
                <div class="text-truncate text-caption text-medium-emphasis">{{ o.customer }}</div>
              </td>
              <td style="overflow:hidden;">
                <div class="text-truncate" :style="inkStyle(o)">{{ o.destination || '—' }}</div>
                <div class="text-truncate text-caption text-medium-emphasis">{{ o.group_code || '—' }}</div>
              </td>
              <td style="overflow:hidden;">
                <div class="text-truncate" :style="inkStyle(o)">{{ o.agency }}</div>
                <div class="text-truncate text-caption text-medium-emphasis">{{ o.contact || '—' }}</div>
              </td>
              <td>
                <v-chip size="small" variant="tonal" :color="o.cancelled ? 'grey' : statusMeta(o.status).fg">{{ o.status }}</v-chip>
              </td>
              <td class="text-no-wrap" :style="inkStyle(o)">{{ o.workflow }}</td>
              <td :style="moneyStyle(o, true)">{{ fmt(calc(o).receivable) }}</td>
              <td :style="moneyStyle(o)">{{ fmt(calc(o).payable) }}</td>
              <template v-if="settlement">
                <td :style="moneyStyle(o) + ';color:#94A3B8'">—</td>
                <td :style="moneyStyle(o) + ';color:#94A3B8'">—</td>
              </template>
              <td :style="moneyStyle(o, false, true) + ';font-weight:700;color:' + profitInk(o)">{{ o.cancelled ? '0' : signed(calc(o).profit) }}</td>
              <td v-if="showNotes" class="text-truncate text-medium-emphasis" style="max-width:160px;">{{ o.notes || '—' }}</td>
            </tr>
          </tbody>
          <tfoot>
            <tr style="background:#FAFBFC;">
              <td colspan="6" style="font-weight:700;" class="text-no-wrap">合計（{{ filtered.length }} 筆）</td>
              <td style="text-align:right; font-weight:700; font-variant-numeric:tabular-nums; background:#F3F4F7;">{{ fmt(totals.r) }}</td>
              <td style="text-align:right; font-weight:700; font-variant-numeric:tabular-nums; background:#F3F4F7;">{{ fmt(totals.p) }}</td>
              <template v-if="settlement">
                <td style="text-align:right; font-weight:700; background:#F3F4F7; color:#94A3B8;">—</td>
                <td style="text-align:right; font-weight:700; background:#F3F4F7; color:#94A3B8;">—</td>
              </template>
              <td style="text-align:right; font-weight:800; font-variant-numeric:tabular-nums; background:#F3F4F7;" :style="'color:' + (totals.pr >= 0 ? '#15803D' : '#C0392B')">{{ signed(totals.pr) }}</td>
              <td v-if="showNotes"></td>
            </tr>
          </tfoot>
        </v-table>

        <v-sheet v-if="!filtered.length" class="d-flex flex-column align-center ga-3 pa-14" color="surface">
          <v-icon size="34" color="grey-lighten-1">mdi-file-search-outline</v-icon>
          <div class="text-body-2 text-medium-emphasis">沒有符合條件的訂單</div>
          <v-btn variant="tonal" color="primary" size="small" @click="clearFilters">清除篩選</v-btn>
        </v-sheet>
      </v-card>
    </v-container>

    <!-- ===== 基礎資料 ===== -->
    <v-container v-else-if="screen === 'basic'" class="py-8" style="max-width:1180px;">
      <div class="text-h5 font-weight-bold mb-1">基礎資料</div>
      <div class="text-body-2 text-medium-emphasis mb-7">維護旅行社與其訂單業務窗口。建檔前會提示相似名稱，避免重複。</div>
      <v-row>
        <v-col cols="12" md="6">
          <v-card rounded="lg" border flat>
            <v-card-title class="d-flex align-center ga-2 py-4">
              <v-icon color="primary">mdi-domain</v-icon>
              <span style="font-size:15px; font-weight:700;">旅行社</span>
              <v-spacer></v-spacer>
              <span class="text-caption text-medium-emphasis">{{ agencies.length }} 家</span>
            </v-card-title>
            <v-divider></v-divider>
            <v-card-text>
              <v-text-field v-model="agencyQuery" placeholder="搜尋旅行社" prepend-inner-icon="mdi-magnify" density="compact" class="mb-3"></v-text-field>
              <div class="d-flex ga-2 mb-2">
                <v-text-field v-model="agencyNew" placeholder="新增旅行社名稱" density="compact" @keydown.enter="addAgency"></v-text-field>
                <v-btn color="primary" :disabled="!agencyNew.trim()" height="40" @click="addAgency">新增</v-btn>
              </div>
              <v-alert v-if="agencySimilar" type="warning" variant="tonal" density="compact" class="mb-3 text-body-2">可能重複：{{ agencySimilar }}</v-alert>
              <v-divider class="mb-1"></v-divider>
              <v-list density="comfortable" class="py-0">
                <v-list-item v-for="a in agencyList" :key="a.id" rounded="lg" :active="a.id === selectedAgencyId" @click="selectedAgencyId = a.id">
                  <v-text-field v-if="agencyEditId === a.id" v-model="agencyEditName" autofocus density="compact" hide-details @keydown.enter="saveAgency" @click.stop></v-text-field>
                  <v-list-item-title v-if="agencyEditId !== a.id" :style="a.id === selectedAgencyId ? 'font-weight:700;' : ''">{{ a.name }}</v-list-item-title>
                  <v-list-item-subtitle v-if="agencyEditId !== a.id">{{ a.contacts.length }} 位窗口 · {{ ordersOf(a.name) }} 筆訂單</v-list-item-subtitle>
                  <template #append>
                    <template v-if="agencyEditId === a.id">
                      <v-btn size="small" color="primary" class="mr-1" @click.stop="saveAgency">儲存</v-btn>
                      <v-btn size="small" variant="text" @click.stop="agencyEditId = null">取消</v-btn>
                    </template>
                    <template v-else>
                      <v-btn icon="mdi-pencil-outline" size="x-small" variant="text" @click.stop="startAgencyEdit(a)"></v-btn>
                      <v-btn icon="mdi-trash-can-outline" size="x-small" variant="text" color="error" @click.stop="removeAgency(a)"></v-btn>
                      <v-icon size="18" color="grey-lighten-1">mdi-chevron-right</v-icon>
                    </template>
                  </template>
                </v-list-item>
              </v-list>
            </v-card-text>
          </v-card>
        </v-col>

        <v-col cols="12" md="6">
          <v-card rounded="lg" border flat>
            <v-card-title class="d-flex align-center ga-2 py-4">
              <v-icon color="primary">mdi-account-tie-outline</v-icon>
              <span style="font-size:15px; font-weight:700;">訂單業務窗口</span>
              <span class="text-body-2 text-medium-emphasis">— {{ selectedAgency.name }}</span>
            </v-card-title>
            <v-divider></v-divider>
            <v-card-text>
              <v-text-field v-model="contactQuery" placeholder="搜尋窗口（LINE 名）" prepend-inner-icon="mdi-magnify" density="compact" class="mb-3"></v-text-field>
              <div class="d-flex ga-2 mb-2">
                <v-text-field v-model="contactNew" placeholder="新增窗口 LINE 名" density="compact" @keydown.enter="addContact"></v-text-field>
                <v-btn color="primary" :disabled="!contactNew.trim()" height="40" @click="addContact">新增</v-btn>
              </div>
              <v-divider class="mb-1"></v-divider>
              <v-list density="comfortable" class="py-0">
                <v-list-item v-for="c in contactList" :key="c.id" rounded="lg">
                  <template #prepend>
                    <v-avatar color="primary" variant="tonal" size="30"><span style="font-size:12px; font-weight:700;">{{ c.name.slice(0,1) }}</span></v-avatar>
                  </template>
                  <v-text-field v-if="contactEditId === c.id" v-model="contactEditName" autofocus density="compact" hide-details @keydown.enter="saveContact"></v-text-field>
                  <v-list-item-title v-if="contactEditId !== c.id">{{ c.name }}</v-list-item-title>
                  <v-list-item-subtitle v-if="contactEditId !== c.id">{{ ordersOfContact(c.name) }} 筆訂單</v-list-item-subtitle>
                  <template #append>
                    <template v-if="contactEditId === c.id">
                      <v-btn size="small" color="primary" class="mr-1" @click="saveContact">儲存</v-btn>
                      <v-btn size="small" variant="text" @click="contactEditId = null">取消</v-btn>
                    </template>
                    <template v-else>
                      <v-btn icon="mdi-pencil-outline" size="x-small" variant="text" @click="startContactEdit(c)"></v-btn>
                      <v-btn icon="mdi-trash-can-outline" size="x-small" variant="text" color="error" @click="removeContact(c)"></v-btn>
                    </template>
                  </template>
                </v-list-item>
              </v-list>
              <div v-if="!contactList.length" class="text-center text-caption text-disabled py-6">此旅行社尚無窗口</div>
            </v-card-text>
          </v-card>
        </v-col>
      </v-row>
    </v-container>

    <!-- ===== 登入 ===== -->
    <v-container v-else class="d-flex align-center justify-center" style="min-height:100vh;">
      <div style="width:100%; max-width:404px;">
        <div class="d-flex flex-column align-center ga-3 mb-6">
          <v-avatar color="primary" rounded="lg" size="52"><v-icon size="26">mdi-airplane</v-icon></v-avatar>
          <div class="text-h6 font-weight-bold">旅遊報名管理系統</div>
          <div class="text-body-2 text-medium-emphasis">內部管理系統 · 請以公司帳號登入</div>
        </div>
        <v-card rounded="lg" border flat class="pa-6">
          <v-text-field v-model="loginEmail" label="Email" prepend-inner-icon="mdi-email-outline" class="mb-4"></v-text-field>
          <v-text-field v-model="loginPw" label="密碼" prepend-inner-icon="mdi-lock-outline"
            :type="pwShown ? 'text' : 'password'" :append-inner-icon="pwShown ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
            @click:append-inner="pwShown = !pwShown" @keydown.enter="login"></v-text-field>
          <v-checkbox v-model="remember" label="記住我" color="primary" density="compact" hide-details class="mb-4"></v-checkbox>
          <v-btn block size="large" color="primary" :disabled="!loginEmail || !loginPw" @click="login">登入</v-btn>
        </v-card>
      </div>
    </v-container>
  </v-main>

  <!-- ===== 訂單編輯 ===== -->
  <v-dialog v-model="detailOpen" max-width="900" scrollable>
    <v-card v-if="detail" rounded="lg">
      <v-toolbar color="primary" density="comfortable">
        <div class="px-4">
          <div style="font-size:16.5px; font-weight:700;">訂單編輯</div>
          <div class="text-caption" style="opacity:.78;">{{ detail.order_no }} · {{ detail.customer }} · {{ detail.agency }}</div>
        </div>
        <v-chip class="ml-2" size="small" :color="statusMeta(detail.status).bg" variant="flat" :style="'color:' + statusMeta(detail.status).fg">{{ detail.status }}</v-chip>
        <v-spacer></v-spacer>
        <v-btn icon="mdi-close" variant="text" @click="detailOpen = false"></v-btn>
      </v-toolbar>

      <v-card-text class="pa-6">
        <div class="text-caption font-weight-bold mb-3">訂單資訊</div>
        <v-row dense>
          <v-col cols="12" sm="4"><date-field v-model="detail.depart_date" label="出發日期"></date-field></v-col>
          <v-col cols="12" sm="4"><v-text-field v-model="detail.destination" label="目的地"></v-text-field></v-col>
          <v-col cols="12" sm="4"><v-text-field v-model="detail.group_code" label="團號"></v-text-field></v-col>
          <v-col cols="12" sm="4"><v-text-field v-model="detail.customer" label="客人"></v-text-field></v-col>
          <v-col cols="12" sm="4"><v-select v-model="detail.agency" :items="agencyNames" label="旅行社"></v-select></v-col>
          <v-col cols="12" sm="4"><v-select v-model="detail.contact" :items="detailContacts" label="訂單業務（窗口）"></v-select></v-col>
          <v-col cols="12" sm="7"><v-select v-model="detail.status" :items="statusList" label="狀態"></v-select></v-col>
          <v-col cols="12" sm="5"><v-select v-model="detail.workflow" :items="wfNames" label="作業流程"></v-select></v-col>
          <v-col cols="12"><v-textarea v-model="detail.notes" label="備註" rows="2" placeholder="房型、座位、付款約定…"></v-textarea></v-col>
        </v-row>

        <v-divider class="my-6"></v-divider>
        <div class="text-caption font-weight-bold mb-3">人數／客報／NET</div>
        <v-card variant="outlined" rounded="lg">
          <v-table density="compact">
            <thead><tr><th>類型</th><th class="text-right">人數</th><th class="text-right">客報</th><th class="text-right">NET</th></tr></thead>
            <tbody>
              <tr v-for="g in groupDefs" :key="g.key">
                <td style="font-weight:600; width:104px;">{{ g.label }}</td>
                <td v-for="i in [0,1,2]" :key="i" class="py-2">
                  <v-text-field v-model.number="detail[g.key][i]" type="number" density="compact" hide-details reverse></v-text-field>
                </td>
              </tr>
            </tbody>
          </v-table>
        </v-card>

        <div class="d-flex align-center ga-3 mt-6 mb-3">
          <div class="text-caption font-weight-bold">額外費用／成本</div>
          <div class="text-caption text-medium-emphasis">fee＝代收代付、cost＝自吸成本</div>
        </div>
        <v-list v-if="detail.extras.length" density="compact" class="py-0">
          <v-list-item v-for="e in detail.extras" :key="e.id" border rounded="lg" class="mb-1">
            <template #prepend>
              <v-chip size="x-small" variant="tonal" :color="e.kind === 'fee' ? 'info' : 'warning'" class="mr-2" @click="e.kind = e.kind === 'fee' ? 'cost' : 'fee'">{{ e.kind }}</v-chip>
            </template>
            <v-list-item-title>{{ e.name }}</v-list-item-title>
            <template #append>
              <span style="font-variant-numeric:tabular-nums;" class="mr-2">{{ fmt(e.amount) }}</span>
              <v-btn icon="mdi-trash-can-outline" size="x-small" variant="text" color="error" @click="removeExtra(e)"></v-btn>
            </template>
          </v-list-item>
        </v-list>
        <v-sheet v-else border rounded="lg" class="text-center text-caption text-disabled py-4">尚無額外費用</v-sheet>
        <div class="d-flex ga-2 mt-3">
          <v-btn variant="outlined" height="48" append-icon="mdi-swap-horizontal" @click="extraKind = extraKind === 'fee' ? 'cost' : 'fee'">{{ extraKind }}</v-btn>
          <v-text-field v-model="extraName" placeholder="名目（如：機場接送）" @keydown.enter="addExtra"></v-text-field>
          <v-text-field v-model="extraAmount" type="number" placeholder="金額" reverse style="max-width:130px;" @keydown.enter="addExtra"></v-text-field>
          <v-btn color="primary" height="48" :disabled="!extraName.trim() || !extraAmount" @click="addExtra">新增</v-btn>
        </div>
      </v-card-text>

      <v-divider></v-divider>
      <v-card-actions class="pa-4" style="background:#FAFBFC;">
        <v-btn :variant="detail.cancelled ? 'tonal' : 'outlined'" :color="detail.cancelled ? 'grey-darken-1' : 'error'"
          :prepend-icon="detail.cancelled ? 'mdi-restore' : 'mdi-close-circle-outline'" @click="toggleCancel(detail)">
          {{ detail.cancelled ? '復原訂單' : '取消訂單' }}
        </v-btn>
        <v-divider vertical class="mx-4 my-2"></v-divider>
        <div class="d-flex ga-6">
          <div>
            <div class="text-caption text-medium-emphasis">應收客人</div>
            <div style="font-weight:700; font-variant-numeric:tabular-nums;">{{ fmt(calc(detail).receivable) }}</div>
          </div>
          <div>
            <div class="text-caption text-medium-emphasis">應付旅行社</div>
            <div style="font-weight:700; font-variant-numeric:tabular-nums;">{{ fmt(calc(detail).payable) }}</div>
          </div>
          <div>
            <div class="text-caption text-medium-emphasis">利潤</div>
            <div style="font-weight:800; font-size:17px; font-variant-numeric:tabular-nums;" :style="'color:' + profitInk(detail)">{{ signed(calc(detail).profit) }}</div>
          </div>
        </div>
        <v-spacer></v-spacer>
        <v-btn color="primary" variant="flat" size="large" @click="saveDetail">儲存</v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>

  <!-- ===== 新增訂單 ===== -->
  <v-dialog v-model="newOpen" max-width="880" scrollable>
    <v-card rounded="lg">
      <v-toolbar color="primary" density="comfortable">
        <div class="px-4">
          <div style="font-size:16.5px; font-weight:700;">新增訂單</div>
          <div class="text-caption" style="opacity:.78;">訂單編號由系統自動編號</div>
        </div>
        <v-spacer></v-spacer>
        <v-btn icon="mdi-close" variant="text" @click="newOpen = false"></v-btn>
      </v-toolbar>
      <v-card-text class="pa-6">
        <div class="text-caption font-weight-bold mb-3">歸戶</div>
        <v-row dense>
          <v-col cols="12" sm="4">
            <v-combobox v-model="nf.customer" :items="customerNames" label="客人" placeholder="打字搜尋或輸入新名" prepend-inner-icon="mdi-account-outline"></v-combobox>
            <v-alert v-if="custSimilar" type="warning" variant="tonal" density="compact" class="mt-2 text-caption">可能重複：{{ custSimilar }}</v-alert>
          </v-col>
          <v-col cols="12" sm="4"><v-combobox v-model="nf.agency" :items="agencyNames" label="旅行社" placeholder="打字搜尋或輸入新名" prepend-inner-icon="mdi-domain"></v-combobox></v-col>
          <v-col cols="12" sm="4"><v-combobox v-model="nf.contact" :items="newContacts" label="訂單業務（窗口）" :disabled="!nf.agency" prepend-inner-icon="mdi-account-tie-outline"></v-combobox></v-col>
        </v-row>
        <v-divider class="my-6"></v-divider>
        <v-row dense>
          <v-col cols="12" sm="4"><date-field v-model="nf.depart_date" label="出發日期"></date-field></v-col>
          <v-col cols="12" sm="4"><v-text-field v-model="nf.destination" label="目的地" placeholder="如：北海道"></v-text-field></v-col>
          <v-col cols="12" sm="4"><v-text-field v-model="nf.group_code" label="團號" placeholder="如：CI-0918A"></v-text-field></v-col>
        </v-row>
        <div class="text-caption font-weight-bold mt-6 mb-3">人數／客報／NET</div>
        <v-card variant="outlined" rounded="lg">
          <v-table density="compact">
            <thead><tr><th>類型</th><th class="text-right">人數</th><th class="text-right">客報</th><th class="text-right">NET</th></tr></thead>
            <tbody>
              <tr v-for="g in groupDefs" :key="g.key">
                <td style="font-weight:600; width:104px;">{{ g.label }}</td>
                <td v-for="i in [0,1,2]" :key="i" class="py-2">
                  <v-text-field v-model.number="nf[g.key][i]" type="number" density="compact" hide-details reverse></v-text-field>
                </td>
              </tr>
            </tbody>
          </v-table>
        </v-card>
        <v-row dense class="mt-4">
          <v-col cols="12" sm="7"><v-select v-model="nf.status" :items="statusList" label="狀態"></v-select></v-col>
          <v-col cols="12" sm="5"><v-select v-model="nf.workflow" :items="wfNames" label="作業流程"></v-select></v-col>
          <v-col cols="12"><v-textarea v-model="nf.notes" label="備註" rows="2" placeholder="房型、座位、付款約定…"></v-textarea></v-col>
        </v-row>
      </v-card-text>
      <v-divider></v-divider>
      <v-card-actions class="pa-4" style="background:#FAFBFC;">
        <span class="text-caption text-medium-emphasis">{{ canCreate ? '訂單編號由系統自動產生（TTR{yy}-0001 格式）' : '請填客人、旅行社與出發日期' }}</span>
        <v-spacer></v-spacer>
        <v-btn variant="text" @click="newOpen = false">取消</v-btn>
        <v-btn color="primary" variant="flat" :disabled="!canCreate" @click="createOrder">建立訂單</v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>

  <!-- ===== 作業流程管理 ===== -->
  <v-dialog v-model="wfOpen" max-width="460">
    <v-card rounded="lg">
      <v-toolbar color="primary" density="comfortable">
        <v-toolbar-title style="font-size:15.5px; font-weight:700;">作業流程管理</v-toolbar-title>
        <v-btn icon="mdi-close" variant="text" @click="wfOpen = false"></v-btn>
      </v-toolbar>
      <v-card-text>
        <v-list density="comfortable" class="py-0">
          <v-list-item v-for="w in wf" :key="w.id" rounded="lg">
            <template #prepend><v-icon color="grey-lighten-1">mdi-drag-horizontal-variant</v-icon></template>
            <v-text-field v-if="wfEditId === w.id" v-model="wfEditName" autofocus density="compact" hide-details @keydown.enter="saveWf"></v-text-field>
            <v-list-item-title v-else class="ml-2">{{ w.name }}</v-list-item-title>
            <template #append>
              <template v-if="wfEditId === w.id">
                <v-btn size="small" color="primary" class="mr-1" @click="saveWf">儲存</v-btn>
                <v-btn size="small" variant="text" @click="wfEditId = null">取消</v-btn>
              </template>
              <template v-else>
                <span class="text-caption text-medium-emphasis mr-2">{{ wfUsage(w.name) }} 筆</span>
                <v-btn icon="mdi-pencil-outline" size="x-small" variant="text" @click="startWfEdit(w)"></v-btn>
                <v-btn icon="mdi-trash-can-outline" size="x-small" variant="text" color="error" @click="removeWf(w)"></v-btn>
              </template>
            </template>
          </v-list-item>
        </v-list>
        <div class="d-flex ga-2 mt-3">
          <v-text-field v-model="wfNew" placeholder="新增作業流程名稱" density="compact" @keydown.enter="addWf"></v-text-field>
          <v-btn color="primary" height="40" :disabled="!wfNew.trim()" @click="addWf">新增</v-btn>
        </div>
        <div class="text-caption text-medium-emphasis mt-3">使用中的流程無法刪除（後端回 409）。</div>
      </v-card-text>
    </v-card>
  </v-dialog>

  <v-snackbar v-model="snack.show" :color="snack.color" location="bottom" timeout="2200">
    <v-icon class="mr-2">{{ snack.icon }}</v-icon>{{ snack.text }}
  </v-snackbar>
</v-app>`;

  const AppDef = {
    template: TPL,
    components: { 'date-field': DateField, 'date-range-field': DateRangeField },
    data() {
      return {
        STATUS, statusList: STATUS_LIST,
        settlement: false, showNotesProp: false, density: 'compact',
        screen: 'master',
        orders: seedOrders(),
        customers: ['陳美玲', '陳美琳', '陳玫玲', '林建豪', '王雅婷', '黃志明'],
        agencies: [
          { id: 1, name: '雄獅旅遊', contacts: [{ id: 11, name: '小林 Lin' }, { id: 12, name: '阿美 May' }] },
          { id: 2, name: '可樂旅遊', contacts: [{ id: 21, name: 'Kevin 柯' }, { id: 22, name: '小婷' }] },
          { id: 3, name: '東南旅遊', contacts: [{ id: 31, name: '阿德' }] },
          { id: 4, name: '易遊網', contacts: [{ id: 41, name: 'Wendy' }, { id: 42, name: '小柯' }] },
        ],
        wf: [{ id: 1, name: '未指定' }, { id: 2, name: '待報名' }, { id: 3, name: '待開票' }, { id: 4, name: '已開票' }, { id: 5, name: '已完成' }, { id: 6, name: '待處理' }],
        seq: 161,
        q: '', from: '', to: '', agency: null, statuses: [], hideCancelled: false,
        sortBy: 'depart_date', sortDir: 'asc',
        detailId: null, detailOpen: false, newOpen: false, wfOpen: false,
        extraKind: 'fee', extraName: '', extraAmount: '',
        nf: { customer: null, agency: null, contact: null, depart_date: '2026-09-18', destination: '', group_code: '', status: '詢價中', workflow: '未指定', notes: '', adult: [2, 0, 0], no_bed: [0, 0, 0], infant: [0, 0, 0] },
        agencyQuery: '', agencyNew: '', selectedAgencyId: 1, agencyEditId: null, agencyEditName: '',
        contactQuery: '', contactNew: '', contactEditId: null, contactEditName: '',
        wfNew: '', wfEditId: null, wfEditName: '',
        loginEmail: 'admin@example.com', loginPw: 'password', remember: true, pwShown: false,
        userName: '王小明',
        groupDefs: [{ key: 'adult', label: '大人' }, { key: 'no_bed', label: '不佔床' }, { key: 'infant', label: '嬰兒' }],
        snack: { show: false, text: '', color: 'grey-darken-4', icon: 'mdi-check-circle-outline' },
      };
    },
    computed: {
      showNotes() { return this.showNotesProp && !this.settlement; },
      agencyNames() { return this.agencies.map((a) => a.name); },
      customerNames() { return this.customers; },
      wfNames() { return this.wf.map((w) => w.name); },
      headers() {
        const h = [
          { title: '出發日', key: 'depart_date', w: 88 },
          { title: '訂單／客人', key: 'order_no', w: 128 },
          { title: '行程／團號', key: 'destination', w: 0 },
          { title: '旅行社／窗口', key: 'agency', w: 0, sortable: false },
          { title: '狀態', key: 'status', w: 96 },
          { title: '流程', key: 'workflow', w: 76, sortable: false },
          { title: '應收', key: 'receivable', w: 84, align: 'right', sortable: false, money: true },
          { title: '應付', key: 'payable', w: 84, align: 'right', sortable: false, money: true },
        ];
        if (this.settlement) h.push({ title: '已收', key: 'paid', w: 78, align: 'right', sortable: false, money: true }, { title: '未收尾款', key: 'unpaid', w: 88, align: 'right', sortable: false, money: true });
        h.push({ title: '利潤', key: 'profit', w: 90, align: 'right', sortable: false, money: true });
        if (this.showNotes) h.push({ title: '備註', key: 'notes', w: 0, sortable: false });
        return h;
      },
      filtered() {
        let list = this.orders.slice();
        const q = (this.q || '').trim();
        if (q) list = list.filter((o) => [o.order_no, o.group_code, o.customer, o.depart_date].join(' ').includes(q));
        if (this.statuses.length) list = list.filter((o) => this.statuses.includes(o.status));
        if (this.agency) list = list.filter((o) => o.agency === this.agency);
        if (this.from) list = list.filter((o) => o.depart_date >= this.from);
        if (this.to) list = list.filter((o) => o.depart_date <= this.to);
        if (this.hideCancelled) list = list.filter((o) => !o.cancelled);
        const dir = this.sortDir === 'asc' ? 1 : -1;
        const key = this.sortBy;
        return list.sort((a, b) => String(a[key]).localeCompare(String(b[key])) * dir);
      },
      totals() {
        return this.filtered.reduce((acc, o) => {
          const c = this.calc(o);
          acc.r += c.receivable; acc.p += c.payable; acc.pr += c.profit;
          acc.paid += this.paidOf(o);
          return acc;
        }, { r: 0, p: 0, pr: 0, paid: 0 });
      },
      detail() { return this.orders.find((o) => o.id === this.detailId) || null; },
      detailContacts() {
        if (!this.detail) return [];
        const a = this.agencies.find((x) => x.name === this.detail.agency);
        const names = a ? a.contacts.map((c) => c.name) : [];
        if (this.detail.contact && !names.includes(this.detail.contact)) names.unshift(this.detail.contact);
        return names.length ? names : ['未指定'];
      },
      newContacts() {
        const a = this.agencies.find((x) => x.name === this.nf.agency);
        return a ? a.contacts.map((c) => c.name) : [];
      },
      nextOrderNo() { return 'TTR26-0' + this.seq; },
      canCreate() { return !!(this.nf.customer && this.nf.agency && this.nf.depart_date); },
      custSimilar() {
        const t = (this.nf.customer || '').trim();
        if (!t) return '';
        const hit = this.customers.filter((n) => n !== t && n.slice(0, 1) === t.slice(0, 1));
        return hit.length ? hit.slice(0, 3).join('、') : '';
      },
      agencySimilar() {
        const t = this.agencyNew.trim();
        if (!t) return '';
        const hit = this.agencies.filter((a) => a.name.includes(t) || t.includes(a.name.slice(0, 2)));
        return hit.length ? hit.slice(0, 3).map((a) => a.name).join('、') : '';
      },
      agencyList() {
        const t = this.agencyQuery.trim();
        return t ? this.agencies.filter((a) => a.name.includes(t)) : this.agencies;
      },
      selectedAgency() { return this.agencies.find((a) => a.id === this.selectedAgencyId) || this.agencies[0] || { name: '—', contacts: [] }; },
      contactList() {
        const t = this.contactQuery.trim();
        const cs = this.selectedAgency.contacts || [];
        return t ? cs.filter((c) => c.name.includes(t)) : cs;
      },
    },
    watch: {
      // 旅行社改了，窗口必須重設（後端 agency_contact_id 必須隸屬該 agency）
      'detail.agency'(next, prev) {
        if (!this.detail || prev === undefined || next === prev) return;
        const a = this.agencies.find((x) => x.name === next);
        this.detail.contact = a && a.contacts.length ? a.contacts[0].name : '';
      },
      'nf.agency'(next, prev) {
        if (prev === undefined || next === prev) return;
        this.nf.contact = null;
      },
    },
    methods: {
      fmt, signed,
      // status 為自由字串（舊資料匯入可能出現清單外的值），不認識的值給一組中性色
      statusMeta(s) { return STATUS[s] || { bg: '#EEF1F5', fg: '#475569' }; },
      calc(o) {
        let sell = 0, net = 0;
        [o.adult, o.no_bed, o.infant].forEach(([q, s, n]) => { sell += (q || 0) * (s || 0); net += (q || 0) * (n || 0); });
        const fee = (o.extras || []).filter((e) => e.kind === 'fee').reduce((s, e) => s + Number(e.amount || 0), 0);
        const cost = (o.extras || []).filter((e) => e.kind === 'cost').reduce((s, e) => s + Number(e.amount || 0), 0);
        const receivable = sell + fee;
        // 後端 OrderCalculator：應付旅行社 = 三型 NET + fee（cost 不計入應付，只扣利潤）
        const payable = net + fee;
        return { receivable, payable, profit: o.cancelled ? 0 : sell - net - cost };
      },
      paidOf(o) { return Math.round(this.calc(o).receivable * paidRatio(o.status)); },
      unpaidInk(o) { return o.cancelled ? '#94A3B8' : (this.calc(o).receivable - this.paidOf(o) > 0 ? '#C2410C' : '#0F766E'); },
      profitInk(o) { const p = this.calc(o).profit; return o.cancelled ? '#94A3B8' : p > 0 ? '#15803D' : p < 0 ? '#C0392B' : '#3A4453'; },
      inkStyle(o) { return o.cancelled ? 'color:#94A3B8;' : ''; },
      moneyStyle(o, left, right) {
        return 'text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; background:' + (o.cancelled ? '#F2F3F5' : '#FCFCFD') +
          (left ? '; border-left:1px solid #E3E7EC' : '') + (right ? '; border-right:1px solid #E3E7EC' : '') +
          (o.cancelled ? '; color:#94A3B8' : '');
      },
      thStyle(h) {
        return (h.w ? 'width:' + h.w + 'px;' : '') + 'white-space:nowrap; font-size:11.5px; color:#667085;' +
          (h.align ? 'text-align:' + h.align + ';' : '') + (h.money ? 'background:#F3F4F7 !important;' : '') +
          (h.sortable === false ? '' : 'cursor:pointer; user-select:none;');
      },
      sort(key) {
        if (this.sortBy === key) this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
        else { this.sortBy = key; this.sortDir = 'asc'; }
      },
      toast(text, color, icon) {
        this.snack = { show: true, text, color: color || 'grey-darken-4', icon: icon || 'mdi-check-circle-outline' };
      },
      clearFilters() {
        this.q = ''; this.from = ''; this.to = ''; this.agency = null; this.statuses = []; this.hideCancelled = false;
        this.toast('已清除篩選');
      },
      openDetail(o) { this.detailId = o.id; this.detailOpen = true; },
      saveDetail() { this.detailOpen = false; this.toast('已儲存訂單 ' + (this.detail ? this.detail.order_no : '')); },
      toggleCancel(o) {
        o.cancelled = !o.cancelled;
        this.toast(o.cancelled ? '已取消訂單 ' + o.order_no : '已復原訂單 ' + o.order_no, o.cancelled ? 'warning' : 'success',
          o.cancelled ? 'mdi-close-circle-outline' : 'mdi-restore');
      },
      removeExtra(e) { this.detail.extras = this.detail.extras.filter((x) => x !== e); },
      addExtra() {
        if (!this.extraName.trim() || !this.extraAmount) return;
        this.detail.extras.push({ id: Date.now(), kind: this.extraKind, name: this.extraName.trim(), amount: Number(this.extraAmount) });
        this.extraName = ''; this.extraAmount = '';
      },
      openNew() { this.newOpen = true; },
      createOrder() {
        const nf = this.nf;
        this.orders.unshift({
          id: Date.now(), order_no: this.nextOrderNo, depart_date: nf.depart_date, customer: nf.customer,
          agency: nf.agency, contact: nf.contact || '未指定', group_code: nf.group_code, destination: nf.destination,
          status: nf.status, workflow: nf.workflow, adult: nf.adult.slice(), no_bed: nf.no_bed.slice(), infant: nf.infant.slice(),
          extras: [], cancelled: false, notes: nf.notes,
        });
        if (nf.customer && !this.customers.includes(nf.customer)) this.customers.push(nf.customer);
        if (nf.agency && !this.agencyNames.includes(nf.agency)) this.agencies.push({ id: Date.now(), name: nf.agency, contacts: [] });
        this.toast('已建立訂單 ' + this.nextOrderNo);
        this.seq += 4;
        this.newOpen = false;
        this.nf = { customer: null, agency: null, contact: null, depart_date: '2026-09-18', destination: '', group_code: '', status: '詢價中', workflow: '未指定', notes: '', adult: [2, 0, 0], no_bed: [0, 0, 0], infant: [0, 0, 0] };
      },
      ordersOf(name) { return this.orders.filter((o) => o.agency === name).length; },
      ordersOfContact(name) { return this.orders.filter((o) => o.contact === name).length; },
      addAgency() {
        const n = this.agencyNew.trim(); if (!n) return;
        const a = { id: Date.now(), name: n, contacts: [] };
        this.agencies.push(a); this.selectedAgencyId = a.id; this.agencyNew = '';
        this.toast('已新增旅行社 ' + n);
      },
      startAgencyEdit(a) { this.agencyEditId = a.id; this.agencyEditName = a.name; },
      saveAgency() {
        const a = this.agencies.find((x) => x.id === this.agencyEditId);
        if (a && this.agencyEditName.trim()) { a.name = this.agencyEditName.trim(); this.toast('已更新名稱'); }
        this.agencyEditId = null;
      },
      removeAgency(a) {
        if (this.ordersOf(a.name)) { this.toast('有訂單使用中，無法刪除', 'error', 'mdi-alert-outline'); return; }
        this.agencies = this.agencies.filter((x) => x.id !== a.id);
        this.toast('已刪除 ' + a.name);
      },
      addContact() {
        const n = this.contactNew.trim(); if (!n) return;
        this.selectedAgency.contacts.push({ id: Date.now(), name: n });
        this.contactNew = ''; this.toast('已新增窗口 ' + n);
      },
      startContactEdit(c) { this.contactEditId = c.id; this.contactEditName = c.name; },
      saveContact() {
        const c = (this.selectedAgency.contacts || []).find((x) => x.id === this.contactEditId);
        if (c && this.contactEditName.trim()) { c.name = this.contactEditName.trim(); this.toast('已更新名稱'); }
        this.contactEditId = null;
      },
      removeContact(c) {
        this.selectedAgency.contacts = this.selectedAgency.contacts.filter((x) => x.id !== c.id);
        this.toast('已刪除 ' + c.name);
      },
      wfUsage(name) { return this.orders.filter((o) => o.workflow === name).length; },
      addWf() {
        const n = this.wfNew.trim(); if (!n) return;
        this.wf.push({ id: Date.now(), name: n }); this.wfNew = ''; this.toast('已新增流程 ' + n);
      },
      startWfEdit(w) { this.wfEditId = w.id; this.wfEditName = w.name; },
      saveWf() {
        const w = this.wf.find((x) => x.id === this.wfEditId);
        if (w && this.wfEditName.trim()) { w.name = this.wfEditName.trim(); this.toast('已更新名稱'); }
        this.wfEditId = null;
      },
      removeWf(w) {
        if (this.wfUsage(w.name)) { this.toast('使用中的流程無法刪除（409）', 'error', 'mdi-alert-outline'); return; }
        this.wf = this.wf.filter((x) => x.id !== w.id); this.toast('已刪除 ' + w.name);
      },
      login() { this.screen = 'master'; this.toast('登入成功'); },
      logout() { this.screen = 'login'; this.detailOpen = false; this.newOpen = false; this.wfOpen = false; this.toast('已登出'); },
    },
  };

  const VCFG = {
    theme: {
      defaultTheme: 'light',
      themes: {
        light: {
          colors: {
            primary: '#4F46E5', secondary: '#312E81', error: '#C0392B',
            success: '#15803D', warning: '#B45309', info: '#0369A1',
            background: '#F5F6F8', surface: '#FFFFFF',
          },
        },
      },
    },
    defaults: {
      VTextField: { variant: 'outlined', density: 'comfortable', hideDetails: 'auto' },
      VTextarea: { variant: 'outlined', density: 'comfortable', hideDetails: 'auto' },
      VSelect: { variant: 'outlined', density: 'comfortable', hideDetails: 'auto' },
      VCombobox: { variant: 'outlined', density: 'comfortable', hideDetails: 'auto' },
      VBtn: { variant: 'flat' },
      VCard: { flat: true },
    },
  };

  class VuetifyOrderApp extends HTMLElement {
    static get observedAttributes() { return ['settlement-columns', 'notes-column', 'row-density']; }
    connectedCallback() {
      if (this._mounted) { this._sync(); return; }
      this._mounted = true;
      this.style.display = 'block';
      this.style.minHeight = '100vh';
      ready().then(() => {
        const host = document.createElement('div');
        this.appendChild(host);
        const app = window.Vue.createApp(AppDef);
        app.config.errorHandler = (e) => console.error('[vuetify-order-app]', e);
        app.use(window.Vuetify.createVuetify(VCFG));
        try { this._vm = app.mount(host); } catch (e) { console.error('[vuetify-order-app] mount failed', e); throw e; }
        this._sync();
      });
    }
    attributeChangedCallback() { this._sync(); }
    _sync() {
      if (!this._vm) return;
      const b = (v) => v === 'true' || v === '' || v === '1';
      this._vm.settlement = b(this.getAttribute('settlement-columns'));
      this._vm.showNotesProp = b(this.getAttribute('notes-column'));
      this._vm.density = this.getAttribute('row-density') === 'comfortable' ? 'comfortable' : 'compact';
    }
  }
  if (!customElements.get('vuetify-order-app')) customElements.define('vuetify-order-app', VuetifyOrderApp);
})();
