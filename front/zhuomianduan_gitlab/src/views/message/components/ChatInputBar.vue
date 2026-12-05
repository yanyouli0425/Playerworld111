<template>
  <div class="shrink-0 border-t border-[#ECF4FF] bg-white px-4 py-3">
    <div class="overflow-hidden rounded-[8px] border border-[#E5E5E5] bg-white">
      <!-- 工具栏：图片等功能置于输入框上方 -->
      <div class="flex items-center gap-0.5 border-b border-[#F0F0F0] px-2 py-1.5">
        <button type="button"
          class="flex size-8 items-center justify-center rounded-[6px] bg-white text-[#666] transition hover:bg-[#F5F5F5] hover:text-[#333] !border-none cursor-pointer"
          title="发送图片" @click="pickImage">
          <el-icon :size="20">
            <Picture />
          </el-icon>
        </button>
      </div>

      <!-- 输入区 -->
      <div class="px-3 pt-2">
        <textarea ref="textareaRef" v-model="textModel"
          class="block min-h-[72px] w-full resize-none border-0 bg-transparent text-[14px] leading-relaxed text-[#333] outline-none placeholder:text-[#BFBFBF]"
          :placeholder="placeholder" maxlength="3000" rows="3" @keydown="onKeydown" />
      </div>

      <!-- 发送：文字链样式 -->
      <div class="flex justify-end px-3 pb-3 pt-1">
        <span role="button" tabindex="0" class="select-none text-[13px] transition" :class="canSend
            ? 'cursor-pointer text-[#59A3FF] hover:text-[#4a94ef]'
            : 'cursor-not-allowed text-[#BFBFBF]'
          " @click="emitSend" @keydown.enter.prevent="emitSend">
          {{ sending ? '发送中...' : '发送(S)' }}
        </span>
      </div>
    </div>
    <input ref="fileInputRef" type="file" accept="image/*" multiple class="hidden" @change="onFileChange" />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, nextTick } from 'vue'
import { Picture } from '@element-plus/icons-vue'

const props = withDefaults(
  defineProps<{
    modelValue: string
    sending?: boolean
    placeholder?: string
  }>(),
  { sending: false, placeholder: '发送消息' }
)

const emit = defineEmits<{
  (e: 'update:modelValue', v: string): void
  (e: 'send'): void
  (e: 'image-files', files: File[]): void
}>()

const textareaRef = ref<HTMLTextAreaElement | null>(null)
const fileInputRef = ref<HTMLInputElement | null>(null)

const textModel = computed({
  get: () => props.modelValue,
  set: v => emit('update:modelValue', v)
})

const canSend = computed(() => Boolean(textModel.value.trim()) && !props.sending)

function emitSend() {
  if (!canSend.value) return
  emit('send')
}

function insertNewline(target: HTMLTextAreaElement) {
  const start = target.selectionStart ?? textModel.value.length
  const end = target.selectionEnd ?? start
  const value = textModel.value
  textModel.value = value.slice(0, start) + '\n' + value.slice(end)
  nextTick(() => {
    const pos = start + 1
    target.selectionStart = pos
    target.selectionEnd = pos
    target.focus()
  })
}

function onKeydown(e: KeyboardEvent) {
  // Alt+S 快捷发送（对齐常见桌面 IM）
  if (e.altKey && (e.key === 's' || e.key === 'S')) {
    e.preventDefault()
    emitSend()
    return
  }

  if (e.key !== 'Enter') return

  // Ctrl+Enter 换行
  if (e.ctrlKey || e.metaKey) {
    e.preventDefault()
    insertNewline(e.target as HTMLTextAreaElement)
    return
  }

  // Enter 发送
  e.preventDefault()
  emitSend()
}

function pickImage() {
  fileInputRef.value?.click()
}

function onFileChange(e: Event) {
  const input = e.target as HTMLInputElement
  const files = input.files ? Array.from(input.files) : []
  if (!files.length) return
  emit('image-files', files)
  input.value = ''
}
</script>
