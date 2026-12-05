<template>
  <div class="h-full w-full rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6 overflow-hidden">
    <div class="flex h-full min-h-0 flex-col gap-4 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <custom-breadcrumb :items="breadcrumbItems" />
        <custom-diamond-recharge class="shrink-0" />
      </div>
      <div
        class="min-h-0 flex-1 overflow-y-auto rounded-[20px] border border-solid border-[#ECF4FF] bg-[#F4F9FF] px-8 py-8">
        <div v-if="loading" class="flex h-full items-center justify-center">
          <el-icon class="is-loading text-[#59A3FF]" :size="32"><Loading /></el-icon>
        </div>

        <!-- 已认证状态 -->
        <div v-else-if="certStatus === 'pass'" class="flex h-full flex-col items-center justify-center gap-4">
          <img :src="successImg" alt="" class="h-28 w-28 object-contain" />
          <div class="text-[18px] font-semibold text-[#333]">已认证</div>
        </div>

        <!-- 认证失败状态 -->
        <div v-else-if="certStatus === 'reject'" class="flex h-full flex-col items-center justify-center gap-4">
          <img :src="failedImg" alt="" class="h-28 w-28 object-contain" />
          <div class="text-[18px] font-semibold text-[#333]">认证失败</div>
          <div v-if="rejectReason" class="w-full max-w-[420px] rounded-[12px] bg-[#FFF2F0] px-5 py-4 text-center">
            <div class="text-[14px] font-medium text-[#FF4D4F]">拒绝原因</div>
            <div class="mt-2 text-[13px] leading-relaxed text-[#FF4D4F]">{{ rejectReason }}</div>
          </div>
          <el-button
            class="!mt-4 !h-11 !min-w-[160px] !rounded-[10px] !border-0 !text-white"
            :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
            @click="onReapply">
            重新认证
          </el-button>
        </div>

        <!-- 审核中状态 -->
        <div v-else-if="certStatus === 'pending'" class="flex h-full flex-col items-center justify-center gap-4">
          <img :src="successImg" alt="" class="h-28 w-28 object-contain" />
          <div class="text-[18px] font-semibold text-[#333]">认证审核中</div>
          <div class="text-[14px] text-[#666]">您的技能认证已提交，请耐心等待审核结果</div>
        </div>

        <!-- 表单状态 -->
        <template v-else>
          <el-form
            ref="formRef"
            :model="formData"
            :rules="formRules"
            label-position="top"
            class="pw-skill-form max-w-[720px]"
            @submit.prevent>
            <!-- 游戏技能 Tabs -->
            <el-form-item label="游戏技能" required>
              <div class="flex flex-wrap gap-3">
                <div
                  v-for="game in displayGames"
                  :key="String(game.id)"
                  class="flex h-10 cursor-pointer select-none items-center justify-center rounded-[10px] border px-5 text-[13px] transition"
                  :class="
                    String(selectedGameId) === String(game.id)
                      ? 'border-[#59A3FF] bg-[#59A3FF] text-white'
                      : 'border-[#D8D8D8] bg-white text-[#333] hover:border-[#59A3FF]'
                  "
                  @click="onGameTabClick(game)">
                  {{ game.name }}
                </div>
                <div
                  class="flex h-10 cursor-pointer select-none items-center justify-center rounded-[10px] border border-dashed border-[#59A3FF] bg-white px-5 text-[13px] text-[#59A3FF] transition hover:bg-[#F0F8FF]"
                  @click="gameDialogVisible = true">
                  更多游戏
                </div>
              </div>
            </el-form-item>

            <!-- 陪玩类型 -->
            <el-form-item label="陪玩类型" prop="type_id" required>
              <el-select
                v-model="formData.type_id"
                placeholder="请选择陪玩类型"
                clearable
                filterable
                class="w-full"
                :disabled="!selectedGameId"
                @change="onTypeChange">
                <el-option v-for="t in typeList" :key="String(t.id)" :label="t.name" :value="t.id" />
              </el-select>
            </el-form-item>

            <!-- 陪玩等级（与接口 levels 一致，原「段位」） -->
            <el-form-item v-if="levelList.length" label="陪玩等级" prop="level_id" required>
              <el-select
                v-model="formData.level_id"
                placeholder="请选择陪玩等级"
                clearable
                filterable
                class="w-full"
                :disabled="!formData.type_id">
                <el-option v-for="lv in levelList" :key="String(lv.id)" :label="lv.name" :value="lv.id" />
              </el-select>
            </el-form-item>

            <!-- 动态表单项 -->
            <template v-for="(item, idx) in formConfig" :key="idx">
              <el-form-item
                v-if="item.type === 'text'"
                :label="item.name"
                :prop="item.name"
                :required="item.required == 1">
                <el-input v-model="formData[item.name]" :placeholder="'请输入' + item.name" clearable maxlength="100" />
              </el-form-item>

              <el-form-item
                v-if="item.type === 'textarea'"
                :label="item.name"
                :prop="item.name"
                :required="item.required == 1">
                <el-input
                  v-model="formData[item.name]"
                  type="textarea"
                  :rows="4"
                  :placeholder="'请输入' + item.name"
                  maxlength="300"
                  show-word-limit />
              </el-form-item>

              <el-form-item
                v-if="item.type === 'select'"
                :label="item.name"
                :prop="item.name"
                :required="item.required == 1">
                <el-select
                  v-model="formData[item.name]"
                  :placeholder="'请选择' + item.name"
                  clearable
                  filterable
                  class="w-full">
                  <el-option
                    v-for="(opt, oi) in item.options || []"
                    :key="oi"
                    :label="typeof opt === 'string' ? opt : opt"
                    :value="typeof opt === 'string' ? opt : opt" />
                </el-select>
              </el-form-item>

              <el-form-item
                v-if="item.type === 'image'"
                :label="item.name"
                :prop="item.name"
                :required="item.required == 1">
                <custom-upload ref="uploadRefs" v-model="formData[item.name]" :limit="3" />
                <!-- <div class="text-[12px] text-[#999] ml-4">1、图片保持清晰完整 2、包含本人ID 3、当前赛季多少钻石；</div> -->
              </el-form-item>
            </template>

            <el-button
              class="!h-11 !min-w-[160px] !rounded-[10px] !border-0 !text-white"
              :loading="submitting"
              :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
              @click="onSubmit">
              提交认证
            </el-button>
          </el-form>
        </template>

        <!-- 游戏分类选择弹窗 -->
        <custom-game-category-picker
          v-model="gameDialogVisible"
          :categories="gameCategories"
          :selected-game-id="selectedGameId"
          @select="onGamePicked" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'ProfileSkillCert' })

