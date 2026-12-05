<template>
  <div class="custom-upload-wrapper select-none" :class="{ 'hide-upload-trigger': innerFileList.length >= limit }">
    <ul class="custom-upload-list">
      <li v-for="(file, index) in innerFileList" :key="file.uid" class="custom-upload-item group">
        <img class="custom-upload-thumb" :src="file.url" alt="" />

        <div v-if="file.status === 'uploading'"
          class="custom-upload-mask flex flex-col items-center justify-center text-white text-[12px] gap-2">
          <el-icon class="is-loading" :size="20">
            <Loading />
          </el-icon>
          <span>上传中...</span>
        </div>

        <div v-else-if="file.status === 'fail'"
          class="custom-upload-mask flex flex-col items-center justify-center text-[#ff4d4f] text-[12px] gap-2 cursor-pointer"
          @click.stop="retryUpload(file)">
          <el-icon :size="20">
            <Warning />
          </el-icon>
          <span>上传失败，点击重试</span>
        </div>

        <div v-else
          class="custom-upload-mask flex items-center justify-center gap-4 opacity-0 group-hover:opacity-100 transition-opacity">
          <el-icon class="text-white cursor-pointer hover:text-[#59A3FF]" :size="20" @click.stop="onPreview(file)">
            <ZoomIn />
          </el-icon>
          <el-icon class="text-white cursor-pointer hover:text-[#ff4d4f]" :size="20" @click.stop="removeFile(index)">
            <Delete />
          </el-icon>
        </div>
      </li>

      <li v-if="innerFileList.length < limit" class="custom-upload-trigger">
        <el-upload ref="uploadRef" :action="uploadUrl" list-type="picture-card" :auto-upload="false"
          :multiple="multiple" :limit="limit - innerFileList.length" :accept="accept" :show-file-list="false"
          :on-change="onChange" :on-exceed="onExceed">
          <div class="flex flex-col items-center justify-center gap-2 text-[#969799]">
            <el-icon :size="24">
              <Plus />
            </el-icon>
          </div>
        </el-upload>
      </li>
    </ul>

    <el-dialog v-model="previewVisible" title="图片预览" width="800px" append-to-body>
      <img class="w-full h-auto max-h-[70vh] object-contain" :src="previewImageUrl" alt="Preview Image" />
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
import { ref, watch, nextTick } from 'vue'
import { Plus, ZoomIn, Delete, Loading, Warning } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import type { UploadFile, UploadFiles, UploadInstance } from 'element-plus'
import { uploadProps } from './props'
import { useLoginStore } from '@/stores/login'
import { normalizeImg } from '@/utils/normalizeImg'

const props = defineProps(uploadProps)
const emit = defineEmits(['update:modelValue'])

const loginStore = useLoginStore()
const uploadRef = ref<UploadInstance>()

const uploadUrl = (import.meta.env.VITE_VUE_APP_BASE_API || '') + '/api/ajax/upload'

type InnerFile = {
  uid: number | string
  name?: string
  url: string
  responseUrl?: string
  raw?: File
  status: 'uploading' | 'success' | 'fail'
}

const innerFileList = ref<InnerFile[]>([])
const previewVisible = ref(false)
const previewImageUrl = ref('')
const isInnerChange = ref(false)

const createUid = () => `${Date.now()}_${Math.random().toString(36).slice(2, 8)}`

/** 从父级 v-model 解析为相对路径字符串（兼容历史对象项） */
const toPathString = (item: unknown): string => {
  if (typeof item === 'string') return item.trim()
  if (item && typeof item === 'object') {
    const o = item as Record<string, unknown>
    const raw = String(o.responseUrl || o.url || '').trim()
    if (raw.startsWith('blob:') || raw.startsWith('data:')) return ''
    return raw
  }
  return ''
}

const syncFromModelValue = (val: string[] | undefined) => {
  if (!Array.isArray(val)) {
    innerFileList.value = []
    return
  }

  const paths = val.map(toPathString).filter(Boolean)
  const formatted: InnerFile[] = paths.map(p => ({
    uid: createUid(),
    url: normalizeImg(p),
    responseUrl: p,
    status: 'success'
  }))

  const currentUrls = innerFileList.value
    .filter(f => f.status === 'success')
    .map(f => f.responseUrl || '')
    .join(',')
  const newUrls = formatted.map(f => f.responseUrl || '').join(',')

  if (currentUrls !== newUrls) {
    innerFileList.value = formatted
  }
}

watch(
  () => props.modelValue,
  val => {
    if (isInnerChange.value) return
    if (innerFileList.value.some(f => f.status === 'uploading')) return
    syncFromModelValue(val)
  },
  { immediate: true, deep: true }
)

const onExceed = () => {
  ElMessage.warning(`最多只能上传 ${props.limit} 张图片`)
}

const onPreview = (file: InnerFile) => {
  previewImageUrl.value = file.url
  previewVisible.value = true
}

