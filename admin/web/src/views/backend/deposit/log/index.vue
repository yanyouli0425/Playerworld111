<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('deposit.log.Quick search placeholder')"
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
import { url } from '/@/api/backend/deposit/log'

defineOptions({
    name: 'deposit/log',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('deposit.log.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('deposit.log.Id'), width: 70 },
            { label: t('deposit.log.user_id'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('deposit.log.Fuzzy query'), width: 120 },
            {
                label: t('deposit.log.target_type'),
                prop: 'target_type',
                align: 'center',
                render: 'tag',
                custom: { accompany: 'primary', club: 'success' },
                replaceValue: {
                    accompany: t('deposit.log.Accompany'),
                    club: t('deposit.log.Club'),
                },
                operator: '=',
                operatorPlaceholder: t('deposit.log.target_type'),
                width: 100,
            },
            { label: t('deposit.log.target_id'), prop: 'target_id', align: 'center', operator: '=', operatorPlaceholder: t('deposit.log.target_id'), width: 100 },
            {
                label: t('deposit.log.type'),
                prop: 'type',
                align: 'center',
                render: 'tag',
                custom: { pay: 'success', deduct: 'danger', withdraw: 'warning', refund: 'info' },
                replaceValue: {
                    pay: t('deposit.log.Pay'),
                    deduct: t('deposit.log.Deduct'),
                    withdraw: t('deposit.log.Withdraw'),
                    refund: t('deposit.log.Refund'),
                },
                operator: '=',
                operatorPlaceholder: t('deposit.log.type'),
                width: 100,
            },
            { label: t('deposit.log.amount'), prop: 'amount', align: 'center', operator: '=', operatorPlaceholder: t('deposit.log.amount'), width: 120 },
            { label: t('deposit.log.before'), prop: 'before', align: 'center', operator: '=', operatorPlaceholder: t('deposit.log.before'), width: 120 },
            { label: t('deposit.log.after'), prop: 'after', align: 'center', operator: '=', operatorPlaceholder: t('deposit.log.after'), width: 120 },
            { label: t('deposit.log.relation_id'), prop: 'relation_id', align: 'center', operator: '=', operatorPlaceholder: t('deposit.log.relation_id'), width: 100 },
            { label: t('deposit.log.memo'), prop: 'memo', align: 'center', operator: 'LIKE', operatorPlaceholder: t('deposit.log.Fuzzy query'), showOverflowTooltip: true },
            { label: t('deposit.log.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
        ],
        dblClickNotEditColumn: [undefined],
    }
)

provide('baTable', baTable)

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
})
</script>

<style scoped lang="scss"></style>
