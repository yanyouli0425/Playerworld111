<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('coupon.userCoupon.Quick search placeholder')"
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
import { url } from '/@/api/backend/coupon/userCoupon'

defineOptions({
    name: 'coupon/userCoupon',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('coupon.userCoupon.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('coupon.userCoupon.Id'), width: 70 },
            { label: t('coupon.userCoupon.User nickname'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('coupon.userCoupon.Fuzzy query'), width: 120 },
            { label: t('coupon.userCoupon.Activity title'), prop: 'activity.title', align: 'center', operator: 'LIKE', operatorPlaceholder: t('coupon.userCoupon.Fuzzy query'), width: 150 },
            { label: t('coupon.userCoupon.coupon_name'), prop: 'coupon_name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('coupon.userCoupon.Fuzzy query') },
            { label: t('coupon.userCoupon.coupon_code'), prop: 'coupon_code', align: 'center', operator: 'LIKE', operatorPlaceholder: t('coupon.userCoupon.Fuzzy query'), width: 150 },
            {
                label: t('coupon.userCoupon.type'),
                prop: 'type',
                align: 'center',
                render: 'tag',
                custom: { full_reduce: 'primary', no_threshold: 'success' },
                replaceValue: { full_reduce: t('coupon.userCoupon.Full reduce'), no_threshold: t('coupon.userCoupon.No threshold') },
            },
            { label: t('coupon.userCoupon.condition_amount'), prop: 'condition_amount', align: 'center', operator: '=', operatorPlaceholder: t('coupon.userCoupon.condition_amount'), width: 120 },
            { label: t('coupon.userCoupon.deduct_amount'), prop: 'deduct_amount', align: 'center', operator: '=', operatorPlaceholder: t('coupon.userCoupon.deduct_amount'), width: 120 },
            { label: t('coupon.userCoupon.obtain_time'), prop: 'obtain_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('coupon.userCoupon.expire_time'), prop: 'expire_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('coupon.userCoupon.use_status'),
                prop: 'use_status',
                align: 'center',
                render: 'tag',
                custom: { unused: 'info', used: 'success', expired: 'danger' },
                replaceValue: {
                    unused: t('coupon.userCoupon.Unused'),
                    used: t('coupon.userCoupon.Used'),
                    expired: t('coupon.userCoupon.Expired'),
                },
            },
            { label: t('coupon.userCoupon.use_time'), prop: 'use_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('coupon.userCoupon.order_id'), prop: 'order_id', align: 'center', operator: '=', operatorPlaceholder: t('coupon.userCoupon.order_id'), width: 100 },
            { label: t('coupon.userCoupon.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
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
