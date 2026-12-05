<template>
  <el-dialog
    v-model="visible"
    width="560px"
    class="early-end-dialog"
    :show-close="false"
    destroy-on-close
    @closed="reset">
    <div class="">
      <button
        type="button"
        class="absolute right-4 top-4 flex size-8 cursor-pointer items-center justify-center border-0 bg-transparent p-0"
        aria-label="关闭"
        @click="visible = false">
        <img :src="dialogCloseIcon" class="size-6 object-contain" alt="" />
      </button>

      <div class="mb-3 text-[18px] text-[#333]">请选择提前结束原因</div>
      <div class="flex flex-col gap-3">
        <div
          v-for="item in reasonList"
          :key="item"
          class="flex cursor-pointer items-start gap-2.5"
          role="button"
          tabindex="0"
          @click="reason = item"
          @keydown.enter.prevent="reason = item"
          @keydown.space.prevent="reason = item">
          <img
            :src="reason === item ? radiusCheckedActiveIcon : radiusCheckedIcon"
            class="mt-0.5 size-5 shrink-0 object-contain"
            alt="" />
          <span class="whitespace-normal text-[14px] leading-relaxed text-[#333]">{{ item }}</span>
        </div>
      </div>

      <div class="mt-5">
        <div class="mb-2 flex items-center gap-1 text-[18px] text-[#333]">
          <span class="text-[#FF4D4F]">*</span>
          申退金额
        </div>
        <el-input v-model="refundAmount" placeholder="请输入" type="number">
          <template #suffix>钻石</template>
        </el-input>
      </div>

      <div class="mt-4 text-center text-[13px] text-[#FF841E]">
        注意：申请提前结束时请于{{ role === 'accompany' ? '客户' : '陪玩' }}商议后提交！
      </div>

      <el-button
        type="primary"
        class="!mt-4 !h-11 !w-full !rounded-[10px] !border-0"
        :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
        :loading="loading"
        @click="submit">
        提交
      </el-button>
    </div>
  </el-dialog>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { ElMessage } from 'element-plus'
import { apply_early_end } from '@/api/order'
import { sendEarlyEndImMessage } from '@/utils/im-order-message'
import { useOrdersStoreForRole } from '@/composables/useOrdersStoreForRole'
import type { OrderRoleType } from '@/stores/orderTypes'
import { resolveOrderId } from '@/views/order/utils'
import radiusCheckedIcon from '@/assets/common/radius_checked.png'
import radiusCheckedActiveIcon from '@/assets/common/radius_checked_active.png'
import dialogCloseIcon from '@/assets/common/dialog_close.png'

const props = defineProps<{
  modelValue: boolean
  order: Record<string, any> | null
  role: OrderRoleType
}>()

const emit = defineEmits<{
  (e: 'update:modelValue', v: boolean): void
  (e: 'success'): void
}>()

const ordersStore = useOrdersStoreForRole(props.role)
const reason = ref('')
const refundAmount = ref('')
const loading = ref(false)

const reasonList = [
  '临时有事',
  '网络/设备故障（断网、硬件损坏、软件崩溃）',
  '身体不适',
  '陪玩师技术水平与描述不符',
  '陪玩师挂机/划水/不配合游戏节奏',
  '账号被封禁/闲置登录',
  '其他原因'
]

const visible = computed({
  get: () => props.modelValue,
  set: v => emit('update:modelValue', v)
})

function reset() {
  reason.value = ''
  refundAmount.value = ''
}

async function submit() {
  if (!props.order) return
  if (!reason.value) {
    ElMessage.warning('请选择提前结束原因')
    return
  }
  if (!refundAmount.value) {
    ElMessage.warning('请输入申退金额')
    return
  }

  const orderId = resolveOrderId(props.order)
  loading.value = true
  try {
    await apply_early_end({
      order_id: orderId,
      applicant_type: props.role,
      reason: reason.value,
      refund_amount: refundAmount.value
    })
    ElMessage.success('申请已提交')
    try {
      await sendEarlyEndImMessage(props.order, props.role, {
        reason: reason.value,
        refund_amount: refundAmount.value
      })
    } catch {
      /* IM 推送失败不影响主流程 */
    }
    ordersStore.setUpdatedOrder({
      order_id: orderId,
      early_end: { status: 'pending', applicant_type: props.role }
    })
    ordersStore.touchList()
    visible.value = false
    emit('success')
  } finally {
    loading.value = false
  }
}
</script>
