<script setup>
import { ref } from 'vue'

// 展示交互流程的示例数据，不代表真实评审或投票结果。
const vote = ref(null)
const caseNumber = ref(1)
const timeline = [
  { label: '开始订单', time: '12-03 19:30' },
  { label: '暂停订单', time: '12-03 20:05' },
  { label: '继续订单', time: '12-03 20:12' },
  { label: '结束订单', time: '12-03 20:41' },
]
function chooseVote(choice) {
  vote.value = choice
  window.scrollTo({ top: 0, behavior: 'auto' })
}
function nextCase() {
  caseNumber.value += 1
  vote.value = null
  window.scrollTo({ top: 0, behavior: 'auto' })
}
</script>

<template>
  <section class="jury-page" aria-label="陪审团演示">
    <header class="jury-header">
      <div><h1>陪审团</h1><p>一起为真实评价把关</p></div>
      <span class="demo-badge">示例案例 · 第 {{ caseNumber }} 次演示</span>
    </header>

    <section v-if="vote" class="result-popover" aria-live="polite" aria-label="投票结果示意">
      <div class="result-heading"><strong>已参与投票</strong><span>投票结果示意</span></div>
      <div class="result-bar" aria-hidden="true"><span :style="{ width: vote === 'user' ? '65%' : '35%' }"></span></div>
      <div class="result-labels"><span>用户更有理 {{ vote === 'user' ? '65%' : '35%' }}</span><span>商家更有理 {{ vote === 'shop' ? '65%' : '35%' }}</span></div>
      <p>你的选择：{{ vote === 'user' ? '用户更有理，适合展示' : '商家更有理，不适合展示' }}</p>
      <p>投票形成建议，最终由平台复核决定。</p>
    </section>

    <div class="intro">
      <div class="intro-kicker"><span class="live-dot"></span> 评价评审中 <span>·</span> 演示</div>
      <h2>用户商家评评理</h2>
      <p>商家对这条评价提出异议，看看双方的说法。</p>
      <div class="intro-meta"><span>评价正常展示 · 评审中</span><span>截止时间示意</span></div>
    </div>

    <section class="jury-card case-card">
      <div class="objection"><span>商家提出的异议</span><strong>对评价内容有异议</strong></div>
      <div class="statement">
        <div class="statement-head"><div class="avatar consumer">用户</div><div><strong>用户评价</strong><small>12-03 · 演示评价</small></div><span class="rating" aria-label="一星评价">★<span>★★★★</span></span></div>
        <p>本次服务体验未达到预期，希望商家能够改进。</p>
      </div>
      <div class="statement reply">
        <div class="statement-head"><div class="avatar merchant">商家</div><div><strong>商家回复</strong><small>12-03 · 演示回复</small></div></div>
        <p>很抱歉给您带来不好的体验，我们希望结合服务过程进一步说明。</p>
      </div>
      <div class="shop-line">示例商家店铺 <span>评审中</span></div>
    </section>

    <section class="jury-card evidence-card">
      <h3>商家证据</h3><small>12-03 · 演示材料</small>
      <p>商家提供的服务说明和相关材料，将在此处展示，供评审参考。</p>
      <div class="attachment"><span class="attachment-icon">▧</span><span><strong>商家提供的证据</strong><small>示意材料</small></span></div>
    </section>

    <section class="jury-card order-card">
      <h3>订单信息</h3>
      <div class="order-row"><span>订单类型</span><strong>陪玩服务（演示）</strong></div>
      <div class="order-row"><span>订单状态</span><strong>已结单</strong></div>
      <h4>服务过程</h4>
      <ol class="timeline"><li v-for="item in timeline" :key="item.label"><span>{{ item.label }}</span><time>{{ item.time }}</time></li></ol>
      <h4>结单凭证</h4><div class="attachment"><span class="attachment-icon">▧</span><span><strong>结单凭证</strong><small>示意材料</small></span></div>
    </section>

    <div class="vote-actions" v-if="!vote">
      <button class="skip" type="button" @click="nextCase">跳过</button>
      <button class="vote-user" type="button" @click="chooseVote('user')">用户更有理<small>适合展示</small></button>
      <button class="vote-shop" type="button" @click="chooseVote('shop')">商家更有理<small>不适合展示</small></button>
    </div>
    <div class="vote-actions" v-else><button class="next" type="button" @click="nextCase">下一个任务</button></div>
  </section>
</template>

