<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('finance.platformIncomeLog.Quick search placeholder')"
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
import { url } from '/@/api/backend/finance/platformIncomeLog'

defineOptions({
    name: 'finance/platformIncomeLog/index',
})

const { t } = useI18n()

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('finance.platformIncomeLog.Id'), prop: 'id', align: 'center', operator: '=', width: 70 },
            { label: t('finance.platformIncomeLog.amount'), prop: 'amount', align: 'center', operator: 'RANGE', sortable: 'custom' },
            { label: t('finance.platformIncomeLog.before'), prop: 'before', align: 'center', operator: 'RANGE', sortable: 'custom' },
            { label: t('finance.platformIncomeLog.after'), prop: 'after', align: 'center', operator: 'RANGE', sortable: 'custom' },
            {
                label: t('finance.platformIncomeLog.type'),
                prop: 'type',
                align: 'center',
                render: 'tag',
                operator: '=',
                operatorPlaceholder: t('finance.platformIncomeLog.type'),
                width: 160,
                custom: {
                    order_commission: 'primary',
                    withdraw_fee: 'warning',
                    income: 'success',
                },
                replaceValue: {
                    order_commission: t('finance.platformIncomeLog.typeOrderCommission'),
                    withdraw_fee: t('finance.platformIncomeLog.typeWithdrawFee'),
                    income: t('finance.platformIncomeLog.typeIncome'),
                },
            },
            { label: t('finance.platformIncomeLog.source_id'), prop: 'source_id', align: 'center', operator: '=', width: 100 },
            { label: t('finance.platformIncomeLog.source_no'), prop: 'source_no', align: 'center', operator: 'LIKE', operatorPlaceholder: t('Fuzzy query') },
            { label: t('finance.platformIncomeLog.memo'), prop: 'memo', align: 'center', operator: 'LIKE', operatorPlaceholder: t('Fuzzy query'), showOverflowTooltip: true },
            {
                label: t('finance.platformIncomeLog.is_rollback'),
                prop: 'is_rollback',
                align: 'center',
                render: 'tag',
                custom: { 0: 'success', 1: 'info' },
                replaceValue: { '0': t('finance.platformIncomeLog.No'), '1': t('finance.platformIncomeLog.Yes') },
                operator: '=',
                width: 100,
            },
            { label: t('finance.platformIncomeLog.createtime'), prop: 'createtime', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
        ],
        dblClickNotEditColumn: [undefined],
    }
)

provide('baTable', baTable)

baTable.mount()
baTable.getData()
</script>

<style scoped lang="scss"></style>
