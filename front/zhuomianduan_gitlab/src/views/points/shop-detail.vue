<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 min-h-0 overflow-hidden">
      <div class="flex items-center justify-between gap-4 shrink-0">
        <custom-breadcrumb :items="breadcrumbItems" />
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div v-if="isNotFound"
        class="flex-1 min-h-0 rounded-[20px] bg-white border border-[#ECF4FF] flex items-center justify-center text-[14px] text-[#969799]">
        {{ notFoundText }}
      </div>

      <template v-else>
        <!-- 左：轮播 + 图文详情（同列、独立滚动）；右：购买区（独立滚动）；各分辨率均为左右两列 -->
        <div class="flex flex-1 min-h-0 flex-row items-stretch gap-4 md:gap-5 overflow-hidden">
          <div ref="leftScrollRef"
            class="flex min-h-0 min-w-0 flex-1 flex-col overflow-y-auto overflow-x-hidden pr-0 xl:pr-1">
            <div class="rounded-[16px] overflow-hidden bg-white shrink-0">
              <el-carousel v-if="bannerList.length" :height="`${carouselHeightPx}px`">
                <el-carousel-item v-for="img in bannerList" :key="img">
                  <img class="h-full w-full object-cover" :src="img" alt="" />
                </el-carousel-item>
              </el-carousel>
              <div v-else class="w-full bg-[#EFF6FF]" :style="{ height: `${carouselHeightPx}px` }" />
            </div>

            <div class="mt-4 shrink-0 rounded-[20px] border border-[#ECF4FF] bg-white p-5 md:p-6">
              <div class="text-[16px] font-semibold text-[#333]">图文详情</div>
              <div class="mt-4 text-[14px] leading-6 text-[#666]" v-html="goodsInfo.description || ''" />
              <div v-if="detailImages.length" class="mt-4 flex flex-col gap-4">
                <img v-for="(img, idx) in detailImages" :key="`${img}-${idx}`"
                  class="w-full rounded-[12px] border border-[#ECF4FF]" :src="img" alt="" loading="lazy"
                  decoding="async" />
              </div>
            </div>
          </div>

          <div ref="rightScrollRef"
            class="flex w-full shrink-0 flex-col overflow-y-auto rounded-[16px] bg-white p-5 md:p-6 lg:w-[min(100%,320px)] xl:w-[min(100%,360px)] 2xl:w-[min(100%,400px)] 3xl:w-[420px] 4xl:w-[460px] 5xl:w-[500px] h-max-content">
            <div class="text-[18px] font-medium leading-7 text-[#333] md:text-[20px]">{{ goodsInfo.name }}</div>
            <div class="mt-4 text-[18px] font-bold text-[#111] md:text-[24px]">{{ selectedPrice }}积分</div>
            <div class="mt-2 text-[14px] text-[#999999]">已兑换 {{ goodsInfo.sales }} · 库存 {{ currentStock }}</div>

            <div class="mt-5 flex flex-col gap-4">
              <div v-for="spec in skuTree" :key="spec.name" class="flex flex-col gap-2">
                <div class="text-[16px] text-[#333]">{{ spec.label }}</div>
                <div class="flex flex-wrap items-center gap-2">
                  <div v-for="opt in spec.children || []" :key="`${spec.name}-${opt.id}`"
                    class="h-8 select-none rounded-[8px] flex-center px-3 text-[14px]" :class="isSpecDisabled(spec.name, opt.id)
                      ? 'cursor-not-allowed  bg-[#F5F5F5] text-[#969799]'
                      : [
                        'cursor-pointer',
                        isSelected(spec.name, opt.id) ? ' bg-[#59A3FF] text-white' : ' bg-[#F6F8FF] text-[#59A3FF]'
                      ]
                      " role="button" tabindex="0" @click="onSelectSpec(spec.name, opt.id)">
                    {{ opt.name }}
                  </div>
                </div>
              </div>

              <div class="flex-col gap-2">
                <div class="text-[16px] text-[#333]">数量</div>
                <custom-positive-integer-stepper v-model="quantity" :max="quantityMax" />
              </div>
            </div>

            <el-button class="!mt-6 !rounded-[10px] !border-0 !py-[22px] !text-white !text-[18px] cursor-pointer"
              :style="{ backgroundColor: '#59A3FF' }" @click="onExchange">
              立即兑换
            </el-button>
          </div>
        </div>
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({
  name: 'PointsShopDetail'
})

import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import CustomBreadcrumb from '@/components/common/CustomBreadcrumb.vue'
import { get_score_mall_goods_detail } from '@/api/points'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'

type GoodsInfo = {
  id: string
  name: string
  image: string
  images: string[]
  detail_images: string[]
  description: string
  price: number | string
  sales: number | string
  stock: number
  freight: number
}

