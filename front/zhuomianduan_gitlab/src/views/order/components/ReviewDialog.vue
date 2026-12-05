<template>
  <el-dialog v-model="visible" width="560px" class="review-dialog" destroy-on-close @closed="reset">
    <button
      type="button"
      class="absolute right-4 top-4 flex size-8 cursor-pointer items-center justify-center border-0 bg-transparent p-0"
      aria-label="关闭"
      @click="visible = false">
      <img :src="dialogCloseIcon" class="size-6 object-contain" alt="" />
    </button>
    <div class="mb-3 text-[22px] font-semibold text-[#333]">用户评价</div>
    <div class="mb-5 flex items-center gap-4">
      <img class="size-[72px] shrink-0 rounded-full object-cover bg-white" :src="avatarSrc" alt="" />
      <div class="min-w-0 flex-1">
        <div class="flex items-center justify-between gap-2">
          <span class="truncate text-[16px] font-bold text-[#333]">{{ nickname }}</span>
          <span class="shrink-0 text-[14px] text-[#333]">{{ priceInfo }}</span>
        </div>
        <div class="mt-1 flex items-center justify-between gap-2 text-[13px] text-[#969799]">
          <span class="truncate">{{ gameName }}</span>
          <span class="shrink-0">{{ payAmount }}</span>
        </div>
      </div>
    </div>

    <div>
      <div class="mb-3 text-[18px] text-[#333]">选择标签（最多 3 个）</div>
      <div class="flex flex-wrap gap-2">
        <button
          v-for="tag in tagList"
          :key="tag.id"
          type="button"
          class="rounded-[10px] px-4 py-2 text-[14px] transition !border-0 cursor-pointer"
          :class="
            selectedTagIds.includes(tag.id)
              ? 'bg-[#59A3FF] text-white'
              : 'bg-[#ffffff] text-[#969799] hover:bg-[#EFF6FF]'
          "
          @click="toggleTag(tag.id)">
          {{ tag.name }}
        </button>
      </div>
    </div>

    <div class="mt-5 flex flex-col items-start gap-2">
      <span class="text-[18px] text-[#333]">陪玩评分</span>
      <el-rate v-model="rating" :colors="['#FF8D28', '#FF8D28', '#FF8D28']" void-color="#E5E5E5" />
    </div>

    <div class="mt-5 flex flex-col items-start gap-2">
      <div class="mb-2 text-[18px] text-[#333]">评价描述</div>
      <el-input
        v-model="content"
        type="textarea"
        :rows="4"
        maxlength="200"
        show-word-limit
        placeholder="请用文字评价一下Ta吧~" />
    </div>

    <div class="mt-4 flex items-center gap-2">
      <el-checkbox v-model="isAnonymous" :true-value="1" :false-value="0">匿名评价</el-checkbox>
    </div>

    <el-button
      type="primary"
      class="!h-11 !w-full !rounded-[10px] !border-0 mt-4"
      :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
      :loading="loading"
      @click="submit">
      提交
    </el-button>
  </el-dialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { ElMessage } from 'element-plus'
import { get_review_tags, submit_order_review } from '@/api/order'
import { useUserOrdersStore } from '@/stores/userOrders'
import { normalizeImg } from '@/utils/normalizeImg'
import { resolveOrderId } from '@/views/order/utils'
import dialogCloseIcon from '@/assets/common/dialog_close.png'
const props = defineProps<{
  modelValue: boolean
  order: Record<string, any> | null
}>()

const emit = defineEmits<{
  (e: 'update:modelValue', v: boolean): void
  (e: 'success'): void
}>()

const ordersStore = useUserOrdersStore()
const tagList = ref<any[]>([])
const selectedTagIds = ref<Array<string | number>>([])
const rating = ref(5)
const content = ref('')
const isAnonymous = ref(0)
const loading = ref(false)

const visible = computed({
  get: () => props.modelValue,
  set: v => emit('update:modelValue', v)
})

const nickname = computed(() => {
  const item = props.order
  if (!item) return ''
  if (item.order_type === 'game_zone') return String(item.gameZone?.title || '')
  return String(item.accompanyUser?.nickname || '')
})

const avatarSrc = computed(() => {
  const item = props.order
  if (!item) return ''
  const raw = item.order_type === 'game_zone' ? item.game?.icon : item.accompanyUser?.avatar
  return normalizeImg(String(raw || ''))
})

const gameName = computed(() => String(props.order?.game?.name || ''))

const priceInfo = computed(() => {
  const item = props.order
  if (!item) return ''
  const unit = item.price_unit === 'hour' ? '小时' : '局'
  return `${item.unit_price}*${item.duration}${unit}`
})

const payAmount = computed(() => `应付￥${props.order?.pay_amount ?? props.order?.total_amount ?? ''}`)

watch(
  () => props.modelValue,
  open => {
    if (open && props.order) void loadTags()
  }
)

async function loadTags() {
  const reviewType = props.order?.order_type === 'game_zone' ? 'game_zone' : 'accompany'
  try {
    const data: any = await get_review_tags({ review_type: reviewType })
    tagList.value = Array.isArray(data?.list) ? data.list : []
  } catch {
    tagList.value = []
  }
}

function toggleTag(id: string | number) {
  const idx = selectedTagIds.value.indexOf(id)
  if (idx > -1) {
    selectedTagIds.value.splice(idx, 1)
    return
  }
  if (selectedTagIds.value.length >= 3) {
    ElMessage.warning('最多选择 3 个标签')
    return
  }
  selectedTagIds.value.push(id)
}

function reset() {
  selectedTagIds.value = []
  rating.value = 5
  content.value = ''
  isAnonymous.value = 0
  tagList.value = []
}

async function submit() {
  if (!props.order) return
  if (!rating.value) {
    ElMessage.warning('请评分')
    return
  }
  loading.value = true
  try {
    const orderId = resolveOrderId(props.order)
    await submit_order_review({
      order_id: orderId,
      rating: rating.value,
      content: content.value.trim(),
      tag_ids: selectedTagIds.value,
      is_anonymous: isAnonymous.value
    })
    ElMessage.success('评价成功')
    ordersStore.setUpdatedOrder({ order_id: orderId, is_reviewed: 1 })
    ordersStore.touchList()
    visible.value = false
    emit('success')
  } finally {
    loading.value = false
  }
}
</script>
