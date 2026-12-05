<template>
  <div
    class="bg-black/90 flex items-center px-2 cursor-pointer select-none"
    :style="{ height, borderRadius: radius }"
    @click.stop="toggle">
    <div class="mr-2 flex items-center justify-center">
      <el-icon :size="Number(size)" color="#ffffff">
        <VideoPause v-if="isPlaying" />
        <VideoPlay v-else />
      </el-icon>
    </div>

    <div class="flex-1 flex items-center gap-1 overflow-hidden wave-box">
      <div
        v-for="(h, i) in waveHeights"
        :key="i"
        class="bg-white rounded-full flex-none wave-bar"
        :class="isPlaying ? 'is-playing' : ''"
        :style="{
          width: '2px',
          height: isPlaying ? '20%' : `${h}%`,
          animationDelay: `${i * 0.06}s`
        }" />
    </div>

    <div class="text-white text-[12px] ml-2 shrink-0">{{ durationText }}</div>

    <div
      v-if="showDelete"
      class="ml-3 flex items-center justify-center hover:opacity-80 shrink-0"
      @click.stop="handleDelete">
      <el-icon :size="16" color="#ff4d4f"><Delete /></el-icon>
    </div>

    <audio ref="audioRef" :src="voiceSrc" preload="none" @ended="onEnded" />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, toRefs } from 'vue'
import { VideoPause, VideoPlay, Delete } from '@element-plus/icons-vue'
import { ElMessageBox } from 'element-plus'
import { props } from './props.js'

const p = defineProps(props) as {
  id: string | number
  voice: string
  duration: string | number
  height: string
  radius: string
  size: string | number
  showDelete: boolean
}

const emit = defineEmits<{
  delete: []
}>()

const { height, radius, size, showDelete } = toRefs(p)

const audioRef = ref<HTMLAudioElement | null>(null)
const isPlaying = ref(false)
const waveHeights = ref<number[]>([])
const instanceId = `pw-audio-${Math.random().toString(36).slice(2)}`

const mediaBase = (import.meta.env.VITE_VUE_APP_IMAGE_API || '').replace(/\/$/, '')
const normalizeUrl = (url?: string) => {
  if (!url) return ''
  console.log('[custom-audio-bar] normalizeUrl input:', url)

  if (/^(https?:)?\/\//i.test(url)) {
    if (url.startsWith('//')) return `https:${url}`
    return url
  }

  // 增加对 blob 和 data 协议的更宽松匹配
  if (url.startsWith('blob:') || url.startsWith('data:')) {
    console.log('[custom-audio-bar] matched blob/data protocol')
    return url
  }

  const path = url.startsWith('/') ? url : `/${url}`
  const finalUrl = mediaBase ? `${mediaBase}${path}` : url
  console.log('[custom-audio-bar] final normalized url:', finalUrl)
  return finalUrl
}

const voiceSrc = computed(() => {
  const url = normalizeUrl(p.voice)
  console.log('[custom-audio-bar] computed voiceSrc:', url, 'from raw voice:', p.voice)
  return url
})

const durationText = computed(() => {
  const val = Number(p.duration || 0)
  if (!val || Number.isNaN(val)) return '0s'
  return `${Math.round(val)}s`
})

const stop = () => {
  const el = audioRef.value
  if (!el) return
  el.pause()
  el.currentTime = 0
  isPlaying.value = false
}

const onExternalPlay = (e: Event) => {
  const detail = (e as CustomEvent).detail || {}
  if (detail?.id && detail.id !== instanceId) stop()
}

const toggle = async () => {
  const el = audioRef.value
  console.log('[custom-audio-bar] toggle clicked, voiceSrc:', voiceSrc.value)
  console.log('[custom-audio-bar] audio element:', el)

  if (!el || !voiceSrc.value) {
    console.warn('[custom-audio-bar] missing audio element or voiceSrc')
    return
  }

  if (isPlaying.value) {
    console.log('[custom-audio-bar] pausing audio')
    el.pause()
    isPlaying.value = false
    return
  }

  window.dispatchEvent(new CustomEvent('pw-audio-play', { detail: { id: instanceId } }))
  try {
    console.log('[custom-audio-bar] attempting to play...')
    await el.play()
    console.log('[custom-audio-bar] playback started successfully')
    isPlaying.value = true
  } catch (err) {
    console.error('[custom-audio-bar] playback failed:', err)
    isPlaying.value = false
  }
}

const onEnded = () => {
  isPlaying.value = false
}

const handleDelete = async () => {
  try {
    await ElMessageBox.confirm('确定要删除该语音吗？', '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    })
    stop()
    emit('delete')
  } catch {
    // cancelled
  }
}

onMounted(() => {
  waveHeights.value = Array.from({ length: 20 }, () => Math.floor(Math.random() * 80) + 20)
  window.addEventListener('pw-audio-play', onExternalPlay as EventListener)
})

onUnmounted(() => {
  window.removeEventListener('pw-audio-play', onExternalPlay as EventListener)
  stop()
})
</script>

<style lang="scss" scoped>
@keyframes wave {
  0% {
    height: 20%;
  }
  50% {
    height: 90%;
  }
  100% {
    height: 20%;
  }
}

.wave-box {
  height: 16px;
}

.wave-bar.is-playing {
  animation: wave 0.8s infinite ease-in-out;
}
</style>
