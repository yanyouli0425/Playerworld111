<template>
  <div class="inline-flex flex-col gap-2">
    <div
      class="relative overflow-hidden rounded-[12px] bg-[#EFF6FF] cursor-pointer select-none border border-[#ECF4FF]"
      :style="{ width: previewW, height: previewH }"
      @click="onPreviewClick">
      <img v-if="displaySrc" :src="displaySrc" class="h-full w-full object-cover" alt="" />
      <div v-else class="h-full w-full flex items-center justify-center text-[12px] text-[#969799]">暂无图片</div>
      <div
        v-if="editable"
        class="absolute inset-0 bg-black/0 hover:bg-black/25 transition flex items-center justify-center">
        <span class="opacity-0 hover:opacity-100 text-white text-xs font-medium">点击更换</span>
      </div>
      <input ref="fileInputRef" type="file" class="hidden" accept="image/*" @change="onFileChange" />
    </div>

    <div
      v-if="toast.visible"
      class="fixed left-1/2 top-6 z-[10001] -translate-x-1/2 rounded-xl px-3 py-2 text-sm text-white"
      :class="toast.type === 'error' ? 'bg-[#ff3b30]' : 'bg-[#2f7dff]'">
      {{ toast.message }}
    </div>

    <div v-if="isCropping" class="fixed inset-0 z-[10000] flex items-center justify-center bg-black/50 p-4">
      <div class="max-h-[calc(100vh-48px)] w-[900px] max-w-[calc(100vw-24px)] overflow-hidden rounded-2xl bg-white">
        <div class="flex h-12 items-center justify-between border-b border-black/10 px-4">
          <div class="font-semibold text-[rgba(47,58,74,0.9)]">{{ cropTitle }}</div>
          <div class="flex items-center gap-2">
            <div
              class="flex h-9 cursor-pointer select-none items-center justify-center rounded-xl bg-black/5 px-3 text-sm active:opacity-80"
              @click="onCancelCrop">
              取消
            </div>
            <div
              class="flex h-9 cursor-pointer select-none items-center justify-center rounded-xl bg-gradient-to-br from-[#5aaaff] to-[#2f7dff] px-3 text-sm text-white active:opacity-90"
              :class="isUploading ? 'pointer-events-none opacity-60' : ''"
              @click="onConfirmCrop">
              {{ isUploading ? '上传中...' : '确定' }}
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 p-4 md:grid-cols-[1fr_280px]">
          <div class="h-[360px] w-full overflow-hidden rounded-xl bg-black/5">
            <img v-show="cropSource" ref="cropImageRef" :src="cropSource" class="block max-w-full" alt="crop" />
          </div>

          <div class="flex flex-col gap-3">
            <div class="text-sm font-semibold text-[rgba(47,58,74,0.9)]">预览</div>
            <div
              class="overflow-hidden rounded-xl border border-black/10 bg-white"
              :style="{ aspectRatio: `${aspectRatio}`, maxWidth: '240px' }">
              <img v-if="previewUrl" :src="previewUrl" class="h-full w-full object-cover" alt="preview" />
            </div>

            <div class="flex flex-wrap gap-2 pt-2">
              <div
                class="flex h-9 cursor-pointer select-none items-center justify-center rounded-xl bg-black/5 px-3 text-sm active:opacity-80"
                @click="rotate(-90)">
                左转
              </div>
              <div
                class="flex h-9 cursor-pointer select-none items-center justify-center rounded-xl bg-black/5 px-3 text-sm active:opacity-80"
                @click="rotate(90)">
                右转
              </div>
              <div
                class="flex h-9 cursor-pointer select-none items-center justify-center rounded-xl bg-black/5 px-3 text-sm active:opacity-80"
                @click="zoom(0.1)">
                放大
              </div>
              <div
                class="flex h-9 cursor-pointer select-none items-center justify-center rounded-xl bg-black/5 px-3 text-sm active:opacity-80"
                @click="zoom(-0.1)">
                缩小
              </div>
              <div
                class="flex h-9 cursor-pointer select-none items-center justify-center rounded-xl bg-black/5 px-3 text-sm active:opacity-80"
                @click="moveImage(0, -MOVE_STEP)">
                上移
              </div>
              <div
                class="flex h-9 cursor-pointer select-none items-center justify-center rounded-xl bg-black/5 px-3 text-sm active:opacity-80"
                @click="moveImage(0, MOVE_STEP)">
                下移
              </div>
              <div
                class="flex h-9 cursor-pointer select-none items-center justify-center rounded-xl bg-black/5 px-3 text-sm active:opacity-80"
                @click="moveImage(-MOVE_STEP, 0)">
                左移
              </div>
              <div
                class="flex h-9 cursor-pointer select-none items-center justify-center rounded-xl bg-black/5 px-3 text-sm active:opacity-80"
                @click="moveImage(MOVE_STEP, 0)">
                右移
              </div>
              <div
                class="flex h-9 cursor-pointer select-none items-center justify-center rounded-xl bg-black/5 px-3 text-sm active:opacity-80"
                @click="resetCrop">
                重置
              </div>
            </div>

            <div class="text-xs text-[rgba(47,58,74,0.6)]">仅支持图片，最大 {{ maxSizeMB }}MB；可用方向键微调位置</div>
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

