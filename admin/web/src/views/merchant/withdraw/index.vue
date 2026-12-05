<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('withdraw.index.Quick search placeholder')"
        >
            <el-button v-blur type="primary" class="table-header-operate" @click="showApplyDialog">
                <Icon name="el-icon-Plus" />
                {{ t('withdraw.index.Apply withdraw') }}
            </el-button>
            <el-button v-blur class="table-header-operate">
                <span class="table-header-operate-text">
                    {{ t('withdraw.index.Income') }}: <span style="color: #f56c6c; font-weight: bold;">¥{{ state.availableAmount }}</span>
                    <span style="margin: 0 8px; color: #dcdfe6;">|</span>
                    {{ t('withdraw.index.Deposit') }}: <span style="color: #e6a23c; font-weight: bold;">¥{{ state.availableDeposit }}</span>
                </span>
            </el-button>
        </TableHeader>

        <!-- 表格 -->
        <Table ref="tableRef" />

        <!-- 申请提现对话框 -->
        <ApplyDialog ref="applyDialogRef" @success="handleApplySuccess" />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, reactive, useTemplateRef } from 'vue'
import baTableClass from '/@/utils/baTable'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import ApplyDialog from './applyDialog.vue'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url, getAvailableAmount } from '/@/api/merchant/withdraw/index'

defineOptions({
    name: 'merchant/withdraw',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')
const applyDialogRef = useTemplateRef<InstanceType<typeof ApplyDialog>>('applyDialogRef')

const state = reactive({
    availableAmount: '0.00',
    availableDeposit: '0.00',
})

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('withdraw.index.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('withdraw.index.Id'), width: 70 },
            { label: t('withdraw.index.amount'), prop: 'amount', align: 'center', operator: '=', operatorPlaceholder: t('withdraw.index.amount') },
            { label: t('withdraw.index.fee'), prop: 'fee', align: 'center', operator: '=', operatorPlaceholder: t('withdraw.index.fee') },
            { label: t('withdraw.index.actual_amount'), prop: 'actual_amount', align: 'center', operator: '=', operatorPlaceholder: t('withdraw.index.actual_amount') },
            {
                label: t('withdraw.index.Withdraw type'),
                prop: 'withdraw_type',
                align: 'center',
                render: 'tag',
                custom: { income: 'primary', deposit: 'warning' },
                replaceValue: {
                    income: t('withdraw.index.Income'),
                    deposit: t('withdraw.index.Deposit'),
                },
                operator: '=',
            },
            {
                label: t('withdraw.index.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { pending: 'warning', approved: 'success', rejected: 'danger', paid: 'info' },
                replaceValue: {
                    pending: t('withdraw.index.Pending'),
                    approved: t('withdraw.index.Approved'),
                    rejected: t('withdraw.index.Rejected'),
                    paid: t('withdraw.index.Paid'),
                },
                operator: '=',
                operatorPlaceholder: t('withdraw.index.status'),
            },
            { label: t('withdraw.index.audit_remark'), prop: 'audit_remark', align: 'center', operator: 'LIKE', operatorPlaceholder: t('withdraw.index.Fuzzy query'), showOverflowTooltip: true },
            { label: t('withdraw.index.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE'},
        ],
        dblClickNotEditColumn: [undefined],
    }
)

provide('baTable', baTable)

const showApplyDialog = () => {
    applyDialogRef.value?.open()
}

const handleApplySuccess = () => {
    baTable.getData()
    loadAvailableAmount()
}

const loadAvailableAmount = async () => {
    try {
        // 获取余额
        const resMoney = await getAvailableAmount({ type: 'money' })
        if (resMoney.code == 1) {
            state.availableAmount = resMoney.data.available_amount || '0.00'
        }
        // 获取保证金
        const resDeposit = await getAvailableAmount({ type: 'deposit' })
        if (resDeposit.code == 1) {
            state.availableDeposit = resDeposit.data.available_amount || '0.00'
        }
    } catch (error) {
        // 静默处理错误，不影响页面显示
    }
}

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
    loadAvailableAmount()
})
</script>