/** 与手机端 u-goods-sku 一致：name 为 skuList 行上的维度键（如「型号」「颜色」） */
type SkuLeaf = { id: string | number; name: string }
type SkuTreeDim = { name: string; label: string; children: SkuLeaf[] }

const route = useRoute()
const router = useRouter()

const CHECKOUT_STORAGE_KEY = 'pw_points_checkout'
const leftScrollRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(leftScrollRef, `points-shop-detail-${String(route.params.id || '')}`)

/** 轮播高度随窗口变化，适配不同分辨率 */
const carouselHeightPx = ref(480)
const updateCarouselHeight = () => {
  const vw = window.innerWidth
  const vh = window.innerHeight
  if (vw >= 1536) carouselHeightPx.value = Math.min(560, Math.round(vh * 0.62))
  else if (vw >= 1280) carouselHeightPx.value = Math.min(520, Math.round(vh * 0.58))
  else if (vw >= 768) carouselHeightPx.value = Math.min(440, Math.round(vh * 0.48))
  else carouselHeightPx.value = Math.min(320, Math.round(vw * 0.92))
}

const isNotFound = ref(false)
const notFoundText = ref('商品不存在或已下架')
const quantity = ref(1)

const goodsInfo = ref<GoodsInfo>({
  id: '',
  name: '',
  image: '',
  images: [],
  detail_images: [],
  description: '',
  price: 0,
  sales: 0,
  stock: 0,
  freight: 0
})

const skuTree = ref<SkuTreeDim[]>([])
const skuList = ref<any[]>([])
/** 维度键 -> 选中的规格值 id（与 uni up-goods-sku 的 selectedSku 一致） */
const selectedMap = reactive<Record<string, string | number | ''>>({})

const breadcrumbItems = computed(() => {
  const id = String(route.params.id || '').trim()
  return [
    { label: '积分商城', path: '/points/shop' },
    { label: '商城主页', path: '/points/shop' },
    { label: '商品详情', path: id ? `/points/shop/${id}` : '/points/shop' }
  ]
})

const normalizeImg = (url?: string) => _normalizeImg(url)

const bannerList = computed(() => {
  if (goodsInfo.value.images.length) return goodsInfo.value.images
  if (goodsInfo.value.image) return [goodsInfo.value.image]
  return []
})

const detailImages = computed(() => goodsInfo.value.detail_images)

/** 将后台 skuTree 规范为 { name, label, children }；兼容旧结构 k / k_s / v */
const normalizeSkuTree = (raw: any[]): SkuTreeDim[] => {
  if (!raw?.length) return []
  const first = raw[0]
  if (first?.children && Array.isArray(first.children)) {
    return raw.map((spec: any) => ({
      name: String(spec?.name ?? spec?.label ?? ''),
      label: String(spec?.label ?? spec?.name ?? ''),
      children: (spec?.children || []).map((c: any) => ({
        id: c?.id,
        name: String(c?.name ?? '')
      }))
    }))
  }
  return raw.map((spec: any) => ({
    name: String(spec?.k_s ?? spec?.k ?? ''),
    label: String(spec?.k ?? ''),
    children: (spec?.v || []).map((c: any) => ({
      id: c?.id,
      name: String(c?.name ?? '')
    }))
  }))
}

const dimensionKeys = computed(() => skuTree.value.map(s => s.name))

/** 当前选中在各维度齐全时，匹配 skuList 一行（与 up-goods-sku#getSkuComb） */
const findSkuComb = (selected: Record<string, any>) => {
  const dims = dimensionKeys.value
  if (!dims.length || !skuList.value.length) return null
  if (!dims.every(d => selected[d] !== '' && selected[d] != null)) return null
  return skuList.value.find(sku => dims.every(d => String(sku?.[d]) === String(selected[d]))) || null
}

const matchedSku = computed(() => findSkuComb(selectedMap))

const selectedPrice = computed(() => matchedSku.value?.price ?? goodsInfo.value.price ?? 0)
const currentStock = computed(() => Number(matchedSku.value?.stock ?? goodsInfo.value.stock ?? 0))
const quantityMax = computed(() => Math.min(999, Math.max(1, currentStock.value || 1)))

const selectedSkuText = computed(() => {
  const parts: string[] = []
  skuTree.value.forEach(spec => {
    const vid = selectedMap[spec.name]
    const leaf = spec.children?.find(c => String(c.id) === String(vid))
    if (leaf) parts.push(leaf.name)
  })
  return parts.join('，')
})

