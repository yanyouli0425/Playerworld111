<template>
<div
  class="pw-vip-page flex h-full min-h-0 w-full flex-col overflow-hidden rounded-[22px] border border-solid border-[#ECF4FF] bg-[#59A3FF]/20 p-6">
  <!-- 顶部：钻石充值（固定，不参与下方滚动） -->
  <div class="mb-4 flex shrink-0 items-center justify-end">
    <custom-diamond-recharge class="shrink-0" />
  </div>

  <!-- 下方主体：白底容器内整体纵向滚动 -->
  <div class="flex min-h-0 flex-1 flex-col overflow-hidden rounded-[20px] bg-white">
    <div v-loading="pageLoading" class="pw-vip-scroll min-h-0 flex-1 overflow-x-hidden overflow-y-auto p-4">
      <div class="pw-vip-layout flex items-start gap-5">
        <!-- 左侧：固定宽度 -->
        <aside class="pw-vip-left flex shrink-0 flex-col gap-4">
          <!-- 等级卡片轮播 -->
          <div class="shrink-0">
            <el-carousel v-if="priceList.length" :key="carouselKey" class="pw-vip-carousel" :initial-index="activeIndex"
              height="160px" indicator-position="outside" :autoplay="false" :loop="false" arrow="never"
              @change="onCarouselChange">
              <el-carousel-item v-for="(item, index) in priceList" :key="item.id ?? index">
                <div class="pw-vip-card relative w-full overflow-hidden rounded-[14px]">
                  <img :src="vipCardImage(index)" alt=""
                    class="absolute inset-0 h-full w-full object-cover object-center" />
                  <div
                    class="absolute inset-0 z-[2] box-border flex h-full w-[62%] flex-col lg:px-6 2xl:px-12 4xl:px-12 lg:pt-5 2xl:pt-8 4xl:pt-12">
                    <div class="text-[26px] font-bold leading-tight" :style="titleStyle(index)">
                      {{ cardTierName(item, index) }}会员
                    </div>
                    <div class="mt-1 text-[13px]" :style="{ color: levelTheme(index).subtitle }">
                      Level {{ index + 1 }} Member
                    </div>

                    <div v-if="cardState(index) === 'unlocked'" class="mt-6 flex items-center gap-2">
                      <img :src="untieIcon" alt="" class="size-5 object-contain" />
                      <span class="text-[13px]" :style="{ color: levelTheme(index).subtitle }">
                        {{ currentLevelName }}权益已解锁
                      </span>
                    </div>

                    <template v-else-if="cardState(index) === 'current'">
                      <div class="mt-5 text-[13px] font-medium" :style="textStyle(index)">{{ displayExp }}exp</div>
                      <div class="vip-progress-track mt-2 overflow-hidden rounded-full">
                        <div class="vip-progress-bar h-full rounded-full transition-all duration-300"
                          :style="progressStyle(index)" />
                      </div>
                      <div class="mt-2 text-[13px]" :style="textStyle(index)">
                        距离下一等级还剩{{ remainExp }}经验
                      </div>
                    </template>

                    <div v-else class="mt-6 flex items-center gap-2">
                      <img :src="lockIcon(index)" alt="" class="size-5 object-contain" />
                      <span class="text-[13px]" :style="textStyle(index)">暂未解锁</span>
                    </div>
                  </div>
                </div>
              </el-carousel-item>
            </el-carousel>
            <el-empty v-else description="暂无会员等级" :image-size="80" class="py-10" />
          </div>

          <!-- 会员升级规则 -->
          <div class="flex flex-col p-1 pt-0">
            <div class="mb-4 flex shrink-0 items-center gap-2">
              <img :src="iconVip" alt="" class="size-6 object-contain" />
              <h2 class="text-[18px] font-bold text-[#333]">会员升级规则</h2>
            </div>

            <div v-if="levelList.length" class="mb-5 overflow-hidden rounded-[12px] border border-[#EEEEEE]">
              <div class="flex h-10 items-center bg-[#70B5FF] text-[14px] font-bold text-white">
                <div class="w-[120px] shrink-0 text-center">会员等级</div>
                <div class="h-10 w-px shrink-0 bg-white/80" />
                <div class="flex-1 text-center">累计消费区间（钻石）</div>
              </div>
              <div v-for="(row, idx) in levelList" :key="String(row.id ?? idx)"
                class="flex h-10 items-center text-[14px]" :class="idx % 2 === 1 ? 'bg-[#F5F7FA]' : 'bg-white'">
                <div class="w-[120px] shrink-0 text-center text-[#333]">{{ row.name }}</div>
                <div class="h-10 w-px shrink-0 bg-[#EEEEEE]" />
                <div class="flex-1 text-center text-[#666]">{{ row.range }}</div>
              </div>
            </div>

            <div v-if="descriptionHtml">
              <div class="mb-2 flex items-center gap-2">
                <span class="size-2 shrink-0 rounded-full bg-[#59A3FF]" />
                <span class="text-[14px] font-bold text-[#333]">升级规则说明</span>
              </div>
              <div class="protocol-rich text-[13px] leading-relaxed text-[#666]" v-html="descriptionHtml" />
            </div>
          </div>
        </aside>

        <!-- 右侧：自适应剩余宽度 -->
        <section class="pw-vip-right min-w-0 flex-1 rounded-[20px] bg-[#F5FAFE] p-5">
          <h3 class="mb-3 text-[16px] font-bold text-[#333]">会员专属特权</h3>

          <div v-if="activeBenefits.length" class="mb-5 grid shrink-0 grid-cols-3 gap-3 xl:grid-cols-6">
            <div v-for="(item, index) in activeBenefits" :key="String(item.id ?? index)"
              class="flex flex-col items-center gap-2 rounded-[15px] bg-white p-2">
              <div class="flex size-14 items-center justify-center rounded-full">
                <img :src="benefitIcon(item.image)" alt="" class="size-11 object-contain" @error="onBenefitImgError" />
              </div>
              <span class="text-center text-[12px] leading-tight text-[#333]">{{ item.name }}</span>
            </div>
          </div>
          <el-empty v-else description="暂无会员特权" :image-size="72" class="shrink-0 py-6" />

          <div>
            <h3 class="mb-3 text-[16px] font-bold text-[#333]">会员权益详细说明</h3>
            <div class="flex flex-col gap-4">
              <div v-for="(item, index) in activeBenefits" :key="`desc-${item.id ?? index}`"
                class="flex gap-3 rounded-[15px] bg-white px-4 py-3">
                <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-white">
                  <img :src="benefitIcon(item.image)" alt="" class="size-11 object-contain"
                    @error="onBenefitImgError" />
                </div>
                <div class="min-w-0 flex-1">
                  <div class="text-[14px] font-bold text-[#333]">{{ item.name }}</div>
                  <p class="mt-1 text-[12px] leading-relaxed text-[#999]">
                    {{ item.description || '暂无说明' }}
                  </p>
                </div>
              </div>
              <p v-if="!activeBenefits.length && !pageLoading" class="text-[13px] text-[#999]">暂无权益说明</p>
            </div>
          </div>
        </section>
      </div>
    </div>
  </div>
