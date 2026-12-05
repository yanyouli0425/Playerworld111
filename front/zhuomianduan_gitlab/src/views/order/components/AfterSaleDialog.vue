<template>
  <el-dialog v-model="visible" width="560px" class="after-sale-dialog" :show-close="false" destroy-on-close
    @closed="reset">
    <div class="">
      <button type="button"
        class="absolute right-4 top-4 flex size-8 cursor-pointer items-center justify-center border-0 bg-transparent p-0"
        aria-label="关闭" @click="visible = false">
        <img :src="dialogCloseIcon" class="size-6 object-contain" alt="" />
      </button>

      <div class="mb-3 text-[22px] font-semibold text-[#333]">投诉售后</div>

      <div>
        <div class="mb-2 flex items-center gap-1 text-[18px] text-[#333]">
          <span class="text-[#FF4D4F]">*</span>
          订单号
        </div>
        <el-input :model-value="orderNo" readonly placeholder="订单号" />
      </div>

      <div class="mt-5">
        <div class="mb-3 text-[18px] text-[#333]">请选择申诉原因</div>
        <div class="flex items-cneter gap-3">
          <div v-for="opt in reasonOptions" :key="opt"
            class="cursor-pointer gap-2.5 w-[200px] h-12 rounded-[10px] flex-center"
            :class="reason === opt ? 'bg-[#59A3FF] text-white' : 'bg-[#ffffff] text-[#333] hover:bg-[#EFF6FF]'"
            role="button" tabindex="0" @click="reason = opt" @keydown.enter.prevent="reason = opt"
            @keydown.space.prevent="reason = opt">
            <!-- <img
              :src="reason === opt ? radiusCheckedActiveIcon : radiusCheckedIcon"
              class="mt-0.5 size-5 shrink-0 object-contain"
              alt="" /> -->
            <span class="whitespace-normal text-[14px] leading-relaxed">{{ opt }}</span>
          </div>
        </div>
      </div>

      <div class="mt-5">
        <div class="mb-2 flex items-center gap-1 text-[18px] text-[#333]">
          <span class="text-[#FF4D4F]">*</span>
          补充说明
        </div>
        <el-input v-model="description" type="textarea" :rows="4" class="el-input-radius-8" maxlength="200"
          show-word-limit placeholder="请输入补充说明" />
      </div>

      <div class="mt-5">
        <div class="mb-2 text-[18px] text-[#333]">上传图片</div>
        <div class="mb-3 text-[13px] text-[#969799]">（选填，最多上传 3 张）</div>
        <custom-upload ref="uploadRef" v-model="images" :limit="3" />
      </div>

      <el-button type="primary" class="!mt-4 !h-11 !w-full !rounded-[10px] !border-0"
        :style="{ backgroundImage: 'linear-gradient(180deg, #59A3FF 0%, #92C3FF 100%)' }" :loading="loading"
        @click="submit">
        立即投诉
      </el-button>
    </div>
  </el-dialog>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { ElMessage } from 'element-plus'
import { apply_after_sale } from '@/api/order'
import CustomUpload from '@/components/custom-upload/custom-upload.vue'
import { useUserOrdersStore } from '@/stores/userOrders'
import dialogCloseIcon from '@/assets/common/dialog_close.png'

const props = defineProps<{
  modelValue: boolean
  orderId: string
  orderNo: string
}>()

const emit = defineEmits<{
  (e: 'update:modelValue', v: boolean): void
  (e: 'success'): void
}>()

const ordersStore = useUserOrdersStore()
const uploadRef = ref<InstanceType<typeof CustomUpload> | null>(null)
const reason = ref('')
const description = ref('')
const images = ref<string[]>([])
const loading = ref(false)
const reasonOptions = ['技术不符', '态度恶劣', '其他']

const visible = computed({
  get: () => props.modelValue,
  set: v => emit('update:modelValue', v)
})

function reset() {
  reason.value = ''
  description.value = ''
  images.value = []
}

async function submit() {
  if (!reason.value) {
    ElMessage.warning('请选择申诉原因')
    return
  }
  if (!description.value.trim()) {
    ElMessage.warning('请输入补充说明')
    return
  }
  if (uploadRef.value && typeof uploadRef.value.validate === 'function' && !uploadRef.value.validate()) return

  loading.value = true
  try {
    await apply_after_sale({
      order_id: props.orderId,
      applicant_type: 'user',
      reason: reason.value,
      description: description.value.trim(),
      images: images.value
    })
    ElMessage.success('投诉已提交')
    ordersStore.setUpdatedOrder({ order_id: props.orderId })
    ordersStore.touchList()
    visible.value = false
    emit('success')
  } finally {
    loading.value = false
  }
}
</script>