/** 参考 u-goods-sku isDisabled */
const isSpecDisabled = (skuKey: string, skuValueId: string | number) => {
  const tree = skuTree.value
  const list = skuList.value
  if (!tree.length || !list.length) return false

  const tempSelected = { ...selectedMap, [skuKey]: skuValueId }
  const keysWithValue = Object.keys(tempSelected).filter(k => tempSelected[k] !== '' && tempSelected[k] != null)
  const totalDim = tree.length

  if (keysWithValue.length === totalDim) {
    return !findSkuComb(tempSelected)
  }

  for (let i = 0; i < list.length; i++) {
    const sku = list[i]
    let match = true
    for (const key in tempSelected) {
      if (tempSelected[key] !== '' && tempSelected[key] != null && String(sku[key]) !== String(tempSelected[key])) {
        match = false
        break
      }
    }
    if (match) return false
  }
  return true
}

const isSelected = (skuKey: string, skuValueId: string | number) => String(selectedMap[skuKey]) === String(skuValueId)

const clearSelectedMap = () => {
  Object.keys(selectedMap).forEach(k => delete selectedMap[k])
}

/** 用 skuList 第一行初始化，保证各维度组合一定存在（优于每维取第一个） */
const initSkuDefault = () => {
  clearSelectedMap()
  const tree = skuTree.value
  if (!tree.length) return
  if (skuList.value.length) {
    const row = skuList.value[0]
    tree.forEach(dim => {
      const key = dim.name
      const v = row[key]
      if (v != null && v !== '') selectedMap[key] = v
    })
    return
  }
  tree.forEach(dim => {
    const first = dim.children?.[0]
    if (first) selectedMap[dim.name] = first.id
  })
}

const onSelectSpec = (dimName: string, id: string | number) => {
  if (isSpecDisabled(dimName, id)) return
  selectedMap[dimName] = id
  if (quantity.value > currentStock.value) {
    quantity.value = Math.max(1, currentStock.value || 1)
  }
}

const mapGoods = (raw: any): GoodsInfo => {
  const image = normalizeImg(String(raw?.image ?? raw?.cover ?? raw?.thumb ?? ''))
  const images = (raw?.images || raw?.banner_images || []).filter(Boolean).map((u: string) => normalizeImg(String(u)))
  const detailImagesList = (raw?.detail_images || raw?.content_images || [])
    .filter(Boolean)
    .map((u: string) => normalizeImg(String(u)))

  return {
    id: String(raw?.id ?? ''),
    name: String(raw?.name ?? raw?.goods_name ?? '未命名商品'),
    image,
    images,
    detail_images: detailImagesList,
    description: String(raw?.description ?? raw?.content ?? ''),
    price: raw?.price ?? raw?.score ?? 0,
    sales: raw?.sales ?? raw?.sell_count ?? 0,
    stock: Number(raw?.stock ?? 0),
    freight: Number(raw?.freight ?? raw?.shipping_fee ?? 0)
  }
}

const getDetail = async () => {
  const id = String(route.params.id || '')
  if (!id) {
    isNotFound.value = true
    notFoundText.value = '参数错误'
    return
  }

  try {
    const res: any = await get_score_mall_goods_detail({ id })
    const rawGoods = res?.goodsInfo || res?.info || res || {}
    if (!rawGoods?.id && !rawGoods?.name) {
      isNotFound.value = true
      notFoundText.value = '商品不存在或已下架'
      return
    }

    goodsInfo.value = mapGoods(rawGoods)
    skuTree.value = normalizeSkuTree(res?.skuTree || [])
    skuList.value = res?.skuList || []
    initSkuDefault()
    quantity.value = 1
    isNotFound.value = false
  } catch (e: any) {
    isNotFound.value = true
    notFoundText.value = e?.message || '商品不存在或已下架'
  }
}

const onExchange = () => {
  if (skuTree.value.length && !matchedSku.value) {
    ElMessage.warning('请选择完整规格')
    return
  }
  if (currentStock.value <= 0) {
    ElMessage.warning('该商品库存不足')
    return
  }
  const skuRow = matchedSku.value as Record<string, unknown> | null
  const skuCode = String(skuRow?.sku_code ?? skuRow?.code ?? '')
  const payload = {
    goodsId: goodsInfo.value.id,
    goodsName: goodsInfo.value.name,
    goodsImage: goodsInfo.value.image,
    freight: Number(goodsInfo.value.freight ?? 0),
    quantity: quantity.value,
    skuCode,
    specInfo: selectedSkuText.value,
    price: selectedPrice.value
  }
  try {
    sessionStorage.setItem(CHECKOUT_STORAGE_KEY, JSON.stringify(payload))
  } catch {
    ElMessage.error('无法写入下单数据，请重试')
    return
  }
  router.push('/points/order/confirm')
}

onMounted(() => {
  updateCarouselHeight()
  window.addEventListener('resize', updateCarouselHeight)
  getDetail()
})

onBeforeUnmount(() => {
  window.removeEventListener('resize', updateCarouselHeight)
})
</script>