</div>
</template>

<script setup lang="ts">
defineOptions({ name: 'ProfileVip' })

import { computed, onMounted, ref, watch } from 'vue'
import { useUserStore } from '@/stores/user'
import { get_vip_list } from '@/api/vip'
import { get_agreement_detail } from '@/api/user'
import { normalizeImg } from '@/utils/normalizeImg'
import { useSessionRefresh } from '@/composables/useSessionRefresh'
import {
  calcProgressPercent,
  calcRemainExp,
  computeVipProgress,
  getDisplayConsumedDiamonds,
  getCurrentTierDisplayName,
  getCardState,
  getLevelTheme,
  getProgressBarStyle,
  getTextStyle,
  getTierName,
  getTitleStyle,
  mapVipListToLevels,
  resolveUserLevelIndex,
  sortPriceList,
  type VipPriceItem
} from '@/utils/vipLevel'

import iconVip from '@/assets/profile/vip/icon_vip.png'
import untieIcon from '@/assets/profile/vip/untie.png'
import vip1 from '@/assets/profile/vip/vip_1.png'
import vip2 from '@/assets/profile/vip/vip_2.png'
import vip3 from '@/assets/profile/vip/vip_3.png'
import vip4 from '@/assets/profile/vip/vip_4.png'
import vip5 from '@/assets/profile/vip/vip_5.png'
import vip6 from '@/assets/profile/vip/vip_6.png'
import vip7 from '@/assets/profile/vip/vip_7.png'
import lock1 from '@/assets/profile/vip/lock_1.png'
import lock2 from '@/assets/profile/vip/lock_2.png'
import lock3 from '@/assets/profile/vip/lock_3.png'
import lock4 from '@/assets/profile/vip/lock_4.png'
import lock5 from '@/assets/profile/vip/lock_5.png'
import lock6 from '@/assets/profile/vip/lock_6.png'
import lock7 from '@/assets/profile/vip/lock_7.png'

