<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 min-h-0 overflow-hidden">
      <div class="min-h-0 flex-1 overflow-y-auto bg-[#F4F9FF] p-7 rounded-[20px]">
        <div class="border-b border-[#F5F5F5] pb-8">
          <div class="mb-3 text-[18px] text-[#333]">我的头像</div>
          <div class="flex min-w-0 flex-wrap items-center gap-6">
            <custom-avatar
              ref="avatarRef"
              :editable="false"
              :model-value="avatarDisplay"
              :size="96"
              :upload-fn="uploadAvatarFile" />
            <span
              class="cursor-pointer select-none text-[14px] text-[#59A3FF]"
              role="button"
              tabindex="0"
              @click="avatarRef?.openFilePicker?.()">
              点击更换
            </span>
          </div>
        </div>

        <div class="border-b border-[#F5F5F5] py-6">
          <div class="mb-3 text-[18px] text-[#333]">昵称</div>
          <el-input
            v-model="form.nickname"
            class="el-input-radius-14 max-w-[420px] w-full"
            maxlength="14"
            placeholder="请输入昵称"
            clearable />
        </div>

        <div class="border-b border-[#F5F5F5] py-6">
          <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <span class="text-[18px] text-[#333]">主页背景图</span>
          </div>
          <div class="flex flex-wrap items-center gap-6">
            <custom-rect-crop-upload
              ref="userBgRef"
              :editable="false"
              :model-value="userBgDisplay"
              :preview-width="300"
              :preview-height="200"
              :aspect-ratio="375 / 250"
              :export-width="750"
              :export-height="500"
              :upload-fn="uploadUserBgFile"
              crop-title="裁剪主页背景" />
            <span
              class="cursor-pointer select-none text-[14px] text-[#59A3FF]"
              role="button"
              tabindex="0"
              @click="userBgRef?.openFilePicker?.()">
              点击更换
            </span>
          </div>
        </div>

        <div v-if="isAccompanyUser" class="border-b border-[#F5F5F5] py-6">
          <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <span class="text-[18px] text-[#333]">陪玩背景图</span>
          </div>
          <div class="flex flex-wrap items-center gap-6">
            <custom-rect-crop-upload
              ref="accompanyBgRef"
              :editable="false"
              :model-value="accompanyBgDisplay"
              :preview-width="300"
              :preview-height="200"
              :aspect-ratio="375 / 250"
              :export-width="750"
              :export-height="500"
              :upload-fn="uploadAccompanyBgFile"
              crop-title="裁剪陪玩主页背景" />
            <span
              class="cursor-pointer select-none text-[14px] text-[#59A3FF]"
              role="button"
              tabindex="0"
              @click="accompanyBgRef?.openFilePicker?.()">
              点击更换
            </span>
          </div>
        </div>

        <div class="border-b border-[#F5F5F5] py-6">
          <div class="mb-3 text-[18px] text-[#333]">性别</div>
          <div class="flex flex-wrap gap-3">
            <div
              v-for="opt in genderOptions"
              :key="opt.value"
              class="flex h-10 min-w-[72px] cursor-pointer select-none items-center justify-center gap-1 rounded-[10px] border px-4 text-[13px] transition"
              :class="
                form.gender === opt.value
                  ? 'border-[#59A3FF] bg-[#59A3FF] text-white'
                  : 'border-[#D8D8D8] bg-white text-[#333] hover:border-[#59A3FF]'
              "
              @click="form.gender = opt.value">
              <img
                v-if="opt.icon"
                class="h-4 w-4"
                :src="form.gender === opt.value ? opt.iconActive || opt.icon : opt.icon"
                alt="" />
              {{ opt.label }}
            </div>
          </div>
        </div>

        <div class="py-6">
          <div class="mb-3 text-[18px] text-[#333]">简介</div>
          <el-input
            v-model="form.motto"
            type="textarea"
            :rows="4"
            maxlength="200"
            show-word-limit
            placeholder="请输入简介"
            class="el-input-radius-14" />
        </div>

        <el-button
          class="!h-11 !min-w-[160px] !rounded-[10px] !border-0 !text-white"
          :loading="saving"
          :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
          @click="onSubmit">
          保存
        </el-button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'ProfileAccountSettings' })

import { CopyDocument } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import CustomAvatar from '@/components/custom-avatar/custom-avatar.vue'
import CustomRectCropUpload from '@/components/custom-rect-crop-upload/custom-rect-crop-upload.vue'
import request from '@/utils/request'
import { update_profile } from '@/api/user'
import { useSessionRefresh } from '@/composables/useSessionRefresh'
import { useUserStore } from '@/stores/user'
import { copyText } from '@/utils/common'
import { normalizeImg, imageBase } from '@/utils/normalizeImg'
import nanImg from '@/assets/common/nan.png'
import nanActiveImg from '@/assets/common/nan_active.png'
import nvImg from '@/assets/common/nv.png'
import nvActiveImg from '@/assets/common/nv_active.png'

const userStore = useUserStore()

const avatarRef = ref<InstanceType<typeof CustomAvatar> | null>(null)
const userBgRef = ref<InstanceType<typeof CustomRectCropUpload> | null>(null)
const accompanyBgRef = ref<InstanceType<typeof CustomRectCropUpload> | null>(null)

