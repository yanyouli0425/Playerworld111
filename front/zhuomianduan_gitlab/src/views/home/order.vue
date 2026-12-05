<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="flex h-full min-h-0 w-full flex-col gap-4 overflow-hidden">
      <div class="flex shrink-0 items-center justify-between gap-4">
        <el-input v-model="gameSearchKeyword" class="!w-[360px] el-input-height-48 el-input-radius-14" size="large"
          placeholder="请输入游戏名称" clearable @keyup.enter="onSearchGame" @clear="gameTypeExpanded = false">
          <template #prefix>
            <el-icon class="text-[#969799]">
              <Search />
            </el-icon>
          </template>
        </el-input>
        <custom-diamond-recharge />
      </div>

      <div class="min-h-0 flex-1 flex gap-4 overflow-hidden">
        <div
          class="flex min-h-0 w-[420px] shrink-0 flex-col overflow-hidden rounded-[16px] border border-[#D8D8D8] bg-white">
          <div class="min-h-0 flex-1 overflow-y-auto p-5" :class="{ 'pointer-events-none opacity-60': isOrderCreated }">
            <div class="flex flex-col gap-5">
              <div>
                <div class="mb-2 text-[14px] text-[#969799]">游戏类型</div>
                <div class="flex flex-wrap items-center gap-2">
                  <div v-for="g in displayedGameOptions" :key="g.value"
                    :class="gameTypeItemClass(form.gameId === g.value)" role="button" tabindex="0"
                    @click="!isOrderCreated && selectGame(g)">
                    <img v-if="g.icon" class="size-5 shrink-0 rounded object-cover" :src="g.icon" alt="" />
                    <span>{{ g.label }}</span>
                  </div>
                  <div v-if="showMoreGameTypes"
                    class="inline-flex h-8 shrink-0 cursor-pointer select-none items-center text-[13px] text-[#59A3FF] hover:underline"
                    role="button" tabindex="0" @click="gameTypeExpanded = !gameTypeExpanded">
                    {{ gameTypeExpanded ? '收起' : '展示更多游戏' }}
                  </div>
                </div>
                <p v-if="gameSearchKeyword.trim() && !filteredGameOptions.length"
                  class="mt-2 text-[13px] text-[#969799]">
                  未找到匹配的游戏
                </p>
              </div>

              <div>
                <div class="mb-2 text-[14px] text-[#969799]">性别要求</div>
                <div class="flex gap-2">
                  <div v-for="(g, idx) in genderOptions" :key="g.value" :class="pillClass(form.gender === idx)"
                    @click="!isOrderCreated && (form.gender = idx)">
                    {{ g.name }}
                  </div>
                </div>
              </div>

              <div>
                <div class="mb-2 text-[14px] text-[#969799]">陪玩类型</div>
                <el-select v-model="form.playTypeId" class="w-full" placeholder="请选择陪玩类型"
                  :disabled="isOrderCreated || !form.gameId" @change="onPlayTypeChange">
                  <el-option v-for="t in playTypeList" :key="t.id" :label="t.name" :value="t.id" />
                </el-select>
              </div>

              <div>
                <div class="mb-2 text-[14px] text-[#969799]">陪玩等级</div>
                <el-select v-model="form.levelId" class="w-full" placeholder="请选择陪玩等级"
                  :disabled="isOrderCreated || !form.playTypeId" @change="onLevelChange">
                  <el-option v-for="l in levelList" :key="l.id" :label="l.name" :value="l.id" />
                </el-select>
              </div>

              <div>
                <div class="mb-2 text-[14px] text-[#969799]">服务时长</div>
                <custom-positive-integer-stepper v-model="form.duration" :disabled="isOrderCreated" />
              </div>

              <div>
                <div class="mb-2 text-[14px] text-[#969799]">其他要求</div>
                <el-input v-model="form.remark" type="textarea" :rows="4" maxlength="200" show-word-limit
                  placeholder="如果有其他要求请输入" :disabled="isOrderCreated" />
              </div>
            </div>
          </div>

          <div class="shrink-0 border-t border-[#F0F0F0] p-4 flex flex-col gap-3">
            <div v-if="!isOrderCreated"
              class="w-full h-11 rounded-[12px] bg-[#59A3FF] text-white text-[14px] flex items-center justify-center cursor-pointer select-none hover:opacity-90"
              :class="{ 'opacity-50 cursor-not-allowed pointer-events-none': isSubmitting }" role="button" tabindex="0"
              @click="!isSubmitting && handleSubmit()">
              <el-icon v-if="isSubmitting" class="is-loading mr-1.5">
                <Loading />
              </el-icon>
              立即下单
            </div>
            <template v-else-if="isOrderExpired">
              <div
                class="w-full h-11 rounded-[12px] bg-[#59A3FF] text-white text-[14px] flex items-center justify-center cursor-pointer select-none hover:opacity-90"
                role="button" tabindex="0" @click="onReorder">
                派单完成
              </div>
            </template>
            <template v-else>
              <div v-if="list.length"
                class="w-full h-11 rounded-[12px] text-[14px] flex items-center justify-center cursor-pointer select-none"
                :class="selectedCount === 0
                  ? 'bg-[#59A3FF]/50 text-white cursor-not-allowed pointer-events-none'
                  : 'bg-[#59A3FF] text-white hover:opacity-90'" role="button" tabindex="0"
                @click="selectedCount > 0 && goConfirmOrder()">
                确认下单{{ selectedCount > 0 ? `（${selectedCount}人）` : '' }}
              </div>
              <div
                class="w-full h-11 rounded-[12px] bg-white border border-[#59A3FF] text-[#59A3FF] text-[14px] flex items-center justify-center cursor-pointer select-none hover:bg-[#EFF6FF]"
                :class="{ 'opacity-50 cursor-not-allowed pointer-events-none': isClosing }" role="button" tabindex="0"
                @click="!isClosing && (showCloseModal = true)">
                <el-icon v-if="isClosing" class="is-loading mr-1.5">
                  <Loading />
                </el-icon>
                关闭扣单
              </div>
            </template>
          </div>
        </div>

        <div ref="listPanelRef"
          class="min-h-0 flex-1 overflow-y-auto rounded-[16px] border border-[#D8D8D8] bg-white p-5">
          <template v-if="isOrderCreated || list.length">
            <div v-if="isOrderCreated && !isOrderExpired && expireCountdownText"
              class="mb-4 rounded-[10px] bg-[#FFF7E6] px-4 py-2 text-[13px] text-[#E6A23C]">
              派单剩余时间约 {{ expireCountdownText }}，请尽快选择陪玩下单
            </div>
            <div v-if="isOrderCreated && !list.length" class="flex flex-col items-center justify-center py-16">
              <img :src="paidanImg" class="w-[180px]" alt="" />
              <p class="mt-4 max-w-[360px] text-center text-[14px] leading-7 text-[#969799]">
                正在努力派单中，请在该页面稍等片刻
                <br />
                平均 {{ autoCloseTime }} 分钟内可派单完毕~
              </p>
            </div>

            <div v-if="list.length">
              <div class="mb-4 flex items-center justify-between">
                <span class="text-[14px] text-[#666]">可多选陪玩一起下单</span>
                <span class="text-[14px] text-[#59A3FF]">已选 {{ selectedCount }} 人</span>
              </div>

              <div v-for="item in list" :key="item.game_card_id"
                class="mb-4 flex cursor-pointer gap-4 rounded-[16px] border p-4 transition"
                :class="isSelected(item.game_card_id) ? 'border-[#59A3FF] bg-[#F8FBFF]' : 'border-[#ECF4FF] bg-white'"
                @click="toggleSelect(item)">
                <div class="relative size-[154px] shrink-0 overflow-hidden rounded-[12px] bg-[#EFF6FF]"
                  @click.stop="onDetail(item)">
                  <img class="h-full w-full object-cover" :src="normalizeImg(item.avatar)" alt="" />
                  <div v-if="item.game_card_type_name || item.game_card_level_name"
                    class="absolute left-0 top-0 rounded-br-[10px] bg-[#59A3FF] px-2 py-0.5 text-[11px] text-white">
                    {{ item.game_card_type_name }} {{ item.game_card_level_name }}
                  </div>
                  <div v-if="item.game_card_voice_intro" class="absolute bottom-1 left-2 right-2" @click.stop>
                    <custom-audio-bar :id="item.game_card_id" :voice="item.game_card_voice_intro"
                      :duration="item.game_card_voice_intro_duration" height="28px" radius="30px" :size="20" />
                  </div>
                </div>
                <div class="min-w-0 flex-1 flex flex-col justify-between gap-2  h-[154px]">
                  <div class="flex items-center gap-2">
                    <span class="truncate text-[16px] font-semibold text-[#333]">{{ item.nickname }}</span>
                    <img class="size-4 shrink-0" :src="genderIcon(item.gender)" alt="" />
                    <span class="text-[13px] text-[#969799] shrink-0">{{ item.age }}岁</span>
                  </div>
                  <div v-if="item.game_name" class=" flex min-w-0 items-center gap-1 text-[12px] text-[#59A3FF]">
                    <img v-if="gameIconSrc(item)" :src="gameIconSrc(item)" class="size-4 shrink-0 rounded object-cover"
                      alt="" />
                    <span class="truncate">{{ item.game_name }}</span>
                  </div>
                  <div
                    class=" inline-flex h-6 max-w-full w-max items-center overflow-hidden rounded-full border border-[#59A3FF] text-[12px] min-w-0">
                    <span class="shrink-0 bg-[#59A3FF] px-2 h-full flex-center text-white">{{
                      item.rating }}分</span>
                    <span class="truncate px-2 text-[#59A3FF] min-w-0">
                      {{ item.game_card_rank_tag }}
                    </span>
                  </div>
                  <p class=" truncate text-[12px] text-[#666]">{{ item.game_card_intro || '暂无简介' }}</p>
                  <div class="flex items-end justify-between">
                    <div class="text-[#FF4D4F]">
                      <span class="text-[18px] font-bold">{{ item.game_card_price }}</span>
                      <span class="text-[12px]"> 钻石 / {{ item.price_unit === 'hour' ? '小时' : '局' }}</span>
                    </div>
                    <span class="text-[13px] text-[#59A3FF]" @click.stop="onDetail(item)">查看详情</span>
                  </div>
                </div>
              </div>
            </div>
          </template>
          <div v-else class="flex h-full items-center justify-center text-[14px] text-[#969799]">
            填写左侧要求后点击「立即下单」开始派单
          </div>
        </div>
      </div>
    </div>

    <el-dialog v-model="showCloseModal" title="提示" width="400px">
      <p class="text-[14px] text-[#666]">确定要关闭扣单吗？</p>
      <template #footer>
        <el-button @click="showCloseModal = false">取消</el-button>
        <el-button type="primary" :loading="isCloseModalLoading" @click="handleCloseConfirm">确定</el-button>
      </template>
    </el-dialog>

    <el-dialog v-model="showReorderModal" title="提示" width="400px">
      <p class="text-[14px] text-[#666]">是否要重新下单？</p>
      <template #footer>
        <el-button @click="showReorderModal = false">取消</el-button>
        <el-button type="primary" @click="handleReorderConfirm">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'HomeOrder' })

