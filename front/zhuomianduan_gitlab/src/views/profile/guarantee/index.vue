<template>
  <div class="h-full w-full flex flex-col bg-white rounded-2xl overflow-hidden">
    <div class="flex-1 overflow-auto p-6" v-loading="loading">
      <div class="w-full rounded-2xl bg-gradient-to-r from-[#59A3FF] to-[#3B82F6] p-6 relative overflow-hidden mb-6">
        <div class="absolute right-0 top-0 opacity-10 pointer-events-none">
          <svg width="200" height="200" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="100" cy="100" r="100" fill="white" />
          </svg>
        </div>

        <div class="flex justify-between items-start relative z-10">
          <div class="flex flex-col text-white">
            <div class="text-[16px] opacity-90 mb-2">当前保证金</div>
            <div class="text-[40px] font-bold mb-4 flex items-baseline">
              <span class="text-[24px] mr-1">¥</span>
              {{ depositInfo.deposit || '0.00' }}
            </div>
            <div class="flex items-center text-[13px] opacity-90 bg-white/10 rounded-full px-3 py-1 w-fit">
              <el-icon class="mr-1"><Warning /></el-icon>
              {{
                depositInfo.is_sufficient
                  ? '保证金充足，可正常接单'
                  : `保证金需达到${depositInfo.required_amount || 500}才可正常接单，当前余额不足`
              }}
            </div>
          </div>

          <div class="flex gap-3 mt-2">
            <el-button class="custom-btn" round @click="handleRecharge">充值保证金</el-button>
            <el-button class="custom-btn-outline" round plain @click="handleWithdraw">提现</el-button>
          </div>
        </div>
      </div>

      <div class="mb-8">
        <div class="text-[18px] font-bold text-[#333333] mb-4">保证金规则说明</div>
        <div class="bg-[#F8FBFF] rounded-xl p-5 flex flex-col gap-3">
          <div class="flex items-start gap-2">
            <el-icon color="#59A3FF" class="mt-[3px] text-[16px]"><SuccessFilled /></el-icon>
            <div class="text-[14px] text-[#666666] leading-relaxed flex-1">保证金用于保障交易安全，提升用户信任度</div>
          </div>
          <div class="flex items-start gap-2">
            <el-icon color="#59A3FF" class="mt-[3px] text-[16px]"><SuccessFilled /></el-icon>
            <div class="text-[14px] text-[#666666] leading-relaxed flex-1">
              保证金达到{{ depositInfo.required_amount || 500 }}元即可解锁全部接单功能
            </div>
          </div>
          <div class="flex items-start gap-2">
            <el-icon color="#59A3FF" class="mt-[3px] text-[16px]"><SuccessFilled /></el-icon>
            <div class="text-[14px] text-[#666666] leading-relaxed flex-1">
              保证金可随时提现，提现后若余额低于{{ depositInfo.required_amount || 500 }}元将无法接单
            </div>
          </div>
          <div class="flex items-start gap-2">
            <el-icon color="#59A3FF" class="mt-[3px] text-[16px]"><SuccessFilled /></el-icon>
            <div class="text-[14px] text-[#666666] leading-relaxed flex-1">
              若发生违规行为，平台有权根据规则扣除相应保证金
            </div>
          </div>
        </div>
      </div>

      <div>
        <div class="text-[18px] font-bold text-[#333333] mb-4">保证金记录</div>
        <div class="flex flex-col">
          <div
            v-for="(item, index) in logList"
            :key="index"
            class="flex items-center justify-between py-4 border-b border-[#F5F5F5] last:border-b-0">
            <div class="flex flex-col gap-1">
              <div class="text-[15px] text-[#333333] font-medium">{{ item.title || getLogTitle(item.type) }}</div>
              <div class="text-[13px] text-[#999999]">{{ item.create_time }}</div>
            </div>
            <div class="text-[18px] font-bold" :class="item.amount > 0 ? 'text-[#59A3FF]' : 'text-[#333333]'">
              {{ item.amount > 0 ? '+' : '' }}{{ item.amount }}
            </div>
          </div>

          <div v-if="logList.length === 0 && !loading" class="py-10 flex justify-center">
            <el-empty description="暂无记录" :image-size="100" />
          </div>
        </div>

        <div v-if="total > 0" class="mt-6 flex justify-end">
          <el-pagination
            v-model:current-page="page"
            v-model:page-size="limit"
            :total="total"
            layout="prev, pager, next"
            @current-change="handlePageChange" />
        </div>
      </div>
    </div>

    <deposit-recharge-dialog ref="depositRechargeRef" @success="onDepositRechargeSuccess" />

    <withdraw-apply-dialog
      ref="withdrawRef"
      mode="deposit"
      :available-balance="depositInfo.deposit"
      balance-label="可提现金额"
      @success="onWithdrawSuccess" />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { Warning, SuccessFilled } from '@element-plus/icons-vue'
