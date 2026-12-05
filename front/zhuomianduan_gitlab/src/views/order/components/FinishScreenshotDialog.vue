<template>
  <el-dialog
    v-model="visible"
    class="finish-screenshot-dialog"
    width="480px"
    align-center
    destroy-on-close
    @closed="reset">
    <div class="relative px-6 pb-6 pt-8">
      <button
        type="button"
        class="absolute right-4 top-4 flex size-8 cursor-pointer items-center justify-center border-0 bg-transparent p-0"
        aria-label="关闭"
        @click="visible = false">
        <img :src="dialogCloseIcon" class="size-6 object-contain" alt="" />
      </button>
      <div class="mb-3 text-[18px] text-[#333]">上传完单截图</div>
      <div class="finish-upload-area">
        <custom-upload ref="uploadRef" v-model="images" :limit="1" :multiple="false" />
      </div>
      <el-button
        type="primary"
        class="!h-11 !w-full !rounded-[10px] !border-0 mt-4"
        :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }"
        :loading="loading"
        :disabled="!images.length"
        @click="submit">
        提交
      </el-button>
    </div>
  </el-dialog>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { ElMessage } from 'element-plus'
import { finish_service } from '@/api/order'
import { sendFinishServiceImMessage } from '@/utils/im-order-message'
import CustomUpload from '@/components/custom-upload/custom-upload.vue'
import { useAccompanyOrdersStore } from '@/stores/accompanyOrders'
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

const ordersStore = useAccompanyOrdersStore()
const uploadRef = ref<InstanceType<typeof CustomUpload> | null>(null)
const images = ref<string[]>([])
const loading = ref(false)

const visible = computed({
  get: () => props.modelValue,
  set: v => emit('update:modelValue', v)
})

function reset() {
  images.value = []
}

async function submit() {
  if (!props.order) return
  if (!images.value.length) {
    ElMessage.warning('请上传完单截图')
    return
  }
  if (uploadRef.value && typeof uploadRef.value.validate === 'function' && !uploadRef.value.validate()) return

  const orderId = resolveOrderId(props.order)
  loading.value = true
  try {
    await finish_service({ order_id: orderId, screenshots: images.value })
    try {
      await sendFinishServiceImMessage(props.order)
    } catch {
      /* IM 推送失败不影响主流程 */
    }
    ElMessage.success('服务已结束')
    ordersStore.setUpdatedOrder({ order_id: orderId, order_status: 'completed' })
    ordersStore.touchList()
    visible.value = false
    emit('success')
  } finally {
    loading.value = false
  }
}
</script>
