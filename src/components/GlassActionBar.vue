<script setup>
import { ref } from 'vue'
import { useGlass } from '../../vendor/glassy-liquid/src/vue/index.ts'
const bar = ref(null)
useGlass(bar, { radius: 20, appearance: 'light', material: 'regular', blur: 3, refraction: 10, bezel: 8, specular: .8, dispersion: .015 })
</script>

<template><div ref="bar" class="glass-action-bar"><slot /></div></template>

<style scoped>
.glass-action-bar { position:relative; border-radius:20px; }
</style>
