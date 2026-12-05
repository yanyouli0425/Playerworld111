<script setup>
import { ref } from 'vue'
import { GlassMenu, GlassMenuItem } from '../../vendor/glassy-liquid/src/vue/index.ts'
import { playerLevels } from '../data/playerLevels.js'
const props=defineProps({modelValue:{type:String,default:''},id:String,describedby:String})
const emit=defineEmits(['update:modelValue'])
const open=ref(false)
function select(value){emit('update:modelValue',value);open.value=false}
function escape(event){if(open.value){event.stopPropagation();event.preventDefault();open.value=false}}
</script>
<template>
  <GlassMenu v-model:open="open" class="glass-level-select" placement="top-start" @select="select" @keydown.esc.capture="escape">
    <button :id="id" slot="trigger" type="button" class="glass-level-trigger" :class="{ 'has-value':modelValue }" aria-label="选择陪玩级别（必填）" aria-haspopup="menu" :aria-expanded="open" :aria-describedby="describedby"><span>{{ modelValue || '请选择' }}</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg></button>
    <GlassMenuItem v-for="level in playerLevels" :key="level.number" :value="level.value" checkable :checked="modelValue===level.value" group="quick-levels" class="glass-level-option"><span class="glass-level-option-label"><img :src="level.badge" alt=""/><span>{{ level.value }}<small v-if="level.number===1"> · 最高</small><small v-else-if="level.number===8"> · 入门</small></span></span></GlassMenuItem>
  </GlassMenu>
</template>
<style>
.glass-level-select { display:block;flex:1 1 0;min-width:0;width:0;font-family:var(--product-font);--glass-menu-highlight:rgba(67,135,244,.08); }
.glass-level-trigger { display:flex;align-items:center;justify-content:space-between;gap:4px;width:100%;min-width:0;height:38px;padding:0 9px;border:1px solid #dce6f1;border-radius:11px;background:linear-gradient(145deg,#ffffffd9,#f2f6fbbf);color:#8591a5;font-family:var(--product-font);font-size:13px;line-height:1.4;box-shadow:inset 0 1px 0 #fff,inset 0 -1px 1px #8cacc40d;transition:box-shadow .2s,border-color .2s,background .2s; }
.glass-level-trigger>span { min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap; }.glass-level-trigger svg { flex:none;width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round;transition:transform .22s; }.glass-level-trigger[aria-expanded=true] svg { transform:rotate(180deg); }.glass-level-trigger.has-value { color:var(--brand-ink);font-weight:500; }
.glass-level-trigger:is(:hover,:focus-visible,[aria-expanded=true]) { outline:none;border-color:#96baf2;background:linear-gradient(135deg,#fff,#ecf4ffe6);box-shadow:0 0 0 3px #4387f414,0 3px 12px #3167a10d,inset 0 1px 1px #fff,inset 0 -1px 2px #4387f414; }
glass-menu.glass-level-select::part(panel) { font-family:var(--product-font); }.glass-level-option { position:relative;overflow:hidden;isolation:isolate;min-width:164px;min-height:40px;padding:8px 12px;border:1px solid transparent;border-radius:15px;font-family:var(--product-font);font-size:14px;font-weight:450;color:var(--brand-ink);transition:background .18s,border-color .18s,box-shadow .18s; }
.glass-level-option-label { position:relative;z-index:1;display:flex;align-items:center;gap:11px; }.glass-level-option-label img { width:21px;height:21px;object-fit:contain; }.glass-level-option-label>span { white-space:nowrap; }
.glass-level-option::before { content:'';position:absolute;inset:-40%;z-index:0;pointer-events:none;border-radius:50%;opacity:0;background:radial-gradient(ellipse at center,#ffffffdd 0%,#c3deff2b 32%,#ffffff00 49%,#b8d5fc55 51%,#ffffff00 54%);transform:scale(.3); }
.glass-level-option:is([data-highlighted],[checked],:active) { border-color:#ffffffc9;background:linear-gradient(135deg,#ffffffbb,#dcecff55);box-shadow:inset 0 1px 1px white,inset 0 -1px 1px #7fa7d133,0 2px 7px #20395808;color:var(--brand-blue-ink); }
.glass-level-option:is([data-highlighted],:active)::before { animation:glass-field-wave .55s ease-out both; }
@media(prefers-reduced-motion:reduce) { .glass-level-trigger,.glass-level-trigger svg,.glass-level-option { transition:none; }.glass-level-option:is([data-highlighted],:active)::before { animation:none;opacity:.35;transform:none; } }
@media(prefers-reduced-transparency:reduce),(prefers-contrast:more) { .glass-level-trigger,.glass-level-option:is([data-highlighted],[checked],:active) { background:#fff;border-color:#8ca7cb; }.glass-level-option::before { display:none; } }
</style>
