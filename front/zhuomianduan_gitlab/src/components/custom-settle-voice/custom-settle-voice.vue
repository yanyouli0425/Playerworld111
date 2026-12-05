<template>
  <div class="flex flex-wrap items-center gap-3">
    <template v-if="!modelValue">
      <button
        v-if="!readonly"
        type="button"
        class="inline-flex items-center gap-2 rounded-full bg-[#1a1a1a] px-5 py-2.5 text-[14px] text-white transition hover:bg-black/90"
        :disabled="busy"
        @click="toggleRecord">
        <img :src="soundImg" alt="" class="h-5 w-5 object-contain" />
        {{ isRecording ? '点击停止录音' : '点击录入声音' }}
      </button>
      <span v-else class="text-[14px] text-[#969799]">暂无语音</span>
    </template>

    <template v-else>
      <custom-audio-bar
        :id="instanceId"
        :voice="modelValue"
        :duration="duration"
        height="44px"
        radius="22px"
        :show-delete="!readonly"
        @delete="clearVoice" />
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { ElMessage } from 'element-plus'
import CustomAudioBar from '@/components/custom-audio-bar/custom-audio-bar.vue'
import soundImg from '@/assets/common/sound.png'
import { ajaxUploadFile } from '@/utils/ajaxUpload'

const props = withDefaults(
  defineProps<{
    modelValue: string
    duration: number
    readonly?: boolean
    maxDurationSec?: number
  }>(),
  {
    modelValue: '',
    duration: 0,
    readonly: false,
    maxDurationSec: 60
  }
)

const emit = defineEmits<{
  'update:modelValue': [v: string]
  'update:duration': [v: number]
}>()

const busy = ref(false)
const isRecording = ref(false)
const mediaRecorder = ref<MediaRecorder | null>(null)
const mediaChunks = ref<BlobPart[]>([])
const streamRef = ref<MediaStream | null>(null)
const recordStartedAt = ref(0)
const maxTimer = ref<ReturnType<typeof setTimeout> | null>(null)
const instanceId = `settle-voice-${Math.random().toString(36).slice(2)}`

const stopStream = () => {
  streamRef.value?.getTracks().forEach(t => t.stop())
  streamRef.value = null
}

const clearVoice = () => {
  emit('update:modelValue', '')
  emit('update:duration', 0)
}

const pickMime = (): string | undefined => {
  if (typeof MediaRecorder === 'undefined') return undefined
  const types = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4']
  return types.find(t => MediaRecorder.isTypeSupported(t))
}

const toggleRecord = async () => {
  if (props.readonly) return
  if (isRecording.value) {
    mediaRecorder.value?.stop()
    return
  }
  if (!navigator.mediaDevices?.getUserMedia) {
    ElMessage.error('当前环境不支持录音')
    return
  }
  try {
    const stream = await navigator.mediaDevices.getUserMedia({ audio: true })
    streamRef.value = stream
    mediaChunks.value = []
    const mime = pickMime()
    const mr = mime ? new MediaRecorder(stream, { mimeType: mime }) : new MediaRecorder(stream)
    mediaRecorder.value = mr
    mr.ondataavailable = e => {
      if (e.data?.size) mediaChunks.value.push(e.data)
    }
    mr.onstop = async () => {
      isRecording.value = false
      stopStream()
      if (maxTimer.value) {
        clearTimeout(maxTimer.value)
        maxTimer.value = null
      }
      const blob = new Blob(mediaChunks.value, { type: mr.mimeType || 'audio/webm' })
      mediaChunks.value = []
      mediaRecorder.value = null
      const sec = Math.max(1, Math.round((Date.now() - recordStartedAt.value) / 1000))
      if (blob.size < 256) {
        ElMessage.warning('录音过短，请重试')
        return
      }
      busy.value = true
      try {
        console.log('blob', blob)

        const ext = blob.type.includes('webm') ? 'webm' : blob.type.includes('mp4') ? 'm4a' : 'dat'
        const url = await ajaxUploadFile(blob, `voice.${ext}`)
        emit('update:modelValue', url)
        emit('update:duration', sec)
        ElMessage.success('语音已上传')
      } catch (e: any) {
        ElMessage.error(e?.message || '上传失败')
      } finally {
        busy.value = false
      }
    }
    recordStartedAt.value = Date.now()
    mr.start()
    isRecording.value = true
    maxTimer.value = setTimeout(() => {
      if (mediaRecorder.value?.state === 'recording') mediaRecorder.value.stop()
    }, props.maxDurationSec * 1000)
  } catch {
    ElMessage.error('无法访问麦克风，请检查权限')
  }
}
</script>
