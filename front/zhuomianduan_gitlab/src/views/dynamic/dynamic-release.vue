<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 overflow-hidden">
      <div class="flex items-center justify-between gap-4 shrink-0">
        <custom-breadcrumb :items="breadcrumbItems" />
      </div>

      <div
        class="flex-1 min-h-0 overflow-auto pr-2 bg-[#F4F9FF] rounded-[20px] border border-[#ECF4FF] p-6 flex flex-col gap-6">
        <!-- 标题输入 -->
        <div class="flex flex-col gap-4">
          <div class="flex items-center gap-4 bg-white rounded-[12px] px-6">
            <div class="text-[18px] font-bold text-[#333] shrink-0">标题</div>
            <el-input
              v-model="form.title"
              class="el-input-height-48 el-input-radius-12 flex-1 text-[18px]"
              placeholder="请添加标题"
              @blur="handleTitleBlur" />
          </div>
        </div>

        <!-- 媒体类型 -->
        <div class="flex items-center gap-3">
          <div class="text-[16px] font-semibold text-[#333] shrink-0">类型</div>
          <div class="flex items-center">
            <div
              role="button"
              tabindex="0"
              class="px-5 py-2 rounded-l-[10px] border border-solid text-[14px] font-medium transition cursor-pointer select-none"
              :class="
                mediaType === 'image'
                  ? 'border-[#59A3FF] bg-[#59A3FF] text-white'
                  : 'border-[#59A3FF] bg-white text-[#59A3FF]'
              "
              @click="setMediaType('image')"
              @keydown.enter.prevent="setMediaType('image')"
              @keydown.space.prevent="setMediaType('image')">
              图文
            </div>
            <div
              role="button"
              tabindex="0"
              class="px-5 py-2 rounded-r-[10px] border border-solid text-[14px] font-medium transition cursor-pointer select-none"
              :class="
                mediaType === 'video'
                  ? 'border-[#59A3FF] bg-[#59A3FF] text-white'
                  : 'border-[#59A3FF] bg-white text-[#59A3FF]'
              "
              @click="setMediaType('video')"
              @keydown.enter.prevent="setMediaType('video')"
              @keydown.space.prevent="setMediaType('video')">
              视频
            </div>
          </div>
        </div>

        <!-- 正文输入 -->
        <div
          class="flex flex-col bg-[#FFFFFF] rounded-[12px] p-4 relative border border-[#ECF4FF] focus-within:border-[#59A3FF] transition-colors">
          <el-input
            v-model="form.content"
            type="textarea"
            :rows="12"
            placeholder="添加正文"
            resize="none"
            class="custom-textarea text-[18px]"
            @blur="handleContentBlur" />

          <div class="mt-4 pt-4 border-t border-[#D8D8D8]/50">
            <template v-if="mediaType === 'image'">
              <custom-upload ref="uploadRef" v-model="fileList" :limit="3" />
            </template>
            <template v-else>
              <div class="flex flex-col gap-4">
                <div>
                  <div class="text-[14px] text-[#333] font-medium mb-3">上传视频</div>
                  <div class="video-upload-box">
                    <template v-if="videoUpload.status === 'success' && videoUpload.previewUrl">
                      <video
                        class="video-preview"
                        :src="videoUpload.previewUrl"
                        controls
                        preload="metadata" />
                      <div
                        class="video-remove-btn"
                        role="button"
                        tabindex="0"
                        @click="removeVideo"
                        @keydown.enter.prevent="removeVideo"
                        @keydown.space.prevent="removeVideo">
                        <el-icon :size="18">
                          <Delete />
                        </el-icon>
                      </div>
                    </template>
                    <template v-else-if="videoUpload.status === 'uploading'">
                      <div class="video-upload-placeholder">
                        <el-icon class="is-loading" :size="28">
                          <Loading />
                        </el-icon>
                        <span class="mt-2 text-[13px] text-[#969799]">视频上传中...</span>
                      </div>
                    </template>
                    <template v-else-if="videoUpload.status === 'fail'">
                      <div
                        class="video-upload-placeholder cursor-pointer text-[#ff4d4f]"
                        role="button"
                        tabindex="0"
                        @click="retryVideoUpload"
                        @keydown.enter.prevent="retryVideoUpload"
                        @keydown.space.prevent="retryVideoUpload">
                        <el-icon :size="28">
                          <Warning />
                        </el-icon>
                        <span class="mt-2 text-[13px]">上传失败，点击重试</span>
                      </div>
                    </template>
                    <template v-else>
                      <label class="video-upload-placeholder cursor-pointer">
                        <input
                          class="hidden"
                          type="file"
                          accept="video/mp4,video/quicktime,video/webm,video/*"
                          @change="onVideoFileChange" />
                        <el-icon :size="28" class="text-[#969799]">
                          <VideoCamera />
                        </el-icon>
                        <span class="mt-2 text-[13px] text-[#969799]">点击上传视频</span>
                        <span class="mt-1 text-[12px] text-[#C8C9CC]">支持 MP4 等格式，最大 {{ videoMaxSize }}MB</span>
                      </label>
                    </template>
                  </div>
                </div>

                <div>
                  <div class="text-[14px] text-[#333] font-medium mb-3">视频封面</div>
                  <custom-upload ref="coverUploadRef" v-model="videoCoverList" :limit="1" />
                </div>
              </div>
            </template>
          </div>
        </div>

        <!-- 标签选择 -->
        <div class="flex flex-col gap-3">
          <div class="flex items-center gap-3 flex-wrap">
            <div
              v-for="tag in tags"
              :key="tag.id"
              class="h-8 px-4 rounded-full text-[13px] flex items-center justify-center cursor-pointer select-none transition-colors"
              :class="
                selectedTagIds.includes(tag.id)
                  ? 'bg-[#59A3FF] text-white'
                  : 'bg-[#FFFFFF] text-[#969799] hover:bg-[#EFF6FF] hover:text-[#59A3FF]'
              "
              @click="toggleTag(tag)">
              #{{ tag.name }}
            </div>

            <div
              class="h-8 px-4 rounded-full border border-dashed border-[#59A3FF] text-[#59A3FF] text-[13px] flex items-center justify-center cursor-pointer select-none hover:bg-[#EFF6FF] transition-colors"
              @click="addCustomTag">
              <span class="mr-1">+</span>
              自定义标签
            </div>
          </div>
        </div>

        <div class="mt-8 shrink-0">
          <el-button
            class="!w-[200px] !h-12 !rounded-[12px] !border-0 !text-white !text-[16px] bg-[linear-gradient(180deg,_#59A3FF_0%,_#92C3FF_100%)] hover:opacity-90"
            :loading="submitting"
            @click="handlePublish">
            确认发布
          </el-button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({
  name: 'DynamicRelease'
})

