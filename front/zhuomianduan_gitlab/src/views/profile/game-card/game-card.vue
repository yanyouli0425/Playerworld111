<template>
  <div class="h-full w-full overflow-hidden rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6">
    <div class="flex h-full min-h-0 flex-col gap-4 overflow-hidden">
      <div
        class="flex min-h-0 flex-1 flex-col overflow-hidden rounded-[20px] border border-solid border-[#ECF4FF] bg-[#F4F9FF] p-6">
        <div v-if="pageLoading" class="flex flex-1 items-center justify-center py-20">
          <el-icon class="is-loading text-[#59A3FF]" :size="32"><Loading /></el-icon>
        </div>

        <template v-else-if="!cardList.length">
          <el-empty description="暂无游戏名片" class="flex-1 py-20" />
        </template>

        <template v-else>
          <!-- 顶部：游戏名片卡片横向选择 -->
          <div class="shrink-0 overflow-x-auto pb-2">
            <div class="flex min-w-min gap-4">
              <button
                v-for="item in cardList"
                :key="String(item.id)"
                type="button"
                class="flex w-[min(100%,320px)] shrink-0 gap-4 rounded-[14px] border bg-white p-4 text-left transition"
                :class="
                  String(selectedId) === String(item.id)
                    ? 'border-[#59A3FF] ring-2 ring-[#59A3FF]/25'
                    : 'border-[#E8E8E8] hover:border-[#59A3FF]/40'
                "
                @click="onSelectCard(item)">
                <div class="h-[100px] w-[80px] shrink-0 overflow-hidden rounded-[10px] bg-[#f5f5f5]">
                  <img
                    v-if="item.game_icon"
                    :src="normalizeImg(item.game_icon)"
                    alt=""
                    class="h-full w-full object-cover" />
                </div>
                <div class="min-w-0 flex-1 py-0.5">
                  <div class="truncate text-[15px] font-semibold text-[#333]">{{ item.game_name || '—' }}</div>
                  <div class="mt-1 line-clamp-2 text-[12px] text-[#666]">
                    最高段位：{{ item.rank_tag || '暂无段位' }}
                  </div>
                  <div class="mt-1 line-clamp-2 text-[12px] text-[#999]">
                    {{ item.intro || item.description || '这是游戏名片简介展示区域' }}
                  </div>
                  <div class="mt-2 text-[14px] font-semibold text-[#FF4D4F]">
                    <template v-if="showPrice(item)">¥ {{ item.price }} / {{ priceUnitLabel(item) }}起</template>
                    <span v-else class="text-[12px] font-normal text-[#999]">{{ priceAuditText(item) }}</span>
                  </div>
                </div>
              </button>
            </div>
          </div>

          <div v-loading="detailLoading" class="min-h-0 flex-1 overflow-y-auto pr-1">
            <el-alert
              v-if="isReadOnly"
              type="info"
              :closable="false"
              show-icon
              class="mb-4"
              title="接单价格正在审核中，暂不可编辑" />

            <el-form
              ref="formRef"
              :model="form"
              :rules="rules"
              label-position="top"
              class="pw-game-card-form max-w-[720px]"
              @submit.prevent>
              <el-form-item label="接单价格" prop="price" required>
                <div class="flex w-full items-stretch gap-2">
                  <el-input
                    v-model="form.price"
                    type="number"
                    :placeholder="pricePlaceholder"
                    clearable
                    class="flex-1"
                    :disabled="isReadOnly" />
                  <div
                    class="flex shrink-0 items-center rounded-[14px] bg-white px-4 text-[14px] text-[#333] shadow-sm">
                    {{ priceSuffix }}
                  </div>
                </div>
                <div
                  v-if="gameConfig.level_min_price && gameConfig.level_max_price"
                  class="mt-2 text-[12px] text-[#999]">
                  目前等级允许单价范围：¥ {{ gameConfig.level_min_price }} - ¥ {{ gameConfig.level_max_price }}
                </div>
              </el-form-item>

              <el-form-item label="段位标签" prop="rank_tag" required>
                <el-input
                  v-model="form.rank_tag"
                  placeholder="请输入段位标签"
                  clearable
                  maxlength="32"
                  :disabled="isReadOnly" />
              </el-form-item>

              <el-form-item label="名片介绍" prop="intro" required>
                <el-input
                  v-model="form.intro"
                  type="textarea"
                  :rows="5"
                  maxlength="300"
                  show-word-limit
                  placeholder="请介绍一下你对该游戏的理解吧~"
                  :disabled="isReadOnly" />
              </el-form-item>

              <!-- <el-form-item label="上传游戏主页图片" prop="home_image" required>
                <custom-upload ref="homeImageRef" v-model="form.home_image" :limit="1" :multiple="false" />
              </el-form-item> -->
              <el-form-item label="主页图片" prop="home_photos" required>
                <custom-upload ref="homePhotosRef" v-model="form.home_photos" :limit="9" />
                <div class="ml-4 text-[12px] text-[#999]">最多上传9张</div>
              </el-form-item>
              <el-form-item label="语音认证" prop="voice_intro" required>
                <custom-settle-voice
                  v-model="form.voice_intro"
                  v-model:duration="form.voice_intro_duration"
                  :readonly="isReadOnly" />
              </el-form-item>

              <div v-if="!isReadOnly" class="flex flex-wrap gap-4 pt-2">
                <el-button
                  class="!h-11 !min-w-[140px] !rounded-[10px] !border-0 !text-white"
                  :loading="saving && !upgradeMode"
                  :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
                  @click="onSave(false)">
                  保存
                </el-button>
                <el-button
                  class="!h-11 !min-w-[140px] !rounded-[10px] !border-0 !text-white"
                  :loading="saving && upgradeMode"
                  :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
                  @click="onSave(true)">
                  升级考核
                </el-button>
              </div>
            </el-form>
          </div>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'ProfileGameCard' })

