<template>
  <Transition name="withhold-float-fade">
    <button v-show="store.showFloatingBall" type="button"
      class="fixed right-10 bottom-10 z-[2000] flex size-14 cursor-pointer select-none items-center justify-center rounded-full border border-[#59A3FF]/30 bg-white shadow-[0_8px_24px_rgba(89,163,255,0.35)] transition hover:scale-105 hover:shadow-[0_10px_28px_rgba(89,163,255,0.45)]"
      aria-label="返回派单页" @click="store.navigateToDispatch()">
      <img :src="paidanImg" class="size-8 object-contain" alt="" />
      <span v-if="store.playerCount > 0"
        class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-[#FF4D4F] px-1 text-[11px] font-semibold leading-none text-white">
        {{ store.playerCount > 99 ? '99+' : store.playerCount }}
      </span>
    </button>
  </Transition>
</template>

<script setup lang="ts">
import { useWithholdDispatchStore } from '@/stores/withholdDispatch'
import { imageBase } from '@/utils/normalizeImg'

const store = useWithholdDispatchStore()
const paidanImg = `${imageBase.replace(/\/$/, '')}/app-static/home/paidan.png`
</script>

<style scoped>
.withhold-float-fade-enter-active,
.withhold-float-fade-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.withhold-float-fade-enter-from,
.withhold-float-fade-leave-to {
  opacity: 0;
  transform: scale(0.9);
}
</style>
