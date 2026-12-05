<template>
  <el-dialog
    v-model="visible"
    :show-close="false"
    align-center
    width="480px"
    class="pw-account-manage-dialog"
    :append-to-body="true"
    @open="loadList">
    <div class="relative px-1">
      <button
        type="button"
        class="absolute right-0 top-0 flex size-8 cursor-pointer items-center justify-center border-0 bg-transparent p-0"
        aria-label="关闭"
        @click="visible = false">
        <img :src="dialogCloseIcon" class="size-6 object-contain" alt="" />
      </button>

      <div class="pr-10 mb-4 flex items-center justify-between">
        <div class="text-[20px] font-semibold text-[#333]">管理提现账户</div>
        <button
          type="button"
          class="text-[14px] text-[#59A3FF] font-medium hover:underline"
          @click="typePickerVisible = true">
          + 添加账户
        </button>
      </div>

      <div v-loading="loading" class="min-h-[120px] max-h-[360px] overflow-y-auto">
        <div
          v-for="item in list"
          :key="String(item.id)"
          class="flex items-center justify-between py-3 border-b border-[#F5F5F5] last:border-b-0">
          <div class="flex items-center gap-3 min-w-0 flex-1">
            <img v-if="isWechatType(item.type)" :src="wechatIcon" class="size-8 shrink-0" alt="" />
            <img v-else-if="isAlipayType(item.type)" :src="aliIcon" class="size-8 shrink-0" alt="" />
            <span
              v-else
              class="size-8 shrink-0 rounded-full bg-[#FFB020] text-white text-[11px] font-bold flex items-center justify-center">
              银
            </span>
            <div class="min-w-0">
              <div class="text-[14px] text-[#333] font-medium">
                {{ getPaymentTypeName(item.type) }}
                <span v-if="item.real_name" class="text-[#666] font-normal">({{ maskRealName(item.real_name) }})</span>
              </div>
              <div class="text-[12px] text-[#999] truncate">
                <template v-if="isBankType(item.type) && item.bank_name">{{ item.bank_name }}</template>
                {{ maskAccountInfo(item.bank_account || item.account || item.mobile) }}
              </div>
            </div>
          </div>
          <div class="flex shrink-0 gap-3 text-[13px] text-[#59A3FF]">
            <button type="button" class="hover:underline" @click="onEdit(item)">编辑</button>
            <button type="button" class="hover:underline" @click="onUnbind(item)">解绑</button>
          </div>
        </div>
        <div v-if="!loading && !list.length" class="py-12 text-center text-[14px] text-[#999]">
          暂无提现账户，请添加
        </div>
      </div>
    </div>
  </el-dialog>

  <el-dialog v-model="typePickerVisible" width="400px" align-center title="添加提现账户" append-to-body>
    <div class="flex flex-col gap-1 py-2">
      <button
        type="button"
        class="flex items-center gap-3 px-3 py-3 rounded-lg hover:bg-[#F8FBFF] w-full text-left"
        @click="openAdd('wechat')">
        <img :src="wechatIcon" class="size-8" alt="" />
        <span class="text-[15px] text-[#333]">微信</span>
      </button>
      <button
        type="button"
        class="flex items-center gap-3 px-3 py-3 rounded-lg hover:bg-[#F8FBFF] w-full text-left"
        @click="openAdd('alipay')">
        <img :src="aliIcon" class="size-8" alt="" />
        <span class="text-[15px] text-[#333]">支付宝</span>
      </button>
      <button
        type="button"
        class="flex items-center gap-3 px-3 py-3 rounded-lg hover:bg-[#F8FBFF] w-full text-left"
        @click="openAdd('bank')">
        <span
          class="size-8 rounded-full bg-[#FFB020] text-white text-[12px] font-bold flex items-center justify-center">
          银
        </span>
        <span class="text-[15px] text-[#333]">银行卡</span>
      </button>
    </div>
  </el-dialog>

  <add-payment-account-dialog ref="addAccountRef" @success="onAddSuccess" />
</template>

<script setup lang="ts">
defineOptions({ name: 'PaymentAccountManageDialog' })

import { ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import dialogCloseIcon from '@/assets/common/dialog_close.png'
import wechatIcon from '@/assets/common/wechat.png'
import aliIcon from '@/assets/common/ali.png'
import AddPaymentAccountDialog from '@/components/withdraw/AddPaymentAccountDialog.vue'
import { get_payment_account_list, unbind_payment_account } from '@/api/income'
import {
  getPaymentTypeName,
  isAlipayType,
  isBankType,
  isWechatType,
  maskAccountInfo,
  maskRealName,
  parsePaymentAccountList,
  type PaymentAccountItem
} from '@/utils/paymentAccount'

const emit = defineEmits<{
  changed: []
}>()

const visible = ref(false)
const typePickerVisible = ref(false)
const loading = ref(false)
const list = ref<PaymentAccountItem[]>([])
const addAccountRef = ref<InstanceType<typeof AddPaymentAccountDialog> | null>(null)

const loadList = async () => {
  loading.value = true
  try {
    const data = await get_payment_account_list()
    list.value = parsePaymentAccountList(data)
  } catch {
    list.value = []
  } finally {
    loading.value = false
  }
}

const openAdd = (type: 'wechat' | 'alipay' | 'bank') => {
  typePickerVisible.value = false
  addAccountRef.value?.open?.(type)
}

const onEdit = (item: PaymentAccountItem) => {
  const t = isWechatType(item.type) ? 'wechat' : isAlipayType(item.type) ? 'alipay' : 'bank'
  addAccountRef.value?.open?.(t, item)
}

const onUnbind = async (item: PaymentAccountItem) => {
  try {
    await ElMessageBox.confirm('确定要解绑该账户吗？', '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    })
    await unbind_payment_account({ account_id: item.id })
    ElMessage.success('解绑成功')
    await loadList()
    emit('changed')
  } catch {
    /* cancel */
  }
}

const onAddSuccess = async () => {
  await loadList()
  emit('changed')
}

const open = () => {
  visible.value = true
}

defineExpose({ open })
</script>

<style lang="scss">
.pw-account-manage-dialog.el-dialog {
  border-radius: 16px;
}
.pw-account-manage-dialog .el-dialog__header {
  display: none;
}
</style>
