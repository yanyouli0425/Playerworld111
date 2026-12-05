<template>
  <div class="h-full w-full rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6 overflow-hidden">
    <div class="flex h-full min-h-0 flex-col gap-4 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <custom-breadcrumb :items="breadcrumbItems" />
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
          <el-form-item label="游戏技能" prop="game_id" required>
            <div
              class="flex h-[54px] w-full cursor-pointer items-center justify-between rounded-[14px] bg-white px-4"
              :class="isEdit ? '' : 'pointer-events-none opacity-80'"
              @click="openGameDialog">
              <div class="flex min-w-0 items-center gap-2">
                <img v-if="gameIcon" :src="normalizeImg(gameIcon)" class="h-8 w-8 rounded object-cover" alt="" />
                <span :class="gameName ? 'text-[#333]' : 'text-[#c0c4cc]'">
                  {{ gameName || '请选择游戏技能' }}
                </span>
              </div>
              <el-icon class="text-[#999]"><ArrowRight /></el-icon>
            </div>
          </el-form-item>

          <el-form-item label="陪玩类型" prop="type_id" required>
            <el-select
              v-model="form.type_id"
              placeholder="请选择陪玩类型"
              clearable
              filterable
              class="w-full"
              :disabled="!isEdit || !form.game_id"
              @change="onTypeSelectChange">
              <el-option v-for="t in typeList" :key="String(t.id)" :label="t.name" :value="t.id" />
            </el-select>
          </el-form-item>

          <el-form-item label="陪玩等级" prop="level_id" required>
            <el-select
              v-model="form.level_id"
              placeholder="请选择陪玩等级"
              clearable
              filterable
              class="w-full"
              :disabled="!isEdit || !form.type_id">
              <el-option v-for="l in levelOptions" :key="String(l.id)" :label="l.name" :value="l.id" />
            </el-select>
          </el-form-item>

          <el-form-item label="手机号" prop="mobile" required>
            <el-input v-model="form.mobile" maxlength="11" placeholder="请输入手机号" clearable :disabled="!isEdit" />
          </el-form-item>

          <el-form-item label="邮箱" prop="email" required>
            <el-input v-model="form.email" placeholder="请输入邮箱" clearable :disabled="!isEdit" />
          </el-form-item>

          <el-form-item label="生日" prop="birthday" required>
            <el-date-picker
              v-model="form.birthday"
              type="date"
              placeholder="请选择年月日"
              value-format="YYYY-MM-DD"
              class="!w-full"
              :disabled="!isEdit"
              :disabled-date="disableFutureDate"
              @change="onBirthdayChange" />
            <div class="text-[12px] text-[#999] mt-1">请填写真实出生日期，平台将用于年龄核验</div>
          </el-form-item>

          <el-form-item label="语音认证" prop="voice_auth" required>
            <custom-settle-voice
              v-model="form.voice_auth"
              v-model:duration="form.voice_auth_duration"
              :readonly="!isEdit" />
          </el-form-item>

          <el-form-item label="真人照片" prop="real_photo_array" required>
            <custom-upload ref="photoUploadRef" v-model="form.real_photo_array" :limit="1" :multiple="false" />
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

        <custom-game-category-picker
          v-model="gameDialogVisible"
          :categories="gameCategories"
          :selected-game-id="form.game_id"
          @select="onGamePicked" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'ProfileSettlePlayer' })

import type { FormInstance, FormRules } from 'element-plus'
import { ElMessage, ElMessageBox } from 'element-plus'
import { ArrowRight } from '@element-plus/icons-vue'
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { get_game_detail, get_game_list } from '@/api/accompany'
import { apply_accompany, get_apply_detail, reapply_accompany } from '@/api/settle'
import { checkLogin, isMobileValid } from '@/utils/common'
import { normalizeGameCategories, type GamePickerCategoryTab, type GamePickerRow } from '@/utils/gameCategory'
import { normalizeImg } from '@/utils/normalizeImg'

type IdName = { id: string | number; name: string }

