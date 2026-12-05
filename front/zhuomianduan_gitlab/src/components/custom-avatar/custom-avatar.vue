<template>
  <div class="inline-flex">
    <div class="relative select-none" :style="{ width: `${size}px`, height: `${size}px` }" @click="onAvatarClick">
      <img
        v-if="displaySrc"
        :src="displaySrc"
        class="w-full h-full rounded-full object-cover bg-white/70 border border-white/70"
        alt="avatar" />
      <div
        v-else
        class="w-full h-full rounded-full bg-white/70 border border-white/70 flex items-center justify-center text-[#2b5aa6] font-bold">
        <span class="text-sm">{{ placeholderText }}</span>
      </div>

      <div
        v-if="badgeNumber > 0"
        class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#ff3b30] text-white text-[11px] leading-[18px] text-center border border-white">
        {{ badgeText }}
      </div>

      <div
        v-if="editable"
        class="absolute inset-0 rounded-full bg-black/0 hover:bg-black/20 transition flex items-center justify-center">
        <div class="opacity-0 hover:opacity-100 transition text-white text-xs font-semibold">更换</div>
      </div>

      <input ref="fileInputRef" type="file" class="hidden" :accept="accept" @change="onFileChange" />
    </div>

    <div
      v-if="toast.visible"
      class="fixed left-1/2 top-6 -translate-x-1/2 z-[10001] px-3 py-2 rounded-xl text-sm text-white"
      :class="toast.type === 'error' ? 'bg-[#ff3b30]' : 'bg-[#2f7dff]'">
      {{ toast.message }}
    </div>

    <div v-if="isCropping" class="fixed inset-0 z-[10000] bg-black/50 flex items-center justify-center p-4">
      <div class="w-[860px] max-w-[calc(100vw-24px)] bg-white rounded-2xl overflow-hidden">
        <div class="h-12 px-4 flex items-center justify-between border-b border-black/10">
          <div class="font-semibold text-[rgba(47,58,74,0.9)]">裁剪头像</div>
          <div class="flex items-center gap-2">
            <div
              class="h-9 px-3 rounded-xl bg-black/5 text-sm flex items-center justify-center cursor-pointer select-none active:opacity-80"
              @click="onCancelCrop">
              取消
            </div>
            <div
              class="h-9 px-3 rounded-xl bg-gradient-to-br from-[#5aaaff] to-[#2f7dff] text-white text-sm flex items-center justify-center cursor-pointer select-none active:opacity-90"
              :class="isUploading ? 'opacity-60 pointer-events-none' : ''"
              @click="onConfirmCrop">
              {{ isUploading ? '上传中...' : '确定' }}
            </div>
          </div>
        </div>

        <div class="p-4 grid grid-cols-1 md:grid-cols-[1fr_260px] gap-4">
          <div class="h-[360px] w-full overflow-hidden rounded-xl bg-black/5">
            <img v-show="cropSource" ref="cropImageRef" :src="cropSource" class="block max-w-full" alt="crop" />
          </div>

          <div class="flex flex-col gap-3">
            <div class="text-sm font-semibold text-[rgba(47,58,74,0.9)]">预览</div>
            <div class="w-[160px] h-[160px] rounded-full overflow-hidden border border-black/10 bg-white">
              <img v-if="previewUrl" :src="previewUrl" class="w-full h-full object-cover" alt="preview" />
            </div>

            <div class="pt-2 flex flex-wrap gap-2">
              <div
                class="h-9 px-3 rounded-xl bg-black/5 text-sm flex items-center justify-center cursor-pointer select-none active:opacity-80"
                @click="rotate(-90)">
                左转
              </div>
              <div
                class="h-9 px-3 rounded-xl bg-black/5 text-sm flex items-center justify-center cursor-pointer select-none active:opacity-80"
                @click="rotate(90)">
                右转
              </div>
              <div
                class="h-9 px-3 rounded-xl bg-black/5 text-sm flex items-center justify-center cursor-pointer select-none active:opacity-80"
                @click="zoom(0.1)">
                放大
              </div>
              <div
                class="h-9 px-3 rounded-xl bg-black/5 text-sm flex items-center justify-center cursor-pointer select-none active:opacity-80"
                @click="zoom(-0.1)">
                缩小
              </div>
              <div
                class="h-9 px-3 rounded-xl bg-black/5 text-sm flex items-center justify-center cursor-pointer select-none active:opacity-80"
                @click="moveImage(0, -MOVE_STEP)">
                上移
              </div>
              <div
                class="h-9 px-3 rounded-xl bg-black/5 text-sm flex items-center justify-center cursor-pointer select-none active:opacity-80"
                @click="moveImage(0, MOVE_STEP)">
                下移
              </div>
              <div
                class="h-9 px-3 rounded-xl bg-black/5 text-sm flex items-center justify-center cursor-pointer select-none active:opacity-80"
                @click="moveImage(-MOVE_STEP, 0)">
                左移
              </div>
              <div
                class="h-9 px-3 rounded-xl bg-black/5 text-sm flex items-center justify-center cursor-pointer select-none active:opacity-80"
                @click="moveImage(MOVE_STEP, 0)">
                右移
              </div>
              <div
                class="h-9 px-3 rounded-xl bg-black/5 text-sm flex items-center justify-center cursor-pointer select-none active:opacity-80"
                @click="resetCrop">
                重置
              </div>
            </div>

            <div class="text-xs text-[rgba(47,58,74,0.6)]">
              仅支持图片文件，最大 {{ maxSizeMB }}MB；可用方向键微调位置
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import 'cropperjs/dist/cropper.css'
import Cropper from 'cropperjs'
import { computed, nextTick, onBeforeUnmount, ref } from 'vue'
import { CROP_MOVE_STEP, useCropperKeyboard, waitImageReady } from '@/composables/useCropperKeyboard'
import { props as avatarProps } from './props'