import { ref, reactive, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Delete, Loading, VideoCamera, Warning } from '@element-plus/icons-vue'
import CustomBreadcrumb from '@/components/common/CustomBreadcrumb.vue'
import CustomUpload from '@/components/custom-upload/custom-upload.vue'
import { get_post_tag_list, add_post_tag, publish_post } from '@/api/post'
import { filter_sensitive_word } from '@/api/home'
import { checkLogin } from '@/utils/common'
import { useLoginStore } from '@/stores/login'

type MediaType = 'image' | 'video'
type UploadStatus = 'idle' | 'uploading' | 'success' | 'fail'

const router = useRouter()
const loginStore = useLoginStore()

const breadcrumbItems = computed(() => [
  { label: '动态', path: '/dynamic/recommend' },
  { label: '发布动态', path: '' }
])

const mediaType = ref<MediaType>('image')
const uploadRef = ref<any>(null)
const coverUploadRef = ref<any>(null)
const fileList = ref<string[]>([])
const videoCoverList = ref<string[]>([])
const videoMaxSize = 100

const videoUpload = reactive({
  status: 'idle' as UploadStatus,
  url: '',
  previewUrl: '',
  raw: null as File | null
})

const form = reactive({
  title: '',
  content: ''
})
const submitting = ref(false)

const tags = ref<any[]>([])
const selectedTagIds = ref<string[]>([])

const uploadFile = async (file: File): Promise<string> => {
  const formData = new FormData()
  formData.append('file', file)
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
  if (res.code === 1 && res.data?.file?.url) {
    return String(res.data.file.url)
  }
  throw new Error(res.msg || res.message || '上传失败')
}

const revokeVideoPreview = () => {
  if (videoUpload.previewUrl.startsWith('blob:')) {
    URL.revokeObjectURL(videoUpload.previewUrl)
  }
}

const resetVideoUpload = () => {
  revokeVideoPreview()
  videoUpload.status = 'idle'
  videoUpload.url = ''
  videoUpload.previewUrl = ''
  videoUpload.raw = null
}

const setMediaType = (type: MediaType) => {
  if (mediaType.value === type) return
  mediaType.value = type
  if (type === 'image') {
    resetVideoUpload()
    videoCoverList.value = []
  } else {
    fileList.value = []
  }
}

const onVideoFileChange = async (event: Event) => {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (file) await uploadVideoFile(file)
}

const uploadVideoFile = async (file: File) => {
  if (!file.type.startsWith('video/')) {
    ElMessage.warning('请选择视频文件')
    return
  }
  if (file.size / 1024 / 1024 > videoMaxSize) {
    ElMessage.error(`视频大小不能超过 ${videoMaxSize}MB`)
    return
  }

  revokeVideoPreview()
  videoUpload.raw = file
  videoUpload.previewUrl = URL.createObjectURL(file)
  videoUpload.status = 'uploading'
  videoUpload.url = ''

  try {
    videoUpload.url = await uploadFile(file)
    videoUpload.status = 'success'
  } catch (error: any) {
    videoUpload.status = 'fail'
    ElMessage.error(error?.message || '视频上传失败')
  }
}

const retryVideoUpload = () => {
  if (videoUpload.raw) {
    void uploadVideoFile(videoUpload.raw)
  } else {
    resetVideoUpload()
  }
}

const removeVideo = () => {
  resetVideoUpload()
}