const removeFile = (index: number) => {
  if (index < 0 || index >= innerFileList.value.length) return
  isInnerChange.value = true
  innerFileList.value = innerFileList.value.filter((_, i) => i !== index)
  emitUpdate()
  nextTick(() => {
    isInnerChange.value = false
    uploadRef.value?.clearFiles?.()
  })
}

const onChange = async (file: UploadFile, fileList: UploadFiles) => {
  if (file.status !== 'ready') return

  if (file.size && file.size / 1024 / 1024 > props.maxSize) {
    ElMessage.error(`图片大小不能超过 ${props.maxSize}MB!`)
    const idx = fileList.findIndex(f => f.uid === file.uid)
    if (idx !== -1) fileList.splice(idx, 1)
    uploadRef.value?.clearFiles?.()
    return
  }

  const newFile: InnerFile = {
    uid: file.uid,
    name: file.name,
    url: URL.createObjectURL(file.raw!),
    raw: file.raw,
    status: 'uploading'
  }

  innerFileList.value = [...innerFileList.value, newFile]
  uploadRef.value?.clearFiles?.()
  emitUpdate()
  await doUpload(newFile)
}

const doUpload = async (fileObj: InnerFile) => {
  const index = innerFileList.value.findIndex(f => f.uid === fileObj.uid)
  if (index === -1) return

  innerFileList.value[index] = { ...innerFileList.value[index], status: 'uploading' }

  try {
    const formData = new FormData()
    formData.append('file', fileObj.raw!)
    formData.append('driver', 'alioss')

    const baseURL = import.meta.env.VITE_VUE_APP_BASE_API || ''
    const response = await fetch(`${baseURL}/api/ajax/upload`, {
      method: 'POST',
      headers: {
        'ba-user-token': loginStore.token
      },
      body: formData
    })

    const res = await response.json()
    const idx = innerFileList.value.findIndex(f => f.uid === fileObj.uid)
    if (idx === -1) return

    if (res.code === 1 && res.data?.file?.url) {
      innerFileList.value[idx] = {
        ...innerFileList.value[idx],
        status: 'success',
        responseUrl: res.data.file.url,
        url: normalizeImg(res.data.file.url)
      }
      emitUpdate()
    } else {
      throw new Error(res.msg || '上传失败')
    }
  } catch (error: any) {
    const idx = innerFileList.value.findIndex(f => f.uid === fileObj.uid)
    if (idx !== -1) {
      innerFileList.value[idx] = { ...innerFileList.value[idx], status: 'fail' }
      ElMessage.error(error.message || '图片上传失败')
      emitUpdate()
    }
  }
}

const retryUpload = (file: InnerFile) => {
  if (file.raw) {
    void doUpload(file)
  } else {
    const index = innerFileList.value.findIndex(f => f.uid === file.uid)
    if (index !== -1) removeFile(index)
    ElMessage.warning('原文件丢失，请重新选择图片')
  }
}

/** 向父组件只同步已上传成功的相对路径：`[url, url, ...]` */
const emitUpdate = () => {
  isInnerChange.value = true
  const paths: string[] = []
  for (const item of innerFileList.value) {
    if (item.status !== 'success') continue
    const p = item.responseUrl
    if (typeof p === 'string' && p.trim()) {
      paths.push(p.trim())
    }
  }
  emit('update:modelValue', paths)
  nextTick(() => {
    isInnerChange.value = false
  })
}

const validate = () => {
  const uploadingIndex = innerFileList.value.findIndex(item => item.status === 'uploading')
  if (uploadingIndex !== -1) {
    ElMessage.warning('图片正在上传中，请稍后')
    return false
  }

  const failedIndices = innerFileList.value
    .map((item, index) => (item.status === 'fail' ? index + 1 : -1))
    .filter(i => i !== -1)

  if (failedIndices.length > 0) {
    ElMessage.error(`第 ${failedIndices.join('、')} 张图片上传失败，请重新上传或删除`)
    return false
  }

  return true
}

defineExpose({
  validate
})
</script>

<style scoped lang="scss">
.custom-upload-wrapper {
  user-select: none;
  -webkit-user-select: none;
}

.custom-upload-list {
  display: flex;
  flex-wrap: wrap;
  gap: 0;
  margin: 0;
  padding: 0;
  list-style: none;
}

.custom-upload-item,
.custom-upload-trigger {
  width: 120px;
  height: 120px;
  margin: 0 16px 16px 0;
  position: relative;
}

.custom-upload-item {
  border-radius: 12px;
  overflow: hidden;
  background: #fff;
}

.custom-upload-thumb {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.custom-upload-mask {
  position: absolute;
  inset: 0;
  background: rgba(0, 0, 0, 0.5);
  z-index: 2;
}

.custom-upload-trigger {
  :deep(.el-upload--picture-card) {
    width: 120px;
    height: 120px;
    background-color: #f7f8fa;
    border: 1px dashed #d8d8d8;
    border-radius: 12px;
    margin: 0;

    &:hover {
      border-color: #59a3ff;
      color: #59a3ff;
    }
  }

  :deep(.el-upload-list) {
    display: none;
  }
}

.hide-upload-trigger .custom-upload-trigger {
  display: none;
}
</style>