type UploadResult =
  | string
  | {
      url?: string
      success?: boolean
      message?: string
      data?: unknown
    }

const props = defineProps(avatarProps)
const emit = defineEmits<{
  (e: 'update:modelValue', value: string): void
  (e: 'upload-success', payload: { success: boolean; url?: string; response?: unknown }): void
}>()

const fileInputRef = ref<HTMLInputElement | null>(null)
const cropImageRef = ref<HTMLImageElement | null>(null)

const MOVE_STEP = CROP_MOVE_STEP

const cropper = ref<Cropper | null>(null)
const isCropping = ref(false)
const isUploading = ref(false)
const cropSource = ref('')
const previewUrl = ref('')

const toast = ref<{ visible: boolean; message: string; type: 'error' | 'success' }>({
  visible: false,
  message: '',
  type: 'success'
})
let toastTimer: number | null = null

const showToast = (message: string, type: 'error' | 'success' = 'success') => {
  toast.value = { visible: true, message, type }
  if (toastTimer) window.clearTimeout(toastTimer)
  toastTimer = window.setTimeout(() => {
    toast.value.visible = false
    toastTimer = null
  }, 2000)
}

onBeforeUnmount(() => {
  if (toastTimer) window.clearTimeout(toastTimer)
  toastTimer = null
  destroyCropper()
  revokePreview()
})

const size = computed(() => props.size)
const accept = computed(() => props.accept)
const maxSizeMB = computed(() => props.maxSizeMB)
const editable = computed(() => props.editable)

const badgeNumber = computed(() => Number(props.badge || 0))
const badgeText = computed(() => (badgeNumber.value > 99 ? '99+' : String(badgeNumber.value)))

const displaySrc = computed(() => props.modelValue || '')
const placeholderText = computed(() => '头像')

const revokePreview = () => {
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
  previewUrl.value = ''
}

const destroyCropper = () => {
  if (cropper.value) {
    cropper.value.destroy()
    cropper.value = null
  }
}

const openFileDialog = () => {
  if (!fileInputRef.value) return
  fileInputRef.value.value = ''
  fileInputRef.value.click()
}

const onAvatarClick = () => {
  if (!editable.value) return
  openFileDialog()
}

const validateFile = (file: File) => {
  if (!file.type.startsWith('image/')) {
    showToast('请选择图片文件', 'error')
    return false
  }
  const maxBytes = maxSizeMB.value * 1024 * 1024
  if (file.size > maxBytes) {
    showToast(`图片不能超过 ${maxSizeMB.value}MB`, 'error')
    return false
  }
  return true
}