import type { FormInstance, FormRules } from 'element-plus'
import { ElMessage } from 'element-plus'
import { Loading } from '@element-plus/icons-vue'
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { get_game_list, get_game_detail, get_game_auth_detail, apply_game_auth } from '@/api/accompany'
import { checkLogin } from '@/utils/common'
import { normalizeGameCategories, type GamePickerCategoryTab, type GamePickerRow } from '@/utils/gameCategory'
import successImg from '@/assets/common/success.png'
import failedImg from '@/assets/common/failed.png'

type IdName = { id: string | number; name: string }
type FormConfigItem = {
  name: string
  type: 'text' | 'textarea' | 'select' | 'image'
  required?: number | boolean
  options?: string[]
}

const DEFAULT_GAME_NAMES = ['三角洲行动', '英雄联盟', '永劫无间', '帝国时代']

const route = useRoute()
const router = useRouter()
const formRef = ref<FormInstance>()
const uploadRefs = ref<any[]>([])
const loading = ref(true)
const submitting = ref(false)
const gameDialogVisible = ref(false)

const breadcrumbItems = [
  { label: '技能认证', path: '/profile/skill' },
  { label: '技能编辑', path: '' }
]

const allGameList = ref<IdName[]>([])
const gameCategories = ref<GamePickerCategoryTab[]>([])
const selectedGameId = ref<string | number>('')
const typeList = ref<IdName[]>([])
const levelList = ref<IdName[]>([])
const accompanyTypes = ref<any[]>([])
const formConfig = ref<FormConfigItem[]>([])
const authId = ref<string | number>('')

const certStatus = ref<'' | 'pass' | 'reject' | 'pending'>('')
const rejectReason = ref('')

const displayGames = computed(() => {
  const defaults = allGameList.value.filter(g => DEFAULT_GAME_NAMES.some(n => String(g.name).includes(n)))
  if (selectedGameId.value) {
    const sel = allGameList.value.find(g => String(g.id) === String(selectedGameId.value))
    if (sel && !defaults.find(d => String(d.id) === String(sel.id))) {
      defaults.push(sel)
    }
  }
  return defaults.length ? defaults : allGameList.value.slice(0, 6)
})

const formData = reactive<Record<string, any>>({
  type_id: '',
  level_id: ''
})

const formRules = computed<FormRules>(() => {
  const r: FormRules = {
    type_id: [{ required: true, message: '请选择陪玩类型', trigger: 'change' }]
  }
  if (levelList.value.length) {
    r.level_id = [{ required: true, message: '请选择陪玩等级', trigger: 'change' }]
  }
  for (const item of formConfig.value) {
    if (item.required == 1) {
      r[item.name] = [
        {
          required: true,
          message: `请${item.type === 'select' || item.type === 'image' ? '选择' : '输入'}${item.name}`,
          trigger: item.type === 'select' || item.type === 'image' ? 'change' : 'blur'
        }
      ]
    }
  }
  return r
})

const resetDynamic = () => {
  const keepKeys = new Set(['type_id', 'level_id'])
  Object.keys(formData).forEach(key => {
    if (!keepKeys.has(key)) delete formData[key]
  })
  formData.level_id = ''
  levelList.value = []
  formConfig.value = []
}

const applyFormConfig = (config: any[]) => {
  formConfig.value = (config || []) as FormConfigItem[]
  for (const item of formConfig.value) {
    if (formData[item.name] === undefined) {
      formData[item.name] = item.type === 'image' ? [] : ''
    }
  }
}

