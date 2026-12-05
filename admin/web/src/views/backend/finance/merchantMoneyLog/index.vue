<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('finance.merchantMoneyLog.Quick search placeholder')"
        />

        <Table />
    </div>
</template>

<script setup lang="ts">
import { provide } from 'vue'
import baTableClass from '/@/utils/baTable'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url } from '/@/api/backend/finance/merchantMoneyLog'

defineOptions({
    name: 'finance/merchantMoneyLog/index',
})

const { t } = useI18n()

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('finance.merchantMoneyLog.Id'), prop: 'id', align: 'center', operator: '=', width: 70 },
            { label: t('finance.merchantMoneyLog.merchant_id'), prop: 'merchant_id', align: 'center', operator: '=', width: 100 },
            { label: t('finance.merchantMoneyLog.club_name'), prop: 'merchant.club_name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('Fuzzy query') },
            { label: t('finance.merchantMoneyLog.money'), prop: 'money', align: 'center', operator: 'RANGE', sortable: 'custom' },
            { label: t('finance.merchantMoneyLog.before'), prop: 'before', align: 'center', operator: 'RANGE', sortable: 'custom' },
            { label: t('finance.merchantMoneyLog.after'), prop: 'after', align: 'center', operator: 'RANGE', sortable: 'custom' },
            {
                label: t('finance.merchantMoneyLog.type'),
                prop: 'type',
                align: 'center',
                render: 'tag',
                operator: '=',
                operatorPlaceholder: t('finance.merchantMoneyLog.type'),
                width: 160,
                custom: {
                    order_commission: 'primary',
                    withdraw_fee: 'warning',
                    income: 'success',
                    withdraw: 'info',
                },
                replaceValue: {
                    order_commission: t('finance.merchantMoneyLog.typeOrderCommission'),
                    withdraw_fee: t('finance.merchantMoneyLog.typeWithdrawFee'),
                    income: t('finance.merchantMoneyLog.typeIncome'),
                    withdraw: t('finance.merchantMoneyLog.typeWithdraw'),
                },
            },
            { label: t('finance.merchantMoneyLog.memo'), prop: 'memo', align: 'center', operator: 'LIKE', operatorPlaceholder: t('Fuzzy query'), showOverflowTooltip: true },
            {
                label: t('finance.merchantMoneyLog.is_rollback'),
                prop: 'is_rollback',
                align: 'center',
                render: 'tag',
                custom: { 0: 'success', 1: 'info' },
                replaceValue: { '0': t('finance.merchantMoneyLog.No'), '1': t('finance.merchantMoneyLog.Yes') },
                operator: '=',
                width: 100,
            },
            { label: t('finance.merchantMoneyLog.createtime'), prop: 'createtime', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
        ],
        dblClickNotEditColumn: [undefined],
    }
)

provide('baTable', baTable)

baTable.mount()
baTable.getData()
</script>

<style scoped lang="scss"></style>