import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { Loading, Search } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { get_accompany_type_list, get_game_list } from '@/api/accompany'
import { create_withhold_order, get_withhold_order_level_list } from '@/api/withhold'
import { useQuickWithholdOrder } from '@/composables/useQuickWithholdOrder'
import avatarCover from '@/assets/common/avatar.png'
import genderImg from '@/assets/common/gender.png'
import nanImg from '@/assets/common/nan.png'
import nvImg from '@/assets/common/nv.png'
import { flattenGamesFromTree, normalizeGameCategories } from '@/utils/gameCategory'
import { imageBase, normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { checkLogin } from '@/utils/common'
import { saveQuickOrderConfirm } from '@/utils/quickOrderSession'
import { resolveGameIconSrc } from '@/utils/gameDisplay'
import { assertCanStartQuickWithhold } from '@/utils/withholdDispatchGuard'

const STORAGE_KEY_QUICK_ORDER = 'quick_order_form_data'

const {
  listPanelRef,
  isOrderCreated,
  isOrderExpired,
  autoCloseTime,
  expireCountdownText,
  isSubmitting,
  isClosing,
  showCloseModal,
  isCloseModalLoading,
  showReorderModal,
  list,
  selectedCount,
  applyCreatedResult,
  restoreDispatchSession,
  handleCloseConfirm,
  onReorder,
  handleReorderConfirm,
  isSelected,
  toggleSelect,
  onDetail,
  buildConfirmPayload
} = useQuickWithholdOrder()

type GameOption = { label: string; value: string | number; icon?: string }

const router = useRouter()
const paidanImg = `${imageBase.replace(/\/$/, '')}/app-static/home/paidan.png`
const normalizeImg = (u?: string) => _normalizeImg(u || '', avatarCover)

const GAME_TYPE_PREVIEW_COUNT = 8

const gameSearchKeyword = ref('')
const gameTypeExpanded = ref(false)
const gameOptions = ref<GameOption[]>([])
const playTypeList = ref<{ id: number | string; name: string }[]>([])
const levelList = ref<{ id: number | string; name: string }[]>([])
const levelName = ref('')

const form = ref({
  gameId: '' as string | number,
  gameName: '',
  gender: 0,
  playTypeId: '' as string | number,
  playTypeName: '',
  levelId: '' as string | number,
  duration: 1,
  remark: ''
})

const genderOptions = [
  { name: '不限', value: 0 },
  { name: '男', value: 1 },
  { name: '女', value: 2 }
]

const filteredGameOptions = computed(() => {
  const kw = gameSearchKeyword.value.trim().toLowerCase()
  if (!kw) return gameOptions.value
  return gameOptions.value.filter(g => g.label.toLowerCase().includes(kw))
})

const displayedGameOptions = computed(() => {
  const opts = filteredGameOptions.value
  if (gameTypeExpanded.value || gameSearchKeyword.value.trim()) return opts
  return opts.slice(0, GAME_TYPE_PREVIEW_COUNT)
})

const showMoreGameTypes = computed(
  () => !gameSearchKeyword.value.trim() && filteredGameOptions.value.length > GAME_TYPE_PREVIEW_COUNT
)

const pillClass = (active: boolean) =>
  [
    'h-8 px-4 rounded-[10px] text-[14px] border flex items-center justify-center cursor-pointer select-none transition',
    active ? 'bg-[#59A3FF] border-[#59A3FF] text-white' : 'bg-white border-[#D8D8D8] text-[#969799] hover:bg-[#EFF6FF]'
  ].join(' ')

const gameTypeItemClass = (active: boolean) =>
  [
    'h-8 gap-1.5 px-2 text-[14px] flex items-center cursor-pointer select-none transition rounded-[8px]',
    active ? 'text-[#59A3FF] font-medium bg-[#EFF6FF]' : 'text-[#969799] hover:text-[#59A3FF]'
  ].join(' ')

const genderIcon = (gender: number) => {
  if (gender === 1) return nanImg
  if (gender === 2) return nvImg
  return genderImg
}

function gameIconSrc(item: Record<string, unknown>) {
  return resolveGameIconSrc(item)
}

function saveForm() {
  localStorage.setItem(
    STORAGE_KEY_QUICK_ORDER,
    JSON.stringify({ ...form.value, levelName: levelName.value })
  )
}

function loadForm() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY_QUICK_ORDER)
    if (!raw) return
    const saved = JSON.parse(raw)
    form.value = { ...form.value, ...saved }
    if (saved.levelName) levelName.value = saved.levelName
    if (form.value.gameId) void fetchPlayTypeList()
    if (form.value.gameId && form.value.playTypeId) {
      void fetchLevelList().then(() => {
        if (!levelName.value && form.value.levelId) {
          const matched = levelList.value.find(x => String(x.id) === String(form.value.levelId))
          if (matched) levelName.value = matched.name
        }
      })
    }
  } catch {
    /* ignore */
  }
}

