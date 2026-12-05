<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('coupon.activity.Quick search placeholder')"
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
import { url } from '/@/api/backend/coupon/activity'

defineOptions({
    name: 'coupon/activity',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['weigh-sort', 'edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('coupon.activity.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('coupon.activity.Id'), width: 70 },
            { label: t('coupon.activity.title'), prop: 'title', align: 'center', operator: 'LIKE', operatorPlaceholder: t('coupon.activity.Fuzzy query') },
            {
                label: t('coupon.activity.type'),
                prop: 'type',
                align: 'center',
                render: 'tag',
                custom: {
                    order_amount: 'primary',
                    invite_count: 'success',
                    new_user: 'warning',
                    register_time: 'info',
                    time_limit: 'danger',
                    cdk: 'default',
                    vip_monthly: 'warning',
                    vip_buy_today: 'success',
                    all_user_once: 'primary',
                    fixed_vip_once: 'info',
                },
                replaceValue: {
                    order_amount: t('coupon.activity.Order amount'),
                    invite_count: t('coupon.activity.Invite count'),
                    new_user: t('coupon.activity.New user'),
                    register_time: t('coupon.activity.Register time'),
                    time_limit: t('coupon.activity.Time limit'),
                    cdk: t('coupon.activity.CDK'),
                    vip_monthly: t('coupon.activity.Vip monthly'),
                    vip_buy_today: t('coupon.activity.Vip buy today'),
                    all_user_once: t('coupon.activity.All user once'),
                    fixed_vip_once: t('coupon.activity.Fixed vip once'),
                },
            },
            { label: t('coupon.activity.limit_number'), prop: 'limit_number', align: 'center', operator: '=', operatorPlaceholder: t('coupon.activity.limit_number'), width: 120 },
            { label: t('coupon.activity.limit_str'), prop: 'limit_str', align: 'center', operator: 'LIKE', operatorPlaceholder: t('coupon.activity.Fuzzy query'), width: 150 },
            { label: t('coupon.activity.start_time'), prop: 'start_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('coupon.activity.end_time'), prop: 'end_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            // {
            //     label: t('coupon.activity.is_show'),
            //     prop: 'is_show',
            //     align: 'center',
            //     render: 'tag',
            //     custom: { 0: 'danger', 1: 'success' },
            //     replaceValue: { 0: t('coupon.activity.Not visible'), 1: t('coupon.activity.Visible') },
            // },
            {
                label: t('coupon.activity.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('coupon.activity.Disable'), enable: t('coupon.activity.Enable') },
            },
            { label: t('coupon.activity.weigh'), prop: 'weigh', align: 'center', operator: '=', operatorPlaceholder: t('coupon.activity.weigh'), width: 80 },
            { label: t('coupon.activity.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('coupon.activity.Operate'),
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
            type: 'order_amount',
            limit_number: 0,
            limit_str: '',
            target_vip_ids: '',
            monthly_issue_enabled: 1,
            once_dispatched: 0,
            last_dispatch_time: 0,
            is_show: 0,
            status: 'enable',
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