const UPGRADE_RULE_PROTOCOL_ID = 12

const VIP_CARDS = [vip1, vip2, vip3, vip4, vip5, vip6, vip7]
const LOCK_ICONS = [lock1, lock2, lock3, lock4, lock5, lock6, lock7]

const userStore = useUserStore()
const pageLoading = ref(false)
const priceList = ref<VipPriceItem[]>([])
const activeIndex = ref(0)
const carouselKey = ref(0)
const levelList = ref<Array<{ id: string | number; name: string; range: string }>>([])
const descriptionHtml = ref('')

const vipinfo = computed(() => userStore.vipinfo || {})

const activePrice = computed(() => priceList.value[activeIndex.value] || {})
const activeBenefits = computed(() => activePrice.value?.benefits || [])

const userLevelIndex = computed(() => resolveUserLevelIndex(priceList.value, vipinfo.value))

const isUserMaxLevel = computed(() => {
  if (userLevelIndex.value < 0 || !priceList.value.length) return false
  return userLevelIndex.value >= priceList.value.length - 1
})

const vipProgress = computed(() => computeVipProgress(vipinfo.value))
const currentExp = computed(() => vipProgress.value.currentExp)
const displayExp = computed(() => getDisplayConsumedDiamonds(vipinfo.value, isUserMaxLevel.value))
const currentLevelName = computed(() => vipProgress.value.currentLevelName)

const progressPercent = computed(() =>
  calcProgressPercent(vipinfo.value, isUserMaxLevel.value)
)

const remainExp = computed(() => calcRemainExp(vipinfo.value, isUserMaxLevel.value))

const benefitFallback =
  'data:image/svg+xml,' +
  encodeURIComponent(
    '<svg xmlns="http://www.w3.org/2000/svg" width="44" height="44" viewBox="0 0 44 44"><rect width="44" height="44" rx="22" fill="#EFF6FF"/><text x="22" y="26" text-anchor="middle" fill="#59A3FF" font-size="11">特权</text></svg>'
  )

function vipCardImage(index: number) {
  return VIP_CARDS[Math.min(Math.max(index, 0), VIP_CARDS.length - 1)]
}

function lockIcon(index: number) {
  return LOCK_ICONS[Math.min(Math.max(index, 0), LOCK_ICONS.length - 1)]
}

function levelTheme(index: number) {
  return getLevelTheme(index)
}

function titleStyle(index: number) {
  return getTitleStyle(index)
}

function textStyle(index: number) {
  return getTextStyle(index)
}

function progressStyle(index: number) {
  return getProgressBarStyle(index, progressPercent.value)
}

function cardState(index: number) {
  return getCardState(index, userLevelIndex.value, isUserMaxLevel.value)
}

function cardTierName(item: VipPriceItem, index: number) {
  if (cardState(index) === 'current') {
    return getCurrentTierDisplayName(vipinfo.value, item)
  }
  return getTierName(item)
}

function benefitIcon(path?: string) {
  const url = normalizeImg(String(path || ''))
  return url || benefitFallback
}