type UploadResult =
  | string
  | {
      url?: string
      success?: boolean
      message?: string
    }

const props = withDefaults(
  defineProps<{
    modelValue: string
    editable?: boolean
    previewWidth?: number
    previewHeight?: number
    /** 裁剪宽高比，默认 3:2（对齐 App 750×500） */
    aspectRatio?: number
    exportWidth?: number
    exportHeight?: number
    cropTitle?: string
    maxSizeMB?: number
    uploadFn?: (file: File) => Promise<UploadResult>
  }>(),
  {
    editable: true,
    previewWidth: 280,
    previewHeight: 160,
    aspectRatio: 3 / 2,
    exportWidth: 900,
    exportHeight: 600,
    cropTitle: '裁剪背景图',
    maxSizeMB: 10,
    uploadFn: undefined
  }
)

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

const previewW = computed(() => `${props.previewWidth}px`)
const previewH = computed(() => `${props.previewHeight}px`)
const displaySrc = computed(() => props.modelValue || '')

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
  destroyCropper()
  revokePreview()
})

const revokePreview = () => {
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
  previewUrl.value = ''
}

const destroyCropper = () => {
  cropper.value?.destroy()
  cropper.value = null
}

const openFileDialog = () => {
  if (!fileInputRef.value) return
  fileInputRef.value.value = ''
  fileInputRef.value.click()
}

const onPreviewClick = () => {
  if (!props.editable) return
  openFileDialog()
}

const validateFile = (file: File) => {
  if (!file.type.startsWith('image/')) {
    showToast('请选择图片文件', 'error')
    return false
  }
  const maxBytes = props.maxSizeMB * 1024 * 1024
  if (file.size > maxBytes) {
    showToast(`图片不能超过 ${props.maxSizeMB}MB`, 'error')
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
    aspectRatio: props.aspectRatio,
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
  const canvas = c.getCroppedCanvas({
    width: Math.min(props.exportWidth, 1200),
    height: Math.min(props.exportHeight, 800),
    imageSmoothingQuality: 'high'
  })
  canvas.toBlob(
    blob => {
      if (!blob) return
      revokePreview()
      previewUrl.value = URL.createObjectURL(blob)
    },
    'image/jpeg',
    0.92
  )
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
    canvas.toBlob(
      blob => {
        if (!blob) reject(new Error('生成图片失败'))
        else resolve(blob)
      },
      'image/jpeg',
      0.92
    )
  })

const normalizeUploadResult = (res: UploadResult) => {
  if (typeof res === 'string') return { success: true, url: res }

  const fileData = (res as any)?.file || res || {}
  const success = res.success ?? Boolean(fileData.url)
  return { success, url: fileData.url || '' }
}

const onConfirmCrop = async () => {
  const c = cropper.value
  if (!c) return
  isUploading.value = true
  try {
    const canvas = c.getCroppedCanvas({
      width: props.exportWidth,
      height: props.exportHeight,
      imageSmoothingQuality: 'high'
    })
    const blob = await toBlob(canvas)
    const file = new File([blob], `bg-${Date.now()}.jpg`, { type: 'image/jpeg' })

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
