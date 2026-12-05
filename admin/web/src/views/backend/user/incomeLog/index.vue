<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('user.incomeLog.Quick search placeholder')"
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
import { url } from '/@/api/backend/user/incomeLog'

defineOptions({
    name: 'user/incomeLog',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('user.incomeLog.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('user.incomeLog.Id'), width: 70 },
            { label: t('user.incomeLog.user_id'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.incomeLog.Fuzzy query') },
            {
                label: t('user.incomeLog.type'),
                prop: 'type',
                align: 'center',
                render: 'tag',
                custom: { income: 'success', withdraw: 'danger' },
                replaceValue: {
                    income: t('user.incomeLog.Income'),
                    withdraw: t('user.incomeLog.Withdraw'),
                },
                operator: '=',
                operatorPlaceholder: t('user.incomeLog.type'),
            },
            { label: t('user.incomeLog.amount'), prop: 'amount', align: 'center', operator: '=', operatorPlaceholder: t('user.incomeLog.amount')},
            { label: t('user.incomeLog.before'), prop: 'before', align: 'center', operator: '=', operatorPlaceholder: t('user.incomeLog.before')},
            { label: t('user.incomeLog.after'), prop: 'after', align: 'center', operator: '=', operatorPlaceholder: t('user.incomeLog.after')},
            { label: t('user.incomeLog.relation_id'), prop: 'relation_id', align: 'center', operator: '=', operatorPlaceholder: t('user.incomeLog.relation_id')},
            { label: t('user.incomeLog.memo'), prop: 'memo', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.incomeLog.Fuzzy query'), showOverflowTooltip: true },
            { label: t('user.incomeLog.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE'},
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