import type { FormInstance, FormRules } from 'element-plus'
import { ElMessage } from 'element-plus'
import { Loading } from '@element-plus/icons-vue'
import { computed, onMounted, reactive, ref } from 'vue'
import { get_game_detail, get_game_card_detail, get_my_game_card_list, edit_game_card } from '@/api/accompany'
import { checkLogin } from '@/utils/common'
import { normalizeImg } from '@/utils/normalizeImg'

const breadcrumbItems = [
  { label: '游戏名片', path: '/profile/game-card' },
  { label: '我的游戏名片', path: '' }
]

const pageLoading = ref(true)
const detailLoading = ref(false)
const saving = ref(false)
const upgradeMode = ref(false)

const cardList = ref<any[]>([])
const selectedId = ref<string | number>('')
const currentGameId = ref<string | number>('')

const formRef = ref<FormInstance>()
const homeImageRef = ref<{ validate: () => boolean } | null>(null)
const homePhotosRef = ref<{ validate: () => boolean } | null>(null)

const gameConfig = reactive({
  level_min_price: 0,
  level_max_price: 0,
  price_unit: 'hour' as 'hour' | 'round' | string
})

const form = reactive({
  id: '' as string | number | '',
  game_id: '' as string | number | '',
  price: '',
  intro: '',
  rank_tag: '',
  home_image: [] as string[],
  voice_intro: '',
  voice_intro_duration: 0,
  home_photos: [] as string[],
  price_audit_status: '' as string
})

const isReadOnly = computed(() => form.price_audit_status === 'pending')

const priceSuffix = computed(() => (gameConfig.price_unit === 'round' ? '/ 局' : '/ 小时'))

const pricePlaceholder = computed(() => {
  if (gameConfig.level_min_price && gameConfig.level_max_price) {
    return `请输入${gameConfig.level_min_price}-${gameConfig.level_max_price}区间价格`
  }
  return '请输入接单价格'
})

const rules: FormRules = {
  price: [{ required: true, message: '请输入接单价格', trigger: 'blur' }],
  intro: [{ required: true, message: '请输入名片介绍', trigger: 'blur' }],
  rank_tag: [{ required: true, message: '请输入段位标签', trigger: 'blur' }],
  home_image: [
    {
      validator: (_r, _v, cb) => {
        if (!Array.isArray(form.home_image) || !form.home_image.length) cb(new Error('请上传游戏主页图片'))
        else cb()
      },
      trigger: 'change'
    }
  ],
  voice_intro: [{ required: true, message: '请完成语音认证', trigger: 'change' }],
  home_photos: [
    {
      validator: (_r, _v, cb) => {
        if (!Array.isArray(form.home_photos) || !form.home_photos.length) cb(new Error('请上传主页图片'))
        else cb()
      },
      trigger: 'change'
    }
  ]
}

const priceUnitLabel = (item: any) => (String(item?.price_unit || '') === 'round' ? '局' : '小时')

const showPrice = (item: any) =>
  (item?.price_audit_status === 'pass' || item?.price_audit_status === 'none') && Number(item?.price) > 0

const priceAuditText = (item: any) => {
  const m: Record<string, string> = {
    none: '待完善',
    pending: '待审核',
    pass: '已通过',
    reject: '已拒绝'
  }
  return m[String(item?.price_audit_status)] || ''
}