const readFileAsDataUrl = (file: File) =>
  new Promise<string>((resolve, reject) => {
    const reader = new FileReader()
    reader.onload = () => resolve(String(reader.result || ''))
    reader.onerror = () => reject(new Error('读取文件失败'))
    reader.readAsDataURL(file)
  })

const initCropper = async () => {
  await nextTick()
  destroyCropper()
  revokePreview()
  const el = cropImageRef.value
  if (!el || !cropSource.value) return

  await waitImageReady(el)

  cropper.value = new Cropper(el, {
    aspectRatio: 1,
    viewMode: 1,
    dragMode: 'move',
    cropBoxMovable: false,
    cropBoxResizable: false,
    toggleDragModeOnDblclick: false,
    autoCropArea: 0.85,
    background: false,
    responsive: true,
    guides: true,
    center: true,
    highlight: false,
    ready() {
      updatePreview()
    },
    crop() {
      updatePreview()
    }
  })
}

const updatePreview = () => {
  const c = cropper.value
  if (!c) return
  const canvas = c.getCroppedCanvas({ width: 375, height: 375, imageSmoothingQuality: 'high' })
  canvas.toBlob(blob => {
    if (!blob) return
    revokePreview()
    previewUrl.value = URL.createObjectURL(blob)
  }, 'image/png')
}

const onFileChange = async (e: Event) => {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  if (!validateFile(file)) return
  try {
    cropSource.value = await readFileAsDataUrl(file)
    isCropping.value = true
    await nextTick()
    await initCropper()
  } catch {
    isCropping.value = false
    cropSource.value = ''
    showToast('读取图片失败', 'error')
  }
}

const onCancelCrop = () => {
  isCropping.value = false
  destroyCropper()
  revokePreview()
  cropSource.value = ''
}

const rotate = (deg: number) => {
  cropper.value?.rotate(deg)
  updatePreview()
}

const zoom = (ratio: number) => {
  cropper.value?.zoom(ratio)
  updatePreview()
}

const moveImage = (x: number, y: number) => {
  cropper.value?.move(x, y)
  updatePreview()
}

useCropperKeyboard(isCropping, moveImage)

const resetCrop = () => {
  cropper.value?.reset()
  updatePreview()
}

const toBlob = (canvas: HTMLCanvasElement) =>
  new Promise<Blob>((resolve, reject) => {
    canvas.toBlob(blob => {
      if (!blob) reject(new Error('生成图片失败'))
      else resolve(blob)
    }, 'image/png')
  })

const normalizeUploadResult = (res: UploadResult) => {
  if (typeof res === 'string') return { success: true, url: res, response: res }

  // 处理嵌套的 file 结构
  const fileData = (res as any)?.file || res || {}
  const success = res.success ?? Boolean(fileData.url)
  return { success, url: fileData.url || '', response: res }
}

const onConfirmCrop = async () => {
  const c = cropper.value
  if (!c) return
  isUploading.value = true
  try {
    const canvas = c.getCroppedCanvas({ width: 750, height: 750, imageSmoothingQuality: 'high' })
    const blob = await toBlob(canvas)
    const file = new File([blob], `avatar-${Date.now()}.png`, { type: 'image/png' })

    if (typeof props.uploadFn === 'function') {
      const res = await props.uploadFn(file)
      const normalized = normalizeUploadResult(res as UploadResult)
      if (!normalized.success || !normalized.url) {
        showToast((res as any)?.message || '上传失败，请重试', 'error')
        emit('upload-success', { success: false, response: res })
        return
      }
      emit('update:modelValue', normalized.url)
      emit('upload-success', { success: true, url: normalized.url, response: res })
      showToast('上传成功', 'success')
      onCancelCrop()
      return
    }

    const localUrl = URL.createObjectURL(blob)
    emit('update:modelValue', localUrl)
    emit('upload-success', { success: true, url: localUrl })
    showToast('已更新（本地预览）', 'success')
    onCancelCrop()
  } catch {
    showToast('上传失败，请重试', 'error')
    emit('upload-success', { success: false })
  } finally {
    isUploading.value = false
  }
}

defineExpose({
  openFilePicker: openFileDialog
})
</script>