async function loadGames() {
  try {
    const res: any = await get_game_list()
    const raw = res?.list || res?.data?.list || []
    const tabs = normalizeGameCategories(raw)
    const flat = flattenGamesFromTree(tabs)
    gameOptions.value = flat.map(g => ({
      label: String(g.name || ''),
      value: g.id,
      icon: g.icon ? normalizeImg(String(g.icon)) : undefined
    }))
  } catch {
    gameOptions.value = []
  }
}

function selectGame(g: GameOption) {
  if (String(form.value.gameId) === String(g.value)) return
  form.value.gameId = g.value
  form.value.gameName = g.label
  form.value.playTypeId = ''
  form.value.playTypeName = ''
  form.value.levelId = ''
  levelName.value = ''
  playTypeList.value = []
  levelList.value = []
  void fetchPlayTypeList()
}

async function fetchPlayTypeList() {
  if (!form.value.gameId) return
  try {
    const res: any = await get_accompany_type_list({ game_id: form.value.gameId })
    playTypeList.value = (res?.list || res?.data?.list || []).map((item: any) => ({
      id: item.id,
      name: item.name
    }))
  } catch {
    playTypeList.value = []
  }
}

function onPlayTypeChange(id: string | number) {
  const item = playTypeList.value.find(t => String(t.id) === String(id))
  form.value.playTypeName = item?.name || ''
  form.value.levelId = ''
  levelName.value = ''
  levelList.value = []
  void fetchLevelList()
}