const router = useRouter()
const formRef = ref<FormInstance>()
const photoUploadRef = ref<{ validate: () => boolean } | null>(null)
const submitting = ref(false)
const gameDialogVisible = ref(false)
const gameCategories = ref<GamePickerCategoryTab[]>([])
const typeList = ref<IdName[]>([])
const accompanyTypes = ref<any[]>([])
const gameName = ref('')
const gameIcon = ref('')
const isEdit = ref(true)
const auditStatus = ref<string | number>('')

const breadcrumbItems = [
  { label: '申请入驻', path: '/profile/settle' },
  { label: '陪玩入驻', path: '' }
]

const form = reactive({
  game_id: '' as string | number | '',
  type_id: '' as string | number | '',
  level_id: '' as string | number | '',
  mobile: '',
  email: '',
  birthday: '',
  voice_auth: '',
  voice_auth_duration: 0,
  real_photo_array: [] as string[]
})

const levelOptions = computed<IdName[]>(() => {
  const row = accompanyTypes.value.find(x => String(x.type_id ?? x.id) === String(form.type_id))
  return (row?.levels || []).map((l: any) => ({
    id: l.level_id ?? l.id,
    name: String(l.level_label ?? l.level_name ?? l.name ?? '')
  }))
})

const rules: FormRules = {
  game_id: [{ required: true, message: '请选择游戏技能', trigger: 'change' }],
  type_id: [{ required: true, message: '请选择陪玩类型', trigger: 'change' }],
  level_id: [{ required: true, message: '请选择陪玩等级', trigger: 'change' }],
  mobile: [
    { required: true, message: '请输入手机号', trigger: 'blur' },
    {
      validator: (_r, v, cb) => {
        if (!isMobileValid(String(v || ''))) cb(new Error('手机号格式不正确'))
        else cb()
      },
      trigger: 'blur'
    }
  ],
  email: [
    { required: true, message: '请输入邮箱', trigger: 'blur' },
    { type: 'email', message: '邮箱格式不正确', trigger: 'blur' }
  ],
  birthday: [{ required: true, message: '请选择生日', trigger: 'change' }],
  voice_auth: [{ required: true, message: '请录入语音认证', trigger: 'change' }],
  real_photo_array: [
    {
      validator: (_r, v, cb) => {
        if (!Array.isArray(v) || !v.length) cb(new Error('请上传真人照片'))
        else cb()
      },
      trigger: 'change'
    }
  ]
}

const isAdult = ref(true)

const getAge = (birthday: string): number => {
  if (!birthday) return 0
  const birth = new Date(birthday)
  const today = new Date()
  let age = today.getFullYear() - birth.getFullYear()
  const monthDiff = today.getMonth() - birth.getMonth()
  if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) age--
  return age
}

const checkAdult = (birthday: string): boolean => getAge(birthday) >= 18

const disableFutureDate = (date: Date) => date.getTime() > Date.now()

const onBirthdayChange = (val: string) => {
  if (!val) {
    isAdult.value = true
    return
  }
  isAdult.value = checkAdult(val)
  if (!isAdult.value) {
    ElMessageBox.alert(
      '根据国家相关法律法规，入驻陪玩需年满18周岁。请确认您填写的是真实出生日期，如有疑问请联系客服。',
      '温馨提示',
      { confirmButtonText: '我知道了', type: 'warning' }
    )
  }
}

const normalizeId = (val: unknown): string | number | '' => {
  if (val === undefined || val === null || val === '') return ''
  const n = Number(val)
  if (Number.isFinite(n)) return n
  if (typeof val === 'string' || typeof val === 'number') return val
  return ''
}

const onTypeSelectChange = () => {
  form.level_id = ''
}

const loadGameDetail = async (id: string | number) => {
  if (!id) return
  try {
    const raw: any = await get_game_detail({ id })
    const info = raw?.info ?? raw ?? {}
    accompanyTypes.value = info.accompany_types || []
    typeList.value = accompanyTypes.value.map((t: any) => ({
      id: t.type_id ?? t.id,
      name: String(t.type_label ?? t.type_name ?? t.name ?? '')
    }))
  } catch {
    accompanyTypes.value = []
    typeList.value = []
  }
}

