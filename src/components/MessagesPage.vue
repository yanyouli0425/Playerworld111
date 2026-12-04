<script setup>
import GlassIconButton from './GlassIconButton.vue'
import { ref } from 'vue'

const active = ref(null)
const messages = [
  { id: 'member', name: '会员助手', preview: '会员权益与福利通知', avatar: '会', kind: 'member' },
  { id: 'support', name: '平台客服', preview: '平台服务与异常通知', avatar: '服', kind: 'support' },
  { id: 'store1', name: '星序电竞', preview: '商家机器人发来一条消息', avatar: '星', kind: 'store' },
  { id: 'store2', name: '同行电竞', preview: '商家机器人发来一条消息', avatar: '同', kind: 'store alt' },
  { id: 'store3', name: '云间电竞', preview: '商家机器人发来一条消息', avatar: '云', kind: 'store third' },
]
</script>

<template>
  <div class="messages-page">
    <template v-if="!active">
      <header class="page-header"><h1>消息</h1></header>
      <p class="demo-note">以下消息仅为演示</p>
      <div class="message-list">
        <button v-for="item in messages" :key="item.id" class="message-row" type="button" @click="active = item">
          <span class="avatar" :class="item.kind" :aria-label="item.id.startsWith('store') ? '商家示例 logo' : '机器人头像'">{{ item.avatar }}</span>
          <span class="message-body"><span class="name-line"><strong>{{ item.name }}</strong><span v-if="item.id === 'member'" class="pin">置顶</span></span><span class="preview">{{ item.preview }}</span></span>
          <span class="arrow" aria-hidden="true">›</span>
        </button>
      </div>
    </template>
    <template v-else>
      <header class="page-header detail-title"><GlassIconButton aria-label="返回消息列表" @click="active = null" /><h1>{{ active.name }}</h1></header>
      <div v-if="active.id.startsWith('store')" class="conversation">
        <p class="demo-hint">机器人推送示例</p>
        <div class="bubble-row"><span class="avatar small" :class="active.kind">{{ active.avatar }}</span><div class="push-card"><span class="card-label">订单信息</span><strong>陪玩服务 · 示例订单</strong><p>服务状态：已完成</p><span class="card-foot">订单详情示意</span></div></div>
        <div class="bubble-row"><span class="avatar small" :class="active.kind">{{ active.avatar }}</span><div class="push-card"><span class="card-label">评价信息</span><strong>服务已完成，期待你的评价</strong><p>评价内容将在这里展示</p><span class="card-foot">评价信息示意</span></div></div>
      </div>
      <div v-else class="conversation"><p class="demo-hint">此处展示{{ active.name }}推送的消息</p></div>
    </template>
  </div>
</template>

<style scoped>
.demo-note { margin:4px 2px 8px; color:#929bad; font-size:11px; }.message-list { display:flex; flex-direction:column; }.message-row { display:flex; width:100%; min-height:78px; gap:12px; align-items:center; padding:12px 0; color:inherit; background:transparent; border:0; border-bottom:1px solid #e5e9f1; text-align:left; }.avatar { display:grid; place-items:center; flex:none; width:48px; height:48px; border-radius:16px; background:#d8e4ff; color:#4266ad; font-size:17px; font-weight:700; }.avatar.member { color:#946827; background:#f7e9cb; }.avatar.support { color:#4c76bd; background:#dce9fb; }.avatar.store { color:white; background:#596e9c; }.avatar.alt { background:#927eb5; }.avatar.third { background:#63949d; }.message-body { flex:1; min-width:0; display:flex; flex-direction:column; gap:7px; }.name-line { display:flex; align-items:center; gap:8px; }.name-line strong { font-size:15px; }.pin { color:#8b95a8; font-size:10px; border-radius:4px; padding:2px 5px; background:#e9edf3; }.preview { color:#8a95a7; font-size:13px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }.arrow { font-size:25px; color:#a0aabe; }.detail-title { justify-content:flex-start; gap:12px; }.detail-title h1 { font-size:21px; }.back { border:0; background:#fff9; color:#17233b; border-radius:50%; width:40px; height:40px; font-size:28px; }.conversation { padding-top:12px; }.demo-hint { color:#9ba4b3; text-align:center; font-size:12px; margin:12px 0 24px; }.bubble-row { display:flex; gap:10px; margin-bottom:18px; align-items:flex-start; }.avatar.small { width:36px; height:36px; border-radius:12px; font-size:13px; }.push-card { flex:1; min-width:0; padding:16px; border-radius:6px 17px 17px 17px; background:white; }.push-card strong { display:block; margin:9px 0; font-size:15px; }.push-card p { margin:0 0 14px; color:#78859a; font-size:13px; }.card-label { color:#5a7cb8; font-size:12px; }.card-foot { display:block; padding-top:10px; border-top:1px solid #edf0f5; color:#a1a9b7; font-size:11px; }
</style>