const filterSensitiveText = async (value: string) => {
  const input = String(value || '').trim()
  if (!input) return input
  try {
    const res: any = await filter_sensitive_word({ text: input })
    if (res.code === 1 && res.data && typeof res.data.text === 'string') {
      return res.data.text
    }
  } catch (e) {}
  return input
}

const handleTitleBlur = async () => {
  form.title = await filterSensitiveText(form.title)
}

const handleContentBlur = async () => {
  form.content = await filterSensitiveText(form.content)
}

const fetchTags = async () => {
  try {
    const res: any = await get_post_tag_list()
    tags.value = res?.list || []
  } catch (e) {}
}

const toggleTag = (tag: any) => {
  const id = tag.id
  if (!id) return
  if (selectedTagIds.value.includes(id)) {
    selectedTagIds.value = selectedTagIds.value.filter(t => t !== id)
  } else {
    selectedTagIds.value.push(id)
  }
}

const addCustomTag = () => {
  if (!checkLogin()) return

  ElMessageBox.prompt('', '添加标签', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    inputPattern: /\S+/,
    inputErrorMessage: '请输入标签内容',
    inputPlaceholder: '请输入标签内容',
    customClass: 'pw-message-box',
    beforeClose: async (action, instance, done) => {
      if (action === 'confirm') {
        const rawValue = instance.inputValue
        const name = (await filterSensitiveText(rawValue)).trim()
        if (!name) {
          ElMessage.warning('请输入标签内容')
          return
        }

        instance.confirmButtonLoading = true
        try {
          const res: any = await add_post_tag({ name })
          const data = res.data || res
          if (!data || !data.id) {
            ElMessage.error('创建标签失败')
            instance.confirmButtonLoading = false
            return
          }

          const exists = tags.value.find(t => t.id === data.id)
          if (!exists) {
            tags.value.push(data)
          }
          if (!selectedTagIds.value.includes(data.id)) {
            selectedTagIds.value.push(data.id)
          }
          done()
        } catch (e) {
        } finally {
          instance.confirmButtonLoading = false
        }
      } else {
        done()
      }
    }
  }).catch(() => {})
}

const handlePublish = async () => {
  if (!checkLogin()) return

  form.title = (await filterSensitiveText(form.title)).trim()
  form.content = (await filterSensitiveText(form.content)).trim()

  if (!form.title) {
    ElMessage.warning('请输入标题')
    return
  }

  if (mediaType.value === 'image') {
    if (uploadRef.value && !uploadRef.value.validate()) {
      return
    }

    const images = fileList.value.filter((x): x is string => typeof x === 'string' && Boolean(x))
    if (!images.length) {
      ElMessage.warning('请至少上传一张图片')
      return
    }

    submitting.value = true
    try {
      const res: any = await publish_post({
        title: form.title,
        content: form.content,
        media_type: 'image',
        images: images.slice(0, 3),
        tag_ids: selectedTagIds.value
      })
      ElMessage.success(res.tip||'发布成功，等待审核')
      setTimeout(() => {
        router.replace('/dynamic/recommend')
      }, 1500)
    } catch (e) {
    } finally {
      submitting.value = false
    }
    return
  }

  if (videoUpload.status === 'uploading') {
    ElMessage.warning('视频正在上传中，请稍后')
    return
  }
  if (videoUpload.status !== 'success' || !videoUpload.url) {
    ElMessage.warning('请上传视频')
    return
  }
  if (coverUploadRef.value && !coverUploadRef.value.validate()) {
    return
  }
  const videoCover = videoCoverList.value.find(x => typeof x === 'string' && Boolean(x))
  if (!videoCover) {
    ElMessage.warning('请上传视频封面')
    return
  }

  submitting.value = true
  try {
    await publish_post({
      title: form.title,
      content: form.content,
      media_type: 'video',
      video: videoUpload.url,
      video_cover: videoCover,
      tag_ids: selectedTagIds.value
    })
    ElMessage.success('发布成功，等待审核')
    setTimeout(() => {
      router.replace('/dynamic/recommend')
    }, 1500)
  } catch (e) {
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  fetchTags()
})
</script>

<style scoped lang="scss">
:deep(.el-input__wrapper) {
  background-color: transparent !important;
  box-shadow: none !important;
  border: 1px solid transparent;
}
:deep(.el-input__inner) {
  font-size: 18px !important;
  &::placeholder {
    color: #969799;
  }
}
:deep(.custom-textarea) {
  flex: none;
  .el-textarea__inner {
    background-color: transparent !important;
    box-shadow: none !important;
    border: none !important;
    padding: 0 !important;
    color: #333;
    font-size: 18px !important;
    &::placeholder {
      color: #969799;
    }
  }
}

.video-upload-box {
  position: relative;
  width: 100%;
  max-width: 480px;
  aspect-ratio: 16 / 9;
  border-radius: 12px;
  overflow: hidden;
  background: #f7f8fa;
  border: 1px dashed #d8d8d8;
}

.video-preview {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
  background: #000;
}

.video-upload-placeholder {
  width: 100%;
  height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
}

.video-remove-btn {
  position: absolute;
  top: 10px;
  right: 10px;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: rgba(0, 0, 0, 0.55);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}
</style>