import { get_my_deposit, get_deposit_log_list } from '@/api/deposit'
import { ElMessage } from 'element-plus'
import DepositRechargeDialog from '@/components/deposit-recharge-dialog/deposit-recharge-dialog.vue'
import WithdrawApplyDialog from '@/components/withdraw/WithdrawApplyDialog.vue'

const loading = ref(false)
const depositRechargeRef = ref<InstanceType<typeof DepositRechargeDialog> | null>(null)
const withdrawRef = ref<InstanceType<typeof WithdrawApplyDialog> | null>(null)

const depositInfo = ref({
  accompany_id: 0,
  deposit: '0.00',
  deposit_status: 'unpaid',
  required_amount: 500,
  is_sufficient: false
})

const logList = ref<any[]>([])
const page = ref(1)
const limit = ref(10)
const total = ref(0)

const fetchDepositInfo = async () => {
  try {
    const data = await get_my_deposit()
    if (data && typeof data === 'object') {
      depositInfo.value = { ...depositInfo.value, ...(data as object) }
    }
  } catch (error) {
    console.error(error)
  }
}

const fetchLogList = async () => {
  loading.value = true
  try {
    const data = await get_deposit_log_list({ page: page.value, limit: limit.value })
    const payload = data as { list?: any[]; total?: number }
    logList.value = payload?.list || []
    total.value = payload?.total || 0
  } catch (error) {
    console.error(error)
  } finally {
    loading.value = false
  }
}

const getLogTitle = (type: string) => {
  const map: Record<string, string> = {
    recharge: '充值',
    withdraw: '提现',
    deduct: '扣除',
    refund: '退回'
  }
  return map[type] || '保证金变动'
}

const handlePageChange = (val: number) => {
  page.value = val
  fetchLogList()
}

const handleRecharge = () => {
  depositRechargeRef.value?.open?.()
}

const onDepositRechargeSuccess = () => {
  void fetchDepositInfo()
  page.value = 1
  void fetchLogList()
}

const handleWithdraw = () => {
  if (parseFloat(String(depositInfo.value.deposit)) <= 0) {
    ElMessage.warning('暂无保证金可提现')
    return
  }
  withdrawRef.value?.open?.()
}

const onWithdrawSuccess = () => {
  void fetchDepositInfo()
  page.value = 1
  void fetchLogList()
}

onMounted(() => {
  fetchDepositInfo()
  fetchLogList()
})
</script>

<style lang="scss" scoped>
.custom-btn {
  background-color: #ffffff;
  color: #59a3ff;
  border: none;
  font-weight: 500;
  padding: 8px 20px;

  &:hover {
    background-color: #f8fbff;
    color: #3b82f6;
  }
}

.custom-btn-outline {
  background-color: transparent;
  color: #ffffff;
  border: 1px solid rgba(255, 255, 255, 0.6);
  font-weight: 500;
  padding: 8px 20px;

  &:hover {
    background-color: rgba(255, 255, 255, 0.1);
    color: #ffffff;
    border-color: #ffffff;
  }
}
</style>