async function fetchLevelList() {
  if (!form.value.gameId || !form.value.playTypeId) {
    levelList.value = []
    return
  }
  try {
    const res = await get_withhold_order_level_list({
      game_id: form.value.gameId,
      type_id: form.value.playTypeId
    })
    levelList.value = (res?.list || []).map((item: any) => ({
      id: item.id,
      name: item.level_name
    }))
  } catch {
    levelList.value = []
  }
}

function onLevelChange(id: string | number) {
  const item = levelList.value.find(l => String(l.id) === String(id))
  levelName.value = item?.name || ''
}

function validateForm(): string | null {
  if (!form.value.gameId) return '请选择游戏类型'
  if (!form.value.playTypeId) return '请选择陪玩类型'
  if (!form.value.levelId) return '请选择陪玩等级'
  return null
}

async function handleSubmit() {
  if (!checkLogin()) return
  const err = validateForm()
  if (err) {
    ElMessage.warning(err)
    return
  }
  const blockMsg = assertCanStartQuickWithhold()
  if (blockMsg) {
    ElMessage.warning(blockMsg)
    return
  }

  isSubmitting.value = true
  try {
    saveForm()
    const genderMap = ['none', 'male', 'female'] as const
    const res: any = await create_withhold_order({
      kind: 'accompany',
      game_id: form.value.gameId,
      gender_requirement: genderMap[form.value.gender],
      type_id: form.value.playTypeId,
      requirement: form.value.remark,
      level_id: form.value.levelId,
      duration: form.value.duration
    })

    await applyCreatedResult(res)
  } catch (e: any) {
    ElMessage.error(e?.message || '下单失败')
  } finally {
    isSubmitting.value = false
  }
}

function goConfirmOrder() {
  if (!selectedCount.value) {
    ElMessage.warning('请选择陪玩')
    return
  }
  saveQuickOrderConfirm(buildConfirmPayload(form.value))
  router.push({ name: 'home-order-confirm' })
}

function onSearchGame() {
  const kw = gameSearchKeyword.value.trim()
  if (!kw) return
  const matches = filteredGameOptions.value
  if (!matches.length) {
    ElMessage.warning('未找到匹配的游戏')
    return
  }
  if (isOrderCreated.value) return
  gameTypeExpanded.value = true
  selectGame(matches[0])
}

watch(gameSearchKeyword, kw => {
  if (kw.trim()) gameTypeExpanded.value = true
})

onMounted(() => {
  void loadGames()
  loadForm()
  void restoreDispatchSession()
})
</script>
