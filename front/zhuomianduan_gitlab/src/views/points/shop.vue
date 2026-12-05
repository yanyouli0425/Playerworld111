<template>
  <div class="h-full w-full bg-[#59A3FF]/20 rounded-[22px] p-6 overflow-hidden border border-solid border-[#ECF4FF]">
    <div class="h-full w-full flex flex-col gap-4 overflow-hidden">
      <div class="flex items-center justify-between gap-4 shrink-0">
        <el-input v-model="keyword" class="!w-[360px] max-w-full el-input-height-48 el-input-radius-14" size="large"
          placeholder="请输入关键词搜索内容" clearable @keyup.enter="onSearch">
          <template #prefix>
            <el-icon class="text-[#969799]">
              <Search />
            </el-icon>
          </template>
        </el-input>
        <custom-diamond-recharge class="shrink-0" />
      </div>

      <div class="rounded-[18px]">
        <div class="flex items-center gap-3 overflow-x-auto pb-1">
          <div v-for="item in categoryOptions" :key="item.id"
            class="h-8 px-4 rounded-[10px] text-[12px] flex items-center justify-center cursor-pointer select-none shrink-0"
            :class="String(currentCategoryId) === String(item.id)
              ? 'bg-[#59A3FF] text-white'
              : 'bg-[#FFFFFF] text-[#59A3FF] hover:bg-[#EFF6FF]'
              " @click="onCategoryChange(item.id)">
            {{ item.name }}
          </div>
        </div>
      </div>

      <div ref="scrollRef" class="flex-1 min-h-0 overflow-auto pr-2" v-infinite-scroll="loadMore"
        :infinite-scroll-disabled="loading || noMore || !initialListLoaded" :infinite-scroll-distance="120"
        :infinite-scroll-immediate="false">
        <div
          class="grid gap-4 grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 3xl:grid-cols-7 4xl:grid-cols-8 5xl:grid-cols-9 pb-6">
          <div v-for="item in goodsList" :key="item.id"
            class="rounded-[16px] bg-white overflow-hidden shadow-[0_6px_18px_rgba(16,24,40,0.06)] cursor-pointer hover:shadow-md transition-shadow"
            @click="goDetail(item)">
            <div class="p-3">
              <div class="w-full aspect-[170/206] rounded-[12px] overflow-hidden bg-[#EFF6FF]">
                <img class="w-full h-full object-cover" :src="item.image" alt="" loading="lazy" decoding="async" />
              </div>
              <div
                class="mt-3 text-[18px] text-[#333] leading-6 h-12 overflow-hidden [display:-webkit-box] [-webkit-line-clamp:2] [-webkit-box-orient:vertical]">
                {{ item.name }}
              </div>
              <div class="mt-2 flex items-center justify-between gap-2">
                <div class="text-[18px] text-[#111111] font-bold leading-none">{{ item.price }}积分</div>
                <div class="text-[14px] text-[#969799]">已兑换 {{ item.sales }}</div>
              </div>
            </div>
          </div>
        </div>

        <div class="flex items-center justify-center pb-6">
          <div v-if="loading" class="text-[12px] text-[#969799]">加载中...</div>
          <div v-else-if="noMore && goodsList.length > 0" class="text-[12px] text-[#969799]">没有更多了</div>
          <div v-else-if="noMore && goodsList.length === 0" class="text-[12px] text-[#969799]">暂无商品</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineOptions({
  name: 'PointsShop'
})

import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { get_score_mall_category_list, get_score_mall_goods_list } from '@/api/points'
import { normalizeImg as _normalizeImg } from '@/utils/normalizeImg'
import { useKeepAliveScroll } from '@/utils/useKeepAliveScroll'

type Category = {
  id: string | number
  name: string
}

type GoodsItem = {
  id: string
  name: string
  image: string
  price: number | string
  sales: number | string
}

const router = useRouter()
const scrollRef = ref<HTMLElement | null>(null)
useKeepAliveScroll(scrollRef, 'points-shop-scroll')

const keyword = ref('')
const loading = ref(false)
const noMore = ref(false)
const page = ref(1)
const pageSize = 20
const currentCategoryId = ref<string | number>('0')
const categoryList = ref<Category[]>([])
const goodsList = ref<GoodsItem[]>([])

const categoryOptions = computed(() => [{ id: '0', name: '全部' }, ...categoryList.value])
/** 首次列表未返回前禁止触底加载，避免 immediate 触发的 loadMore 抢先请求第 2 页 */
const initialListLoaded = ref(false)

const normalizeImg = (url?: string) => _normalizeImg(url)

const mapCategory = (item: any): Category => ({
  id: String(item?.id ?? item?.category_id ?? ''),
  name: String(item?.name ?? item?.category_name ?? '分类')
})

const mapGoods = (item: any): GoodsItem => ({
  id: String(item?.id ?? item?.goods_id ?? ''),
  name: String(item?.name ?? item?.goods_name ?? '未命名商品'),
  image: normalizeImg(String(item?.image ?? item?.cover ?? item?.thumb ?? '')),
  price: item?.price ?? item?.score ?? 0,
  sales: item?.sales ?? item?.sell_count ?? 0
})

const fetchCategories = async () => {
  try {
    const res: any = await get_score_mall_category_list()
    const rows = res?.list || res?.data?.list || []
    categoryList.value = rows.map(mapCategory).filter((i: Category) => String(i.id))
  } catch {
    categoryList.value = []
  }
}

const fetchGoods = async (pageNo: number, append: boolean) => {
  if (loading.value) return
  loading.value = true
  try {
    const params: any = {
      page: pageNo,
      limit: pageSize
    }
    if (keyword.value) params.keyword = keyword.value
    if (String(currentCategoryId.value) !== '0') params.category_id = currentCategoryId.value

    const res: any = await get_score_mall_goods_list(params)
    const rows = res?.list || res?.data?.list || []
    const mapped = rows.map(mapGoods).filter((i: GoodsItem) => i.id)
    goodsList.value = append ? goodsList.value.concat(mapped) : mapped
    page.value = pageNo
    noMore.value = mapped.length < pageSize
  } catch {
    noMore.value = true
  } finally {
    loading.value = false
  }
}

const onSearch = async () => {
  initialListLoaded.value = false
  noMore.value = false
  try {
    await fetchGoods(1, false)
  } finally {
    initialListLoaded.value = true
  }
}

const onCategoryChange = async (id: string | number) => {
  if (String(currentCategoryId.value) === String(id)) return
  currentCategoryId.value = String(id)
  await onSearch()
}

const loadMore = async () => {
  if (!initialListLoaded.value || loading.value || noMore.value) return
  await fetchGoods(page.value + 1, true)
}

const goDetail = (item: GoodsItem) => {
  if (!item.id) return
  router.push({
    name: 'points-shop-detail',
    params: { id: item.id },
    state: {
      inheritedBreadcrumb: [{ label: '积分商城', path: '/points/shop', position: window.history.state?.position || 0 }]
    }
  })
}

onMounted(async () => {
  await fetchCategories()
  await onSearch()
})
</script>
