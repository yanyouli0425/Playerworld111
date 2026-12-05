<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('distribution.index.Quick search placeholder')"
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
import { url } from '/@/api/backend/distribution/index'

defineOptions({
    name: 'distribution/index',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('distribution.index.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('distribution.index.Id'), width: 70 },
            { label: t('distribution.index.user_id'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('distribution.index.Fuzzy query') },
            { label: t('distribution.index.amount'), prop: 'amount', align: 'center', operator: '=', operatorPlaceholder: t('distribution.index.amount'), render: 'money' },
            { label: t('distribution.index.before'), prop: 'before', align: 'center', operator: '=', operatorPlaceholder: t('distribution.index.before'), render: 'money' },
            { label: t('distribution.index.after'), prop: 'after', align: 'center', operator: '=', operatorPlaceholder: t('distribution.index.after'), render: 'money' },
            { label: t('distribution.index.distribution_user_id'), prop: 'distribution_user_id', align: 'center', operator: '=', operatorPlaceholder: t('distribution.index.distribution_user_id') },
            { label: t('distribution.index.commission_rate'), prop: 'commission_rate', align: 'center', operator: '=', operatorPlaceholder: t('distribution.index.commission_rate'), render: 'percent' },
            { label: t('distribution.index.order_no'), prop: 'order_id', align: 'center', operator: '=', operatorPlaceholder: t('distribution.index.order_no') },
            { label: t('distribution.index.memo'), prop: 'memo', align: 'center', operator: 'LIKE', operatorPlaceholder: t('distribution.index.Fuzzy query'), showOverflowTooltip: true },
            { label: t('distribution.index.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE'},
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
