<template>
  <div class="h-full w-full rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6 overflow-hidden">
    <div class="flex h-full min-h-0 flex-col gap-4 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <custom-breadcrumb :items="breadcrumbItems" />
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div
        class="min-h-0 flex-1 overflow-y-auto rounded-[20px] border border-solid border-[#ECF4FF] bg-[#F4F9FF] px-8 py-8">
        <el-form
          ref="formRef"
          :model="form"
          :rules="rules"
          label-position="top"
          class="pw-settle-form max-w-[720px]"
          @submit.prevent>
          <el-form-item label="俱乐部名称" prop="club_name" required>
            <el-input
              v-model="form.club_name"
              placeholder="请输入俱乐部名称"
              clearable
              maxlength="80"
              :disabled="!isEdit" />
          </el-form-item>

          <el-form-item label="负责人姓名" prop="leader_name" required>
            <el-input
              v-model="form.leader_name"
              placeholder="请输入负责人姓名"
              clearable
              maxlength="40"
              :disabled="!isEdit" />
          </el-form-item>

          <el-form-item label="负责人手机号" prop="leader_mobile" required>
            <el-input
              v-model="form.leader_mobile"
              maxlength="11"
              placeholder="请输入负责人手机号"
              clearable
              :disabled="!isEdit" />
          </el-form-item>

          <el-form-item label="负责人邮箱" prop="leader_email" required>
            <el-input v-model="form.leader_email" placeholder="请输入负责人邮箱" clearable :disabled="!isEdit" />
          </el-form-item>

          <el-form-item label="俱乐部封面" prop="club_cover" required>
            <custom-upload ref="coverUploadRef" v-model="form.club_cover" :limit="1" :multiple="false" />
          </el-form-item>

          <el-form-item label="营业执照">
            <div class="pw-settle-upload-license">
              <custom-upload ref="licenseUploadRef" v-model="form.business_license" :limit="1" :multiple="false" />
            </div>
          </el-form-item>

          <el-button
            v-if="isEdit"
            class="!h-11 !min-w-[160px] !rounded-[10px] !border-0 !text-white"
            :loading="submitting"
            :style="{ backgroundColor: '#59A3FF' }"
            @click="onSubmit">
            提交审核
          </el-button>
        </el-form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'ProfileSettleClub' })

import type { FormInstance, FormRules } from 'element-plus'
import { ElMessage } from 'element-plus'
import { onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { apply_club, get_club_apply_detail, reapply_club } from '@/api/settle'
import { checkLogin, isMobileValid } from '@/utils/common'

const router = useRouter()
const formRef = ref<FormInstance>()
const coverUploadRef = ref<{ validate: () => boolean } | null>(null)
const licenseUploadRef = ref<{ validate: () => boolean } | null>(null)
const submitting = ref(false)
const isEdit = ref(true)
const auditStatus = ref('new')

const breadcrumbItems = [
  { label: '申请入驻', path: '/profile/settle' },
  { label: '俱乐部入驻', path: '' }
]

const form = reactive({
  club_name: '',
  leader_name: '',
  leader_mobile: '',
  leader_email: '',
  club_cover: [] as string[],
  business_license: [] as string[]
})

const rules: FormRules = {
  club_name: [{ required: true, message: '请输入俱乐部名称', trigger: 'blur' }],
  leader_name: [{ required: true, message: '请输入负责人姓名', trigger: 'blur' }],
  leader_mobile: [
    { required: true, message: '请输入负责人手机号', trigger: 'blur' },
    {
      validator: (_r, v, cb) => {
        if (!isMobileValid(String(v || ''))) cb(new Error('手机号格式不正确'))
        else cb()
      },
      trigger: 'blur'
    }
  ],
  leader_email: [
    { required: true, message: '请输入负责人邮箱', trigger: 'blur' },
    { type: 'email', message: '邮箱格式不正确', trigger: 'blur' }
  ],
  club_cover: [
    {
      validator: (_r, v, cb) => {
        if (!Array.isArray(v) || !v.length) cb(new Error('请上传俱乐部封面'))
        else cb()
      },
      trigger: 'change'
    }
  ]
}

/** 接口回填：字符串、逗号分隔、或历史对象数组 → 相对路径字符串数组 */
const toUploadList = (val?: unknown): string[] => {
  if (val == null || val === '') return []
  if (Array.isArray(val)) {
    return val
      .map(x => {
        if (typeof x === 'string') return x.trim()
        if (x && typeof x === 'object') {
          const o = x as Record<string, unknown>
          return String(o.responseUrl || o.url || '').trim()
        }
        return ''
      })
      .filter(Boolean)
  }
  const p = String(val).trim()
  if (!p) return []
  if (p.includes(','))
    return p
      .split(',')
      .map(s => s.trim())
      .filter(Boolean)
  return [p]
}

const pickLicensePath = () => (form.business_license?.[0] as string) || ''

const pickCoverPath = () => (form.club_cover?.[0] as string) || ''

const hydrate = (info: any) => {
  if (!info) return
  form.club_name = String(info.club_name || '')
  form.leader_name = String(info.leader_name || '')
  form.leader_mobile = String(info.leader_mobile || '')
  form.leader_email = String(info.leader_email || '')
  form.business_license = toUploadList(info.business_license)
  form.club_cover = toUploadList(info.club_cover || info.cover || info.logo || info.club_logo)

  const st = String(info.audit_status || 'new')
  auditStatus.value = st
  if (st === 'pending' || st === 'pass') isEdit.value = false
  else if (st === 'reject') isEdit.value = true
  else isEdit.value = true
}

const loadDetail = async () => {
  try {
    const data: any = await get_club_apply_detail()
    hydrate(data?.info || data)
  } catch {
    /* 新申请 */
  }
}

const onSubmit = async () => {
  if (!checkLogin()) return
  if (coverUploadRef.value?.validate() === false) return
  if (licenseUploadRef.value?.validate() === false) return

  await formRef.value?.validate(async valid => {
    if (!valid) return
    const payload: Record<string, unknown> = {
      club_name: form.club_name.trim(),
      leader_name: form.leader_name.trim(),
      leader_mobile: form.leader_mobile.trim(),
      leader_email: form.leader_email.trim(),
      club_cover: pickCoverPath(),
      business_license: pickLicensePath()
    }
    submitting.value = true
    try {
      if (auditStatus.value === 'reject') await reapply_club(payload)
      else await apply_club(payload)
      ElMessage.success('提交成功')
      router.replace({ path: '/profile/settle/result', query: { variant: 'club', audit: 'pending' } })
    } finally {
      submitting.value = false
    }
  })
}

onMounted(async () => {
  if (!checkLogin()) return
  await loadDetail()
})
</script>

<style scoped lang="scss">
.pw-settle-form :deep(.el-form-item__label) {
  color: #333;
  font-size: 18px;
  line-height: 22px;
  margin-bottom: 8px;
}
.pw-settle-form :deep(.el-form-item) {
  margin-bottom: 30px;
}
.pw-settle-form :deep(.el-input__wrapper) {
  border-radius: 14px !important;
  border: none !important;
  box-shadow: none !important;
  min-height: 54px;
}
.pw-settle-upload-license :deep(.el-upload--picture-card) {
  width: 280px;
  height: 140px;
}
.pw-settle-upload-license :deep(.el-upload-list--picture-card .el-upload-list__item) {
  width: 280px;
  height: 140px;
}
</style>