/** 详情回填：字符串、逗号分隔、或历史对象数组 → 相对路径字符串数组 */
const toUploadList = (val: unknown): string[] => {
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
  if (typeof val === 'string') {
    return val
      .split(',')
      .map(s => s.trim())
      .filter(Boolean)
  }
  return []
}

const loadCardList = async () => {
  const raw: any = await get_my_game_card_list({ page: 1, limit: 100 })
  const list = raw?.list ?? raw?.rows ?? raw?.data?.list ?? (Array.isArray(raw) ? raw : [])
  cardList.value = Array.isArray(list) ? list : []
}

const loadGameConfig = async (gameId: string | number) => {
  if (!gameId) return
  try {
    const raw: any = await get_game_detail({ id: gameId })
    const info = raw?.info ?? raw ?? {}
    gameConfig.price_unit = info.price_unit || 'hour'
    gameConfig.level_min_price = Number(info.level_min_price ?? 0) || 0
    gameConfig.level_max_price = Number(info.level_max_price ?? 0) || 0
  } catch {
    gameConfig.price_unit = 'hour'
    gameConfig.level_min_price = 0
    gameConfig.level_max_price = 0
  }
}

const applyDetail = (data: any) => {
  if (!data) return
  form.id = data.id ?? selectedId.value
  form.game_id = data.game_id ?? currentGameId.value
  form.price = data.price != null ? String(data.price) : ''
  form.intro = String(data.intro || '')
  form.rank_tag = String(data.rank_tag || '')
  form.home_image = toUploadList(data.home_image)
  form.voice_intro = String(data.voice_intro || '')
  form.voice_intro_duration = Number(data.voice_intro_duration || 0) || 0
  form.home_photos = toUploadList(data.home_photos)
  form.price_audit_status = String(data.price_audit_status || '')
}

const loadDetail = async (cardId: string | number) => {
  detailLoading.value = true
  try {
    const raw: any = await get_game_card_detail({ id: cardId })
    const info = raw?.info ?? raw?.data?.info ?? raw?.data ?? raw ?? {}
    applyDetail(info)
    currentGameId.value = info.game_id ?? form.game_id
    await loadGameConfig(currentGameId.value)
  } finally {
    detailLoading.value = false
  }
}

const onSelectCard = async (item: any) => {
  if (!item?.id) return
  if (String(selectedId.value) === String(item.id)) return
  selectedId.value = item.id
  currentGameId.value = item.game_id
  await loadDetail(item.id)
}

const onSave = async (isUpgrade: boolean) => {
  if (!checkLogin()) return
  if (isReadOnly.value) {
    ElMessage.warning('审核中不可提交')
    return
  }
  if (homeImageRef.value?.validate?.() === false) return
  if (homePhotosRef.value?.validate?.() === false) return
  if (!form.voice_intro) {
    ElMessage.warning('请录制语音介绍')
    return
  }

  await formRef.value?.validate(async valid => {
    if (!valid) return
    saving.value = true
    upgradeMode.value = isUpgrade
    try {
      const payload: Record<string, unknown> = {
        id: form.id,
        game_id: form.game_id,
        price: form.price,
        intro: form.intro,
        rank_tag: form.rank_tag,
        home_image: form.home_image,
        voice_intro: form.voice_intro,
        voice_intro_duration: form.voice_intro_duration,
        home_photos: form.home_photos
      }
      await edit_game_card(payload)
      if (isUpgrade) {
        ElMessage.success('升级考核申请已提交，请等待审核')
        form.price_audit_status = 'pending'
      } else {
        ElMessage.success('保存成功')
      }
      await loadCardList()
      const cur = cardList.value.find(c => String(c.id) === String(selectedId.value))
      if (cur) Object.assign(cur, { price: form.price, intro: form.intro, rank_tag: form.rank_tag })
    } finally {
      saving.value = false
      upgradeMode.value = false
    }
  })
}

onMounted(async () => {
  if (!checkLogin()) return
  pageLoading.value = true
  try {
    await loadCardList()
    if (cardList.value.length) {
      const first = cardList.value[0]
      selectedId.value = first.id
      await loadDetail(first.id)
    }
  } finally {
    pageLoading.value = false
  }
})
</script>

<style scoped lang="scss">
.pw-game-card-form :deep(.el-form-item__label) {
  color: #333;
  font-size: 16px;
  font-weight: 600;
  margin-bottom: 8px;
}
.pw-game-card-form :deep(.el-form-item) {
  margin-bottom: 22px;
}
.pw-game-card-form :deep(.el-input__wrapper),
.pw-game-card-form :deep(.el-textarea__inner) {
  border-radius: 14px !important;
  border: none !important;
  box-shadow: none !important;
  min-height: 48px;
}
</style>
