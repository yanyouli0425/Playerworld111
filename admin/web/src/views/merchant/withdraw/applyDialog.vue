<template>
    <el-dialog
        v-model="state.dialogVisible"
        :title="t('withdraw.index.Apply withdraw')"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        width="500px"
    >
        <el-form
            ref="formRef"
            :model="state.form"
            :rules="rules"
            label-width="120px"
        >
            <el-form-item :label="t('withdraw.index.Withdraw type')">
                <el-radio-group v-model="state.form.type" @change="handleTypeChange">
                    <el-radio value="money">{{ t('withdraw.index.Income') }}</el-radio>
                    <el-radio value="deposit">{{ t('withdraw.index.Deposit') }}</el-radio>
                </el-radio-group>
            </el-form-item>
            <el-form-item :label="t('withdraw.index.Available amount')">
                <span style="color: #409eff; font-size: 16px; font-weight: bold;">¥{{ state.availableAmount }}</span>
            </el-form-item>
            <el-form-item :label="t('withdraw.index.amount')" prop="amount">
                <el-input-number
                    v-model="state.form.amount"
                    :min="state.config.min_amount || 0.01"
                    :max="maxAmount"
                    :precision="2"
                    :step="0.01"
                    style="width: 100%"
                    :placeholder="t('withdraw.index.Please input amount')"
                    :disabled="parseFloat(state.availableAmount) < (state.config.min_amount || 0.01)"
                    @change="handleAmountChange"
                />
                <div style="margin-top: 5px; font-size: 12px; color: #909399;">
                    <div v-if="state.config.min_amount > 0">
                        {{ t('withdraw.index.Min withdraw amount') }}: ¥{{ state.config.min_amount }}
                    </div>
                    <div v-if="state.config.max_amount > 0">
                        {{ t('withdraw.index.Max withdraw amount') }}: ¥{{ state.config.max_amount }}
                    </div>
                </div>
            </el-form-item>
            <el-form-item v-if="state.form.amount > 0" :label="t('withdraw.index.Fee')">
                <span style="color: #e6a23c;">¥{{ state.fee.toFixed(2) }}</span>
                <span v-if="state.config.fee_rate > 0" style="margin-left: 8px; font-size: 12px; color: #909399;">
                    ({{ (state.config.fee_rate * 100).toFixed(2) }}%)
                </span>
            </el-form-item>
            <el-form-item v-if="state.form.amount > 0" :label="t('withdraw.index.Actual amount')">
                <span style="color: #67c23a; font-size: 16px; font-weight: bold;">¥{{ state.actualAmount.toFixed(2) }}</span>
            </el-form-item>
            <el-form-item :label="t('withdraw.index.payment_account')" prop="payment_account_id">
                <el-select
                    v-model="state.form.payment_account_id"
                    style="width: 100%"
                    :placeholder="t('withdraw.index.Please select payment account')"
                    filterable
                >
                    <el-option
                        v-for="item in state.paymentAccountList"
                        :key="item.id"
                        :label="`${item.type === 'wechat' ? t('paymentAccount.index.WeChat') : t('paymentAccount.index.Alipay')} - ${item.account}`"
                        :value="item.id"
                    />
                </el-select>
                <div style="margin-top: 5px;">
                    <el-link type="primary" @click="goToPaymentAccount">{{ t('withdraw.index.Manage payment account') }}</el-link>
                </div>
            </el-form-item>
        </el-form>
        <template #footer>
                <el-button @click="state.dialogVisible = false">{{ t('withdraw.index.Cancel') }}</el-button>
                <el-button type="primary" :loading="state.submitting" @click="handleSubmit">{{ t('withdraw.index.Confirm') }}</el-button>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import { apply, getAvailableAmount, calculateFee } from '/@/api/merchant/withdraw/index'
import { index as getPaymentAccountList } from '/@/api/merchant/paymentAccount/index'
import { ElMessage } from 'element-plus'

defineOptions({
    name: 'merchant/withdraw/applyDialog',
})

const { t } = useI18n()
const router = useRouter()
const formRef = ref()
const emit = defineEmits(['success'])

const state = reactive({
    dialogVisible: false,
    submitting: false,
    availableAmount: '0.00',
    paymentAccountList: [] as anyObj[],
    config: {
        fee_rate: 0,
        min_amount: 0.01,
        max_amount: 0,
    },
    fee: 0,
    actualAmount: 0,
    form: {
        amount: 0,
        payment_account_id: 0,
        type: 'money',
    },
})