const openGameDialog = () => {
  if (!isEdit.value) return
  gameDialogVisible.value = true
}

const onGamePicked = async (g: GamePickerRow) => {
  form.game_id = g.id
  gameName.value = String(g.name || '')
  gameIcon.value = String(g.icon || '')
  form.type_id = ''
  form.level_id = ''
  typeList.value = []
  await loadGameDetail(g.id)
}

const applyEditState = (info: any) => {
  const st = info?.audit_status ?? ''
  auditStatus.value = st
  if (st === 'pending' || st === 'pass') isEdit.value = false
  else if (st === 'reject') isEdit.value = true
  else isEdit.value = true
}

const hydrateFromInfo = async (info: any) => {
  if (!info) return
  const realPhoto = String(info.real_photo || '')
  form.game_id = normalizeId(info.game_id)
  form.type_id = normalizeId(info.type_id)
  form.level_id = normalizeId(info.level_id)
  form.mobile = String(info.mobile || '')
  form.email = String(info.email || '')
  form.birthday = String(info.birthday || '')
  if (form.birthday) isAdult.value = checkAdult(form.birthday)
  form.voice_auth = String(info.voice_auth || '')
  form.voice_auth_duration = Number(info.voice_auth_duration || 0) || 0
  form.real_photo_array = realPhoto
    ? realPhoto
        .split(',')
        .map((u: string) => u.trim())
        .filter(Boolean)
    : []

  gameName.value = String(info.game_name || '')
  gameIcon.value = String(info.game_icon || '')
  applyEditState(info)

  if (form.game_id) {
    await loadGameDetail(form.game_id)
  }
}

const loadGames = async () => {
  const raw: any = await get_game_list()
  const list: any[] = raw?.list || raw?.data?.list || []
  gameCategories.value = normalizeGameCategories(list)
}

const loadApply = async () => {
  try {
    const data: any = await get_apply_detail()
    const info = data?.info
    if (info) await hydrateFromInfo(info)
  } catch {
    /* 新申请 */
  }
}

const onSubmit = async () => {
  if (!checkLogin()) return
  if (!isAdult.value) {
    ElMessageBox.alert(
      '抱歉，您尚未年满18周岁，暂时无法申请入驻陪玩。请确认所填生日是否正确，如有疑问请联系客服。',
      '无法提交',
      { confirmButtonText: '我知道了', type: 'warning' }
    )
    return
  }
  if (photoUploadRef.value && photoUploadRef.value.validate() === false) return
  await formRef.value?.validate(async valid => {
    if (!valid) return
    const paths = (form.real_photo_array || []).filter((x): x is string => typeof x === 'string' && Boolean(x))
    const payload: Record<string, unknown> = {
      game_id: form.game_id,
      type_id: form.type_id,
      level_id: form.level_id,
      mobile: form.mobile.trim(),
      email: form.email.trim(),
      birthday: form.birthday,
      voice_auth: form.voice_auth,
      voice_auth_duration: form.voice_auth_duration,
      real_photo: paths.join(',')
    }
    submitting.value = true
    try {
      if (String(auditStatus.value) === 'reject') await reapply_accompany(payload)
      else await apply_accompany(payload)
      ElMessage.success('提交成功')
      router.replace({ path: '/profile/settle/result', query: { variant: 'player', audit: 'pending' } })
    } finally {
      submitting.value = false
    }
  })
}

onMounted(async () => {
  if (!checkLogin()) return
  await loadGames()
  await loadApply()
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
.pw-settle-form :deep(.el-input__wrapper),
.pw-settle-form :deep(.el-textarea__inner),
.pw-settle-form :deep(.el-select__wrapper) {
  border-radius: 14px !important;
  border: none !important;
  box-shadow: none !important;
  min-height: 54px;
}
.pw-settle-form :deep(.el-date-editor.el-input__wrapper) {
  width: 100%;
}
</style>
