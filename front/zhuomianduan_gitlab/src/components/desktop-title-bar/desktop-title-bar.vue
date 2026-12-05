<template>
  <header v-if="visible" class="desktop-title-bar">
    <div class="desktop-title-bar__drag flex min-w-0 flex-1 items-center gap-2 px-4">
      <img class="size-5 shrink-0 select-none" :src="logoImg" alt="" draggable="false" />
      <span class="truncate text-[13px] font-medium text-[#333]">{{ title }}</span>
    </div>
    <div class="desktop-title-bar__controls flex shrink-0 items-stretch">
      <button type="button" class="desktop-title-bar__btn" aria-label="最小化" @click="onMinimize">
        <span class="desktop-title-bar__icon desktop-title-bar__icon--min" />
      </button>
      <button type="button" class="desktop-title-bar__btn" :aria-label="isMaximized ? '还原' : '最大化'"
        @click="onToggleMaximize">
        <span class="desktop-title-bar__icon"
          :class="isMaximized ? 'desktop-title-bar__icon--restore' : 'desktop-title-bar__icon--max'" />
      </button>
      <button type="button" class="desktop-title-bar__btn desktop-title-bar__btn--close" aria-label="关闭"
        @click="onClose">
        <span class="desktop-title-bar__icon desktop-title-bar__icon--close" />
      </button>
    </div>
  </header>
</template>

<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue'
import { isDesktopElectron } from '@/utils/aliyunFaceVerify'
import logoImg from '@/assets/common/logo.png'

const title = 'Player World'
const visible = isDesktopElectron()
const isMaximized = ref(false)

async function refreshMaximized() {
  if (!window.desktop?.windowIsMaximized) return
  isMaximized.value = await window.desktop.windowIsMaximized()
}

function onMinimize() {
  window.desktop?.windowMinimize?.()
}

async function onToggleMaximize() {
  await window.desktop?.windowToggleMaximize?.()
  await refreshMaximized()
}

function onClose() {
  window.desktop?.windowClose?.()
}

function onMaximizeChanged(maximized: boolean) {
  isMaximized.value = maximized
}

onMounted(() => {
  if (!visible) return
  void refreshMaximized()
  window.desktop?.onWindowMaximizeChanged?.(onMaximizeChanged)
})

onUnmounted(() => {
  window.desktop?.offWindowMaximizeChanged?.()
})
</script>

<style scoped lang="scss">
.desktop-title-bar {
  display: flex;
  height: 36px;
  flex-shrink: 0;
  align-items: stretch;
  border-bottom: 1px solid #ecf4ff;
  background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
  user-select: none;
}

.desktop-title-bar__drag {
  -webkit-app-region: drag;
}

.desktop-title-bar__controls {
  -webkit-app-region: no-drag;
}

.desktop-title-bar__btn {
  display: flex;
  width: 46px;
  align-items: center;
  justify-content: center;
  border: 0;
  background: transparent;
  cursor: pointer;
  transition: background-color 0.15s ease;

  &:hover {
    background: rgba(89, 163, 255, 0.12);
  }
}

.desktop-title-bar__btn--close:hover {
  background: #e81123;

  .desktop-title-bar__icon--close::before,
  .desktop-title-bar__icon--close::after {
    background: #fff;
  }
}

.desktop-title-bar__icon {
  position: relative;
  display: block;
  width: 10px;
  height: 10px;
}

.desktop-title-bar__icon--min::before {
  content: '';
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  height: 1px;
  background: #333;
}

.desktop-title-bar__icon--max::before {
  content: '';
  position: absolute;
  inset: 0;
  border: 1px solid #333;
  box-sizing: border-box;
}

.desktop-title-bar__icon--restore::before,
.desktop-title-bar__icon--restore::after {
  content: '';
  position: absolute;
  border: 1px solid #333;
  box-sizing: border-box;
}

.desktop-title-bar__icon--restore::before {
  top: 2px;
  left: 2px;
  width: 7px;
  height: 7px;
}

.desktop-title-bar__icon--restore::after {
  bottom: 0;
  left: 0;
  width: 7px;
  height: 7px;
  background: #f8fbff;
}

.desktop-title-bar__icon--close::before,
.desktop-title-bar__icon--close::after {
  content: '';
  position: absolute;
  top: 50%;
  left: 50%;
  width: 12px;
  height: 1px;
  background: #333;
}

.desktop-title-bar__icon--close::before {
  transform: translate(-50%, -50%) rotate(45deg);
}

.desktop-title-bar__icon--close::after {
  transform: translate(-50%, -50%) rotate(-45deg);
}
</style>
