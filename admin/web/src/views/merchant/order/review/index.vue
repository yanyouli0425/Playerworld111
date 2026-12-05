<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table && baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />
        <TableHeader :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']" :quick-search-placeholder="t('order.review.Quick search placeholder')" />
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
import { url } from '/@/api/merchant/order/review'

defineOptions({
    name: 'merchant/order/review',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('order.review.Id'), prop: 'id', align: 'center', operator: 'eq', width: 70 },
            {
                label: t('order.review.review_type'),
                prop: 'review_type',
                align: 'center',
                render: 'tag',
                custom: { accompany: 'primary', game_zone: 'success' },
                replaceValue: {
                    accompany: t('order.review.Accompany Review'),
                    game_zone: t('order.review.Game Zone Review'),
                },
                operator: 'eq',
                width: 120,
            },
            { label: t('order.review.rating'), prop: 'rating', align: 'center', operator: '=', width: 90 },
            { label: t('order.review.content'), prop: 'content', align: 'center', operator: 'LIKE' },
            { label: t('order.review.user_nickname'), prop: 'user.nickname', align: 'center', operator: 'LIKE' },
            { label: t('order.review.order_id'), prop: 'order.order_no', align: 'center', operator: 'eq' },
            {
                label: t('order.review.audit_status'),
                prop: 'audit_status',
                align: 'center',
                render: 'tag',
                custom: { pending: 'warning', pass: 'success', reject: 'danger' },
                replaceValue: {
                    pending: t('order.review.Pending'),
                    pass: t('order.review.Pass'),
                    reject: t('order.review.Reject'),
                },
                operator: '=',
            },
            { label: t('order.review.create_time'), prop: 'create_time', align: 'center', operator: 'RANGE', sortable: 'custom', render: 'datetime' },
        ],
        // 商家端无审核、删除等操作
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
