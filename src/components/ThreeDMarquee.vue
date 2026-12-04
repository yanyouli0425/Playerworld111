<script setup>
import { ref, onMounted, onUnmounted } from 'vue'

import { companions as testimonials } from '../data/companions.js'

const paused = ref(null)
const failedImages = ref(new Set())
const scene = ref(null)
const scale = ref(0.5)
const columnHeight = ref(1000)
let resizeObserver
onMounted(() => {
  resizeObserver = new ResizeObserver(([entry]) => {
    // Enlarge the individual cards to match the reference. The outer viewport
    // intentionally clips passing cards at its edges, as in the original demo.
    scale.value = Math.min(1.3, entry.contentRect.width / 630)
    // Rotating the plane moves each column's upper and lower edges vertically.
    // Overscan the columns so the scene, rather than a tilted column edge,
    // controls where cards enter and leave the visible area.
    const overscan = entry.contentRect.width * 0.8 + 160
    columnHeight.value = (entry.contentRect.height + overscan) / Math.max(scale.value, 0.01)
  })
  if (scene.value) resizeObserver.observe(scene.value)
})
onUnmounted(() => resizeObserver?.disconnect())
function pause(event, index) {
  if (event.pointerType !== 'mouse') {
    paused.value = index
    event.currentTarget.setPointerCapture(event.pointerId)
  }
}
function resume(index) { if (paused.value === index) paused.value = null }
function imageError(url) { failedImages.value = new Set([...failedImages.value, url]) }
</script>

<template>
  <div ref="scene" class="marquee-scene" :style="{ '--scene-scale': scale, '--column-height': `${columnHeight}px` }" aria-label="3D 跑马灯，模板示例内容">
    <div class="marquee-scale">
    <div class="marquee-plane">
      <div v-for="index in 6" :key="index" class="marquee-column" :class="{ reverse: index % 2 === 0, paused: paused === index }" @pointerdown="pause($event, index)" @pointerup="resume(index)" @pointercancel="resume(index)" @lostpointercapture="resume(index)">
        <div v-for="repeat in 3" :key="repeat" class="marquee-group" :aria-hidden="repeat > 1 ? 'true' : undefined">
          <article v-for="person in testimonials" :key="person.name" class="testimonial-card">
            <div class="testimonial-header">
              <span class="avatar"><img v-if="!failedImages.has(person.img)" :src="person.img" :alt="person.name" @error="imageError(person.img)"><span v-else>{{ person.name[0] }}</span></span>
              <div class="identity"><div class="name-row"><span class="name">{{ person.name }}</span><span class="level">{{ person.level }}</span></div><div class="username">@{{ person.shop }}</div></div>
            </div>
            <p class="body">{{ person.body }}</p>
          </article>
        </div>
      </div>
    </div>
    </div>
    <div class="fade fade-top" aria-hidden="true"></div><div class="fade fade-bottom" aria-hidden="true"></div>
  </div>
</template>

<style scoped>
.marquee-scene { --marquee-duration:40s; --marquee-gap:1rem; --marquee-height: min(384px, max(180px, calc(100dvh - 350px))); position:relative; display:flex; align-items:center; justify-content:center; height:var(--marquee-height, 384px); width:calc(100% + 32px); margin-inline:-16px; margin-top:calc(-14px - env(safe-area-inset-top)); overflow:hidden; background:transparent; }
.marquee-scale { display:flex; align-items:center; justify-content:center; transform:scale(var(--scene-scale)); perspective:1200px; }
.marquee-plane { position:relative; display:flex; flex-direction:row; align-items:center; gap:16px; transform:rotateX(20deg) rotateY(-10deg) rotateZ(20deg); }
.marquee-column { display:flex; flex-direction:column; flex-shrink:0; overflow:hidden; padding:8px; gap:var(--marquee-gap); height:var(--column-height); touch-action:pan-y; }
.marquee-group { display:flex; flex-direction:column; flex-shrink:0; justify-content:space-around; gap:var(--marquee-gap); animation:marquee-vertical var(--marquee-duration) linear infinite; }
.marquee-column.reverse .marquee-group { animation-direction:reverse; }
.marquee-column.paused .marquee-group { animation-play-state:paused; }
@media (hover:hover) { .marquee-column:hover .marquee-group { animation-play-state:paused; } }
.testimonial-card { width:200px; flex-shrink:0; box-sizing:border-box; overflow:hidden; border:1px solid #e5e7eb; border-radius:8px; background:#fff; color:#111827; box-shadow:0 1px 2px #0000000d; padding:14px 16px; }
.testimonial-header { display:flex; align-items:center; gap:10px; }
.avatar { display:grid; place-items:center; width:36px; height:36px; flex:none; overflow:hidden; border-radius:50%; background:#f1f3f5; color:#64748b; font-size:14px; }
.avatar img { width:100%; height:100%; object-fit:cover; }
.identity { display:flex; flex:1; min-width:0; flex-direction:column; }.name-row { display:flex; align-items:center; justify-content:space-between; gap:6px; }.name { min-width:0; font-size:14px; line-height:20px; font-weight:500; overflow-wrap:anywhere; }.level { flex:none; color:#64748b; font-size:11px; font-weight:600; line-height:20px; }.username { color:#6b7280; font-size:12px; line-height:16px; font-weight:500; overflow-wrap:anywhere; }.body { margin:12px 0 0; font-size:14px; line-height:20px; color:#374151; overflow-wrap:anywhere; }
.fade { position:absolute; pointer-events:none; z-index:1; height:12px; }.fade-top { inset:0 0 auto; background:linear-gradient(to bottom,#f4f6fb,transparent); }.fade-bottom { inset:auto 0 0; background:linear-gradient(to top,#f4f6fb,transparent); }
@keyframes marquee-vertical { from { transform:translateY(0); } to { transform:translateY(calc(-100% - var(--marquee-gap))); } }
@media (prefers-reduced-motion:reduce) { .marquee-group { animation:none; } }
</style>