const setFormConfigByTypeId = (typeId: string | number) => {
  resetDynamic()
  const type = accompanyTypes.value.find((t: any) => String(t.type_id ?? t.id) === String(typeId))
  applyFormConfig(type?.form_config || [])
  levelList.value = (type?.levels || []).map((l: any) => ({
    id: l.level_id ?? l.id,
    name: String(l.level_label ?? l.level_name ?? l.name ?? '')
  }))
}

const onTypeChange = (val: string | number) => {
  if (val) setFormConfigByTypeId(val)
  else resetDynamic()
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

const onGameTabClick = async (game: IdName) => {
  if (String(selectedGameId.value) === String(game.id)) return
  selectedGameId.value = game.id
  formData.type_id = ''
  resetDynamic()
  typeList.value = []
  await loadGameDetail(game.id)
}

const onGamePicked = async (g: GamePickerRow) => {
  gameDialogVisible.value = false
  selectedGameId.value = g.id
  formData.type_id = ''
  resetDynamic()
  typeList.value = []
  await loadGameDetail(g.id)
}

const loadGames = async () => {
  try {
    const raw: any = await get_game_list()
    const list: any[] = raw?.list || raw?.data?.list || raw || []
    gameCategories.value = normalizeGameCategories(list)
    allGameList.value = list.flatMap((cat: any) => {
      if (Array.isArray(cat?.children) && cat.children.length) {
        return cat.children.map((g: any) => ({ id: g.id, name: g.name }))
      }
      if (cat?.id && cat?.name) return [{ id: cat.id, name: cat.name }]
      return []
    })
  } catch {
    allGameList.value = []
    gameCategories.value = []
  }
}

const loadAuthDetail = async () => {
  if (!authId.value) return
  try {
    const raw: any = await get_game_auth_detail({ id: authId.value })
    const info = raw?.info ?? raw ?? {}
    const status = String(info.audit_status || info.status || '')
    if (status === 'pass' || status === '1') {
      certStatus.value = 'pass'
      return
    }
    if (status === 'pending' || status === '0') {
      certStatus.value = 'pending'
      return
    }
    if (status === 'reject' || status === '2') {
      certStatus.value = 'reject'
      rejectReason.value = String(info.remark || info.reject_reason || '')
      return
    }
    if (info.game_id) {
      selectedGameId.value = info.game_id
      await loadGameDetail(info.game_id)
    }
    if (info.type_id) {
      formData.type_id = info.type_id
      setFormConfigByTypeId(info.type_id)
    }
    if (info.level_id) formData.level_id = info.level_id
    if (info.form_data && typeof info.form_data === 'object') {
      for (const key in info.form_data) {
        formData[key] = info.form_data[key]
      }
    }
  } catch {
    /* ignore */
  }
}

const onReapply = () => {
  certStatus.value = ''
  rejectReason.value = ''
}

const onSubmit = async () => {
  if (!checkLogin()) return
  if (!selectedGameId.value) {
    ElMessage.warning('请选择游戏技能')
    return
  }

  if (uploadRefs.value?.length) {
    for (const u of uploadRefs.value) {
      if (u?.validate && u.validate() === false) return
    }
  }

  await formRef.value?.validate(async valid => {
    if (!valid) return

    const dynamicData: Record<string, any> = {}
    for (const item of formConfig.value) {
      let val = formData[item.name]
      if (item.type === 'image' && Array.isArray(val)) {
        val = val.filter((x: unknown) => typeof x === 'string' && x)
      }
      dynamicData[item.name] = val
    }

    const payload: Record<string, unknown> = {
      game_id: selectedGameId.value,
      type_id: formData.type_id,
      level_id: formData.level_id || undefined,
      form_data: dynamicData
    }

    submitting.value = true
    try {
      await apply_game_auth(payload)
      certStatus.value = 'pending'
    } finally {
      submitting.value = false
    }
  })
}

onMounted(async () => {
  if (!checkLogin()) return
  loading.value = true
  try {
    await loadGames()
    const qGameId = route.query.game_id
    const qId = route.query.id
    if (qId) authId.value = String(qId)
    if (qGameId) {
      selectedGameId.value = String(qGameId)
      await loadGameDetail(String(qGameId))
    } else if (allGameList.value.length) {
      const first = displayGames.value[0] ?? allGameList.value[0]
      if (first && first.id !== '' && first.id != null) {
        selectedGameId.value = first.id
        await loadGameDetail(first.id)
      }
    }
    if (authId.value) await loadAuthDetail()
  } finally {
    loading.value = false
  }
})
</script>

<style scoped lang="scss">
.pw-skill-form :deep(.el-form-item__label) {
  color: #333;
  font-size: 18px;
  line-height: 22px;
  margin-bottom: 8px;
}
.pw-skill-form :deep(.el-form-item) {
  margin-bottom: 30px;
}
.pw-skill-form :deep(.el-input__wrapper),
.pw-skill-form :deep(.el-textarea__inner),
.pw-skill-form :deep(.el-select__wrapper) {
  border-radius: 14px !important;
  border: none !important;
  box-shadow: none !important;
  min-height: 54px;
}
</style>
