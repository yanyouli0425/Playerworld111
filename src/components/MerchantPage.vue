<script setup>
import GlassIconButton from './GlassIconButton.vue'
import { computed, ref } from 'vue'

const tiers = ['经济型', '标准型', '舒适型', '高端型', '尊享型']
const selected = ref('')
const merchant = ref(null)
const merchants = [
  { name: '星序电竞', tier: '经济型', cover: 'one', caption: '轻松组队 · 快乐开局' },
  { name: '同行电竞', tier: '标准型', cover: 'two', caption: '发现适合你的伙伴' },
  { name: '云间电竞', tier: '舒适型', cover: 'three', caption: '一起玩得更尽兴' },
  { name: '远航电竞', tier: '高端型', cover: 'four', caption: '每一场都值得期待' },
  { name: '启程电竞', tier: '尊享型', cover: 'five', caption: '为热爱一起出发' },
  { name: '寻光电竞', tier: '标准型', cover: 'six', caption: '从这里开始组队' },
]
const visible = computed(() => selected.value ? merchants.filter(m => m.tier === selected.value) : merchants)
function selectTier(tier) { selected.value = selected.value === tier ? '' : tier }
</script>

<template>
  <div class="merchant-page">
    <template v-if="!merchant">
      <header class="page-header"><h1>商家</h1></header>
      <div class="tiers" role="group" aria-label="商家类型筛选">
        <button v-for="tier in tiers" :key="tier" type="button" :class="{ chosen: selected === tier }" :aria-pressed="selected === tier" @click="selectTier(tier)">{{ tier }}</button>
      </div>
      <p class="demo-note">以下为示例商家</p>
      <div class="merchant-list">
        <button v-for="item in visible" :key="item.name" class="merchant-row" type="button" @click="merchant = item">
          <span class="cover" :class="item.cover" aria-label="示例商家封面"><span class="cover-mark">PLAY<br>TOGETHER</span><span class="cover-foot">商家封面示例</span></span>
          <span class="merchant-info"><strong>{{ item.name }}</strong><span class="tier-label">{{ item.tier }}</span><span class="caption">{{ item.caption }}</span></span>
          <span class="arrow" aria-hidden="true">›</span>
        </button>
      </div>
    </template>
    <template v-else>
      <header class="page-header detail-title"><GlassIconButton aria-label="返回商家列表" @click="merchant = null" /><h1>{{ merchant.name }}</h1></header>
      <div class="shop-detail"><span class="detail-tier">{{ merchant.tier }}</span><h2>{{ merchant.name }}</h2><p>这是演示商家，店铺详情尚未接入。</p><button type="button" @click="merchant = null">返回商家列表</button></div>
    </template>
  </div>
</template>

<style scoped>
.tiers { display:flex; gap:4px; width:100%; padding:4px; border-radius:15px; background:#e9edf5; }
.tiers button { flex:1; min-width:0; padding:9px 0; border:0; border-radius:11px; background:transparent; color:#657189; font-size:clamp(10px,3vw,12px); white-space:nowrap; }
.tiers button.chosen { background:#fff; color:#2864dc; font-weight:600; box-shadow:0 2px 8px #293b5014; }
.demo-note { margin:13px 2px 4px; font-size:11px; color:#929bad; }
.merchant-list { display:flex; flex-direction:column; }
.merchant-row { display:flex; align-items:center; gap:13px; width:100%; min-height:120px; padding:10px 0; text-align:left; color:inherit; border:0; border-bottom:1px solid #e5e9f1; background:transparent; }
.cover { width:112px; height:94px; flex:none; display:flex; flex-direction:column; justify-content:space-between; overflow:hidden; padding:13px; border-radius:14px; color:white; background:#6077ad; }
.cover.one { background:linear-gradient(145deg,#354f79,#839bc7); }.cover.two { background:linear-gradient(145deg,#6b5a8a,#b4a3d4); }.cover.three { background:linear-gradient(145deg,#438394,#94c8cf); }.cover.four { background:linear-gradient(145deg,#625e73,#b4aabf); }.cover.five { background:linear-gradient(145deg,#9b7865,#dfbca0); }.cover.six { background:linear-gradient(145deg,#627da0,#b0c5d7); }
.cover-mark { font-size:14px; line-height:1.03; letter-spacing:.07em; font-weight:800; }.cover-foot { font-size:9px; opacity:.8; }
.merchant-info { display:flex; flex:1; min-width:0; flex-direction:column; align-items:flex-start; gap:7px; }.merchant-info strong { font-size:16px; }.tier-label,.detail-tier { font-size:11px; color:#4e6da9; background:#e8eefb; padding:3px 7px; border-radius:6px; }.caption { color:#8792a5; font-size:12px; }.arrow { color:#a0aabe; font-size:25px; }
.detail-title { justify-content:flex-start; gap:12px; }.detail-title h1 { font-size:21px; }.back { border:0; background:#fff9; color:#17233b; border-radius:50%; width:40px; height:40px; font-size:28px; }.shop-detail { padding:24px; border-radius:20px; background:#fff; }.shop-detail h2 { font-size:20px; margin:16px 0 8px; }.shop-detail p { color:#7d899d; font-size:14px; }.shop-detail button { margin-top:10px; border:0; border-radius:12px; padding:10px 14px; color:#2864dc; background:#edf2ff; }
@media(max-width:350px){.cover{width:92px}.merchant-row{gap:9px}}
</style>