function onBenefitImgError(e: Event) {
  const img = e.target as HTMLImageElement
  if (img && img.src !== benefitFallback) img.src = benefitFallback
}

function onCarouselChange(index: number) {
  activeIndex.value = index
}

function syncActiveIndex() {
  if (!priceList.value.length) {
    activeIndex.value = 0
    return
  }
  activeIndex.value = userLevelIndex.value >= 0 ? userLevelIndex.value : 0
  carouselKey.value += 1
}

async function fetchVipList() {
  pageLoading.value = true
  try {
    const res: any = await get_vip_list({})
    const list = (res?.list ?? res?.data?.list ?? []) as VipPriceItem[]
    priceList.value = sortPriceList(list)
    levelList.value = mapVipListToLevels(priceList.value)
    syncActiveIndex()
  } catch {
    priceList.value = []
    levelList.value = []
  } finally {
    pageLoading.value = false
  }
}

async function fetchUpgradeRule() {
  try {
    const res: any = await get_agreement_detail({ id: UPGRADE_RULE_PROTOCOL_ID })
    const data = res?.content != null || res?.title != null ? res : res?.data || {}
    descriptionHtml.value = String(data?.content ?? '')
  } catch {
    descriptionHtml.value = ''
  }
}

async function refreshSession() {
  try {
    await userStore.refreshSession(true)
    syncActiveIndex()
  } catch {
    /* ignore */
  }
}

watch(userLevelIndex, () => {
  if (!priceList.value.length) return
  syncActiveIndex()
})

useSessionRefresh(async () => {
  await Promise.all([fetchVipList(), fetchUpgradeRule()])
})

onMounted(async () => {
  await Promise.all([refreshSession(), fetchVipList(), fetchUpgradeRule()])
})
</script>

<style scoped lang="scss">
.pw-vip-page {
  :deep(.el-carousel__indicator) {
    .el-carousel__button {
      width: 8px;
      height: 8px;
      border-radius: 999px;
      background: #c8d8ef;
      opacity: 1;
    }

    &.is-active .el-carousel__button {
      background: #59a3ff;
      width: 18px;
    }
  }

  :deep(.el-carousel__indicators--outside) {
    margin-top: 8px;
  }
}

.pw-vip-scroll {
  min-height: 0;
}

.pw-vip-layout {
  flex-direction: column;

  @media (min-width: 1024px) {
    flex-direction: row;
  }
}

/* 左侧固定宽度，随分辨率递增；右侧 flex-1 自适应 */
.pw-vip-left {
  width: 100%;
  --vip-card-height: 160px;

  @media (min-width: 1024px) {
    width: 400px;
    --vip-card-height: 196px;
    --vip-container-height: 160px;
  }

  @media (min-width: 1540px) {
    width: 480px;
    --vip-card-height: 229px;
    --vip-container-height: 193px;
  }

  @media (min-width: 2030px) {
    width: 560px;
    --vip-card-height: 261px;
    --vip-container-height: 225px;
  }
}

.pw-vip-card {
  height: var(--vip-container-height);
}

.pw-vip-carousel {
  height: var(--vip-card-height) !important;

  :deep(.el-carousel__container) {
    height: var(--vip-container-height) !important;
  }
}

.pw-vip-right {
  flex: 1;
  min-width: 0;
}

.vip-progress-track {
  height: 10px;
  background: linear-gradient(180deg, rgba(0, 0, 0, 0.12) 0%, rgba(0, 0, 0, 0.05) 100%);
  box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.08);
}

.vip-progress-bar {
  min-width: 10px;
  box-shadow: 0 0 8px rgba(255, 155, 51, 0.25);
}

.vip-title-line {
  display: block;
  width: 72px;
  height: 2px;

  &.left {
    background: linear-gradient(90deg, transparent, #364a74);
  }

  &.right {
    background: linear-gradient(90deg, #364a74, transparent);
  }
}

.protocol-rich :deep(img) {
  max-width: 100%;
  height: auto;
}

.protocol-rich :deep(p) {
  margin: 0.35em 0;
}
</style>