// 计算最大可提现金额，确保至少等于最小值
const maxAmount = computed(() => {
    const available = parseFloat(state.availableAmount) || 0
    const min = state.config.min_amount || 0.01
    const max = state.config.max_amount > 0 ? Math.min(available, state.config.max_amount) : available
    return max >= min ? max : min
})

const rules = computed(() => {
    const minAmount = state.config.min_amount || 0.01
    return {
        amount: [
            { required: true, message: t('withdraw.index.Please input amount'), trigger: 'blur' },
            { 
                type: 'number', 
                min: minAmount, 
                message: t('withdraw.index.Amount must be greater than min', { min: minAmount }), 
                trigger: 'blur' 
            },
        ],
        payment_account_id: [
            { required: true, message: t('withdraw.index.Please select payment account'), trigger: 'change' },
        ],
    }
})

const handleTypeChange = async () => {
    state.form.amount = 0
    state.fee = 0
    state.actualAmount = 0
    await loadAvailableAmount()
}

const calculateFeeLocal = (amount: number) => {
    if (state.config.fee_rate > 0) {
        state.fee = parseFloat((amount * state.config.fee_rate).toFixed(2))
        state.actualAmount = parseFloat((amount - state.fee).toFixed(2))
    } else {
        state.fee = 0
        state.actualAmount = amount
    }
}

const loadAvailableAmount = async () => {
    try {
        const res = await getAvailableAmount({ type: state.form.type })
        if (res.code == 1) {
            state.availableAmount = res.data.available_amount || '0.00'
            if (res.data.fee_rate !== undefined) {
                state.config.fee_rate = parseFloat(res.data.fee_rate) || 0
            }
            if (res.data.min_amount !== undefined) {
                state.config.min_amount = parseFloat(res.data.min_amount) || 0.01
            }
            if (res.data.max_amount !== undefined) {
                state.config.max_amount = parseFloat(res.data.max_amount) || 0
            }
        }
    } catch (error) {
        // 静默处理错误，不影响页面显示
    }
}

const handleAmountChange = async (value: number) => {
    if (value > 0) {
        try {
            const res = await calculateFee({ 
                amount: value,
                type: state.form.type 
            })
            if (res.code == 1) {
                state.fee = parseFloat(res.data.fee) || 0
                state.actualAmount = parseFloat(res.data.actual_amount) || 0
            } else {
                // API调用失败，使用本地计算
                calculateFeeLocal(value)
            }
        } catch (error) {
            // 静默处理错误，使用本地计算
            calculateFeeLocal(value)
        }
    } else {
        state.fee = 0
        state.actualAmount = 0
    }
}

const loadPaymentAccountList = async () => {
    try {
        const res = await getPaymentAccountList()
        if (res.code == 1) {
            state.paymentAccountList = res.data.list || []
        }
    } catch (error) {
        // 静默处理错误，不影响页面显示
    }
}

const handleSubmit = async () => {
    if (!formRef.value) return
    
    await formRef.value.validate(async (valid: boolean) => {
        if (!valid) return

        if (state.form.amount > parseFloat(state.availableAmount)) {
            ElMessage.error(t('withdraw.index.Amount exceeds available amount'))
            return
        }

        state.submitting = true
        try {
            const res = await apply({
                amount: state.form.amount,
                payment_account_id: state.form.payment_account_id,
                type: state.form.type,
            })
            if (res.code == 1) {
                ElMessage.success(t('withdraw.index.Apply success'))
                state.dialogVisible = false
                resetForm()
                emit('success')
            }
        } catch (error) {
            // 错误已由API层处理，这里不需要额外处理
        } finally {
            state.submitting = false
        }
    })
}

const resetForm = () => {
    state.form = {
        amount: 0,
        payment_account_id: 0,
        type: 'money',
    }
    state.fee = 0
    state.actualAmount = 0
    formRef.value?.resetFields()
}

const goToPaymentAccount = () => {
    router.push({ path: '/merchant/paymentAccount/index' })
}

const open = () => {
    state.dialogVisible = true
    loadAvailableAmount()
    loadPaymentAccountList()
    resetForm()
}

watch(() => state.dialogVisible, (val) => {
    if (!val) {
        resetForm()
    }
})

defineExpose({
    open,
})
</script>
