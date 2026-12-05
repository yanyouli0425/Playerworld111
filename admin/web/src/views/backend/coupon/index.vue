<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('coupon.coupon.Quick search placeholder')"
        />

        <!-- 表格 -->
        <Table ref="tableRef" />

        <!-- 表单 -->
        <PopupForm />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, useTemplateRef } from 'vue'
import baTableClass from '/@/utils/baTable'
import PopupForm from './popupForm.vue'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { defaultOptButtons } from '/@/components/table'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url } from '/@/api/backend/coupon/coupon'

defineOptions({
    name: 'coupon/index',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['weigh-sort', 'edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('coupon.coupon.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('coupon.coupon.Id'), width: 70 },
            { label: t('coupon.coupon.name'), prop: 'name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('coupon.coupon.Fuzzy query') },
            {
                label: t('coupon.coupon.type'),
                prop: 'type',
                align: 'center',
                render: 'tag',
                custom: { full_reduce: 'primary', no_threshold: 'success' },
                replaceValue: { full_reduce: t('coupon.coupon.Full reduce'), no_threshold: t('coupon.coupon.No threshold') },
            },
            { label: t('coupon.coupon.condition_amount'), prop: 'condition_amount', align: 'center', operator: '=', operatorPlaceholder: t('coupon.coupon.condition_amount'), width: 120 },
            { label: t('coupon.coupon.deduct_amount'), prop: 'deduct_amount', align: 'center', operator: '=', operatorPlaceholder: t('coupon.coupon.deduct_amount'), width: 120 },
            {
                label: t('coupon.coupon.validity_mode'),
                prop: 'validity_mode',
                align: 'center',
                render: 'tag',
                custom: { fixed_range: 'info', natural_day: 'success' },
                replaceValue: {
                    fixed_range: t('coupon.coupon.Validity fixed range'),
                    natural_day: t('coupon.coupon.Validity natural day'),
                },
                width: 130,
            },
            { label: t('coupon.coupon.valid_natural_days'), prop: 'valid_natural_days', align: 'center', operator: '=', width: 120 },
            { label: t('coupon.coupon.valid_start_time'), prop: 'valid_start_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('coupon.coupon.valid_end_time'), prop: 'valid_end_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('coupon.coupon.weigh'), prop: 'weigh', align: 'center', operator: '=', operatorPlaceholder: t('coupon.coupon.weigh'), width: 80 },
            { label: t('coupon.coupon.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('coupon.coupon.Operate'),
                align: 'center',
                width: '150',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            type: 'full_reduce',
            condition_amount: 0,
            deduct_amount: 0,
            validity_mode: 'fixed_range',
            valid_natural_days: 0,
            weigh: 0,
        },
    }
)

provide('baTable', baTable)

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()?.then(() => {
        baTable.dragSort()
    })
})
</script>

<style scoped lang="scss"></style>
