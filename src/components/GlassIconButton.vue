<script setup>
import { ref } from 'vue'
import { useGlass } from '../../vendor/glassy-liquid/src/vue/index.ts'

defineProps({ icon: { type: String, default: 'back' } })
const button = ref(null)
useGlass(button, { radius: 'circle', material: 'regular', appearance: 'light', blur: 2, refraction: 8, bezel: 7, specular: .85, dispersion: .015 })
</script>

<template>
  <button ref="button" type="button" class="glass-icon-button">
    <svg viewBox="0 0 24 24" aria-hidden="true">
      <template v-if="icon === 'search'"><circle cx="10.8" cy="10.8" r="6.6"/><path d="m16 16 4.2 4.2"/></template>
      <path v-else d="m14.5 5-7 7 7 7"/>
    </svg>
  </button>
</template>

<style scoped>
.glass-icon-button { position:relative; display:inline-grid; place-items:center; flex:none; width:44px; height:44px; padding:0; border:0; border-radius:50%; background:transparent; color:#243550; touch-action:manipulation; }
svg { position:relative; width:22px; height:22px; fill:none; stroke:currentColor; stroke-width:1.7; stroke-linecap:round; stroke-linejoin:round; pointer-events:none; }
</style>