const defaultHomeBg = computed(() => (imageBase ? `${imageBase}/app-static/common/bg_user_home.png` : ''))

const userinfo = computed(() => userStore.userinfo || {})

/** 陪玩用户展示陪玩主页背景设置 */
const isAccompanyUser = computed(() => Number(userinfo.value.is_accompany) === 1)

const form = reactive({
  nickname: '',
  avatar: '',
  background_image: '',
  accompany_home_background: '',
  gender: 0,
  motto: ''
})

const genderOptions = [
  { label: '保密', value: 0, icon: '' as string, iconActive: '' as string },
  { label: '男', value: 1, icon: nanImg, iconActive: nanActiveImg },
  { label: '女', value: 2, icon: nvImg, iconActive: nvActiveImg }
]

const avatarDisplay = computed(() => normalizeImg(form.avatar))
const userBgDisplay = computed(() =>
  form.background_image ? normalizeImg(form.background_image) : defaultHomeBg.value
)
const accompanyBgDisplay = computed(() =>
  form.accompany_home_background ? normalizeImg(form.accompany_home_background) : defaultHomeBg.value
)

const syncFormFromUser = () => {
  const u = userinfo.value
  form.nickname = String(u.nickname || '')
  form.avatar = String(u.avatar || '')
  form.background_image = String(u.background_image || '')
  form.accompany_home_background = String(u.accompany_home_background || '')
  form.gender = Number(u.gender ?? 0)
  form.motto = String(u.motto || '')
}

watch(
  () => userinfo.value,
  () => syncFormFromUser(),
  { deep: true, immediate: true }
)

const saving = ref(false)

const parseUploadData = (raw: any) => {
  const fileData = raw?.file || raw || {}
  const url = String(fileData.url ?? '')
  const fullUrl = fileData.full_url != null ? String(fileData.full_url) : normalizeImg(url)
  return { relative: url, fullUrl }
}

const uploadAvatarFile = async (file: File) => {
  const raw: any = await request.upload('/api/ajax/upload', file)
  const { relative, fullUrl } = parseUploadData(raw)
  if (!relative) return { success: false, message: '上传失败' }
  form.avatar = relative
  return { success: true, url: fullUrl }
}

const uploadUserBgFile = async (file: File) => {
  const raw: any = await request.upload('/api/ajax/upload', file)
  const { relative, fullUrl } = parseUploadData(raw)
  if (!relative) return { success: false, message: '上传失败' }
  form.background_image = relative
  return { success: true, url: fullUrl }
}

const uploadAccompanyBgFile = async (file: File) => {
  const raw: any = await request.upload('/api/ajax/upload', file)
  const { relative, fullUrl } = parseUploadData(raw)
  if (!relative) return { success: false, message: '上传失败' }
  form.accompany_home_background = relative
  return { success: true, url: fullUrl }
}

const copyInviteCode = () => {
  const code = userinfo.value.invite_code
  if (code) copyText(String(code))
  else ElMessage.warning('暂无 ID')
}

const onSubmit = async () => {
  const info = userinfo.value || {}
  const nick = form.nickname.trim()
  if (!nick) {
    ElMessage.warning('请输入昵称')
    return
  }
  const serverNick = String(info.nickname || '').trim()
  if (!form.avatar) {
    ElMessage.warning('请上传头像')
    return
  }

  const isNicknameChanged = nick !== serverNick
  const isAvatarChanged = form.avatar !== String(info.avatar || '')
  const isBgChanged = form.background_image !== String(info.background_image || '')
  const isAccompanyBgChanged = form.accompany_home_background !== String(info.accompany_home_background || '')
  const isGenderChanged = Number(form.gender) !== Number(info.gender ?? 0)
  const isMottoChanged = form.motto !== String(info.motto || '')

  if (
    !isNicknameChanged &&
    !isAvatarChanged &&
    !isBgChanged &&
    !isAccompanyBgChanged &&
    !isGenderChanged &&
    !isMottoChanged
  ) {
    ElMessage.info('内容未发生更改，无需保存')
    return
  }

  const payload = {
    nickname: nick,
    avatar: form.avatar,
    background_image: form.background_image,
    accompany_home_background: form.accompany_home_background,
    gender: form.gender,
    motto: form.motto
  }

  saving.value = true
  try {
    await update_profile(payload as any)
    await userStore.refreshSession(true)
    syncFormFromUser()

    if (isAvatarChanged || isBgChanged || isAccompanyBgChanged) {
      const parts: string[] = []
      if (isAvatarChanged) parts.push('头像')
      if (isBgChanged) parts.push('背景图')
      if (isAccompanyBgChanged) parts.push('陪玩背景图')
      await ElMessageBox.alert(`保存成功，${parts.join('、')}已提交审核`, '提示', {
        confirmButtonText: '确定',
        customClass: 'pw-protocol-message-box'
      })
    } else {
      ElMessage.success('保存成功')
    }
  } finally {
    saving.value = false
  }
}

useSessionRefresh()

onMounted(async () => {
  await userStore.refreshSession(true)
})
</script>
