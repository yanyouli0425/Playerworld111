<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('user.rechargeOrder.Quick search placeholder')"
        />

        <!-- 表格 -->
        <Table ref="tableRef" />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, useTemplateRef } from 'vue'
import baTableClass from '/@/utils/baTable'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url } from '/@/api/backend/user/rechargeOrder'

defineOptions({
    name: 'user/rechargeOrder',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('user.rechargeOrder.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('user.rechargeOrder.Id'), width: 70 },
            { label: t('user.rechargeOrder.order_no'), prop: 'order_no', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.rechargeOrder.Fuzzy query'), width: 180 },
            { label: t('user.rechargeOrder.User nickname'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.rechargeOrder.Fuzzy query'), width: 120 },
            { label: t('user.rechargeOrder.amount'), prop: 'amount', align: 'center', operator: '=', operatorPlaceholder: t('user.rechargeOrder.amount'), width: 120 },
            {
                label: t('user.rechargeOrder.pay_type'),
                prop: 'pay_type',
                align: 'center',
                render: 'tag',
                custom: { wechat: 'success', alipay: 'primary', apple: 'warning' },
                replaceValue: {
                    wechat: t('user.rechargeOrder.Wechat'),
                    alipay: t('user.rechargeOrder.Alipay'),
                    apple: t('user.rechargeOrder.Apple'),
                },
            },
            {
                label: t('user.rechargeOrder.pay_client'),
                prop: 'pay_client',
                align: 'center',
                render: 'tag',
                custom: { app: 'info', h5: 'warning', pc: 'success' },
                replaceValue: {
                    app: t('user.rechargeOrder.PayClientApp'),
                    h5: t('user.rechargeOrder.PayClientH5'),
                    pc: t('user.rechargeOrder.PayClientPc'),
                },
            },
            {
                label: t('user.rechargeOrder.pay_status'),
                prop: 'pay_status',
                align: 'center',
                render: 'tag',
                custom: { unpaid: 'info', paid: 'success', cancelled: 'warning' },
                replaceValue: {
                    unpaid: t('user.rechargeOrder.Unpaid'),
                    paid: t('user.rechargeOrder.Paid'),
                    cancelled: t('user.rechargeOrder.Cancelled'),
                },
            },
            { label: t('user.rechargeOrder.pay_time'), prop: 'pay_time', align: 'center', operator: 'RANGE', width: 180, render: 'datetime' },
            { label: t('user.rechargeOrder.Create time'), prop: 'create_time', align: 'center', operator: 'RANGE', width: 180, render: 'datetime' },
        ],
    }
)

provide('baTable', baTable)

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
})
</script>
