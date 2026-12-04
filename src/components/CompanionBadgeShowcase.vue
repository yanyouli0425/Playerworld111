<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from 'vue'
import { createElement } from 'react'
import { createRoot } from 'react-dom/client'
import CompanionBadges from './ui/companion-badges'
const props = defineProps({ players: Array, responders: Array, selected: Array, game: String, level: String, active: { type: Boolean, default: true } })
const emit = defineEmits(['toggle'])
const host = ref(null)
let root
function render() {
  root?.render(createElement(CompanionBadges, { players: props.players, responders: props.responders || [], selected: [...props.selected], game: props.game, level: props.level, active: props.active, onToggle: player => emit('toggle', player) }))
}
onMounted(() => { root = createRoot(host.value); render() })
watch(() => [props.players, props.responders, props.selected, props.game, props.level, props.active], render, { deep: true })
onBeforeUnmount(() => root?.unmount())
</script>
<template><div ref="host" class="react-badge-host" /></template>
<style scoped>.react-badge-host { display:flex; flex:1; min-height:0; }</style>