<style scoped>
.jury-page { color: #17233b; }
.jury-header { display:flex; align-items:center; justify-content:space-between; min-height:66px; margin-bottom: 17px; }
.jury-header h1 { margin:0; }
.jury-header p { margin: 4px 0 0; font-size:12px; color:#8491a5; }
.demo-badge { color:#74839d; background:#e8edf7; font-size:11px; border-radius:20px; padding:6px 9px; }
.intro { padding: 12px 2px 17px; }
.intro-kicker { color:#61718d; font-size:12px; display:flex; align-items:center; gap:6px; }
.live-dot { height:7px; width:7px; border-radius:50%; background:#ff9a48; }
.intro h2 { font-size:23px; margin:10px 0 6px; letter-spacing:-.03em; }
.intro p { color:#78859a; font-size:13px; margin:0; line-height:1.6; }
.intro-meta { display:flex; justify-content:space-between; gap:8px; color:#96a0b1; margin-top:14px; font-size:11px; }
.jury-card { background:#fff; border:1px solid rgba(255,255,255,.9); border-radius:20px; padding:18px; margin-bottom:10px; }
.objection { background:#fff7e8; padding:10px 12px; border-radius:12px; display:flex; flex-direction:column; gap:4px; color:#ad731e; font-size:12px; }
.objection strong { font-size:14px; }
.statement { padding-top:18px; } .statement.reply { border-top:1px solid #edf0f6; margin-top:17px; }
.statement-head { display:flex; align-items:center; gap:9px; font-size:14px; }
.statement-head > div:nth-child(2) { flex:1; }
small { display:block; color:#a0a9b8; font-size:11px; font-weight:400; margin-top:4px; }
.avatar { width:36px; height:36px; flex:none; display:grid; place-items:center; border-radius:12px; color:#fff; font-size:11px; font-weight:600; }
.consumer { background:#f29c58; } .merchant { background:#719ef0; }
.rating { color:#f8b432; font-size:12px; white-space:nowrap; } .rating span { color:#dfe4ec; }
.statement p,.evidence-card p { color:#414d61; font-size:14px; line-height:1.7; margin:12px 0 0; }
.shop-line { background:#f5f7fa; border-radius:10px; padding:10px 12px; margin-top:15px; font-size:12px; color:#8692a4; display:flex; justify-content:space-between; }
.shop-line span { color:#d79737; }
h3 { margin:0; font-size:17px; } h4 { font-size:13px; margin:20px 0 10px; }
.attachment { background:#f6f8fb; border-radius:12px; display:flex; align-items:center; gap:10px; padding:10px; margin-top:14px; color:#58667d; font-size:12px; }
.attachment-icon { display:grid; place-items:center; height:35px; width:35px; border-radius:9px; background:#e3ebfa; color:#6689cb; font-size:19px; }
.order-row { display:flex; justify-content:space-between; gap:12px; font-size:13px; padding-top:15px; color:#95a0b0; }.order-row strong { color:#46536b; font-weight:500; }
.timeline { list-style:none; padding:0 0 0 13px; margin:0 0 0 4px; border-left:1px solid #e3e8f1; }
.timeline li { position:relative; display:flex; justify-content:space-between; padding:0 0 13px; font-size:12px; color:#5e6b80; }
.timeline li:last-child { padding-bottom:0; }.timeline li:before { content:''; position:absolute; top:4px; left:-17px; height:7px; width:7px; background:#a5bde9; border-radius:50%; }
.timeline time { color:#a2abb9; }
.result-popover { border:1px solid rgba(255,255,255,.9); border-radius:18px; padding:15px; margin:0 0 10px; background:rgba(255,255,255,.88); box-shadow:0 8px 24px rgba(47,69,110,.09); backdrop-filter:blur(18px); }
.result-heading,.result-labels { display:flex; justify-content:space-between; gap:8px; font-size:12px; }.result-heading span { color:#9ba6b6; font-size:11px; }
.result-bar { height:7px; border-radius:8px; background:#8db7fd; overflow:hidden; margin:12px 0 7px; }.result-bar span { display:block; height:100%; background:#ff9852; }
.result-labels span:first-child { color:#e88743; }.result-labels span:last-child { color:#5b8fe1; }.result-popover p { color:#8591a3; font-size:11px; margin:8px 0 0; }
.vote-actions { position:sticky; bottom:calc(max(10px, env(safe-area-inset-bottom)) + 78px); z-index:2; display:flex; gap:7px; padding:8px; border-radius:18px; background:rgba(255,255,255,.90); box-shadow:0 5px 20px rgba(35,54,90,.12); backdrop-filter:blur(16px); }
.vote-actions button { min-height:44px; border:0; border-radius:12px; font-weight:600; }
.skip { background:#f2f4f8; color:#77849a; width:52px; font-size:12px; }.vote-user,.vote-shop { flex:1; color:#fff; font-size:13px; }.vote-user { background:#f69b5d; }.vote-shop { background:#76a8f5; }
.vote-actions small { color:rgba(255,255,255,.85); margin:2px 0 0; font-size:10px; }.next { width:100%; background:#638fe8; color:#fff; font-size:14px; }
</style>
