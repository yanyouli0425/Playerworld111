<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('vip.order.order_no') })"
        />

        <!-- 表格 -->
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
import { url } from '/@/api/backend/vip/order'

defineOptions({
    name: 'vip/order',
})

const { t } = useI18n()

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('vip.order.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('vip.order.Id'), width: 70 },
            { label: t('vip.order.order_no'), prop: 'order_no', align: 'center', operator: 'LIKE', operatorPlaceholder: t('vip.order.Fuzzy query'), width: 180 },
            { label: t('vip.order.nickname'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('vip.order.nickname'), width: 120 },
            { label: t('vip.order.mobile'), prop: 'user.mobile', align: 'center', operator: 'LIKE', operatorPlaceholder: t('vip.order.mobile'), width: 130 },
            {
                label: t('vip.order.vip_name'),
                prop: 'vip.name',
                align: 'center',
                render: 'tag',
                operator: false,
            },
            { label: t('vip.order.original_price'), prop: 'original_price', align: 'center', operator: '=', operatorPlaceholder: t('vip.order.original_price'), width: 100 },
            { label: t('vip.order.price'), prop: 'price', align: 'center', operator: '=', operatorPlaceholder: t('vip.order.price'), width: 100 },
            { label: t('vip.order.discount'), prop: 'discount', align: 'center', operator: '=', operatorPlaceholder: t('vip.order.discount'), width: 100 },
            {
                label: t('vip.order.pay_type'),
                prop: 'pay_type',
                align: 'center',
                render: 'tag',
                custom: { alipay: 'success', wechat: 'success', balance: 'info' },
                replaceValue: { alipay: t('vip.order.Alipay'), wechat: t('vip.order.Wechat'), balance: t('vip.order.Balance') },
                operator: false,
            },
            {
                label: t('vip.order.pay_status'),
                prop: 'pay_status',
                align: 'center',
                render: 'tag',
                custom: { pending: 'warning', paid: 'success', cancelled: 'danger', unpaid: 'danger' },
                replaceValue: {
                    pending: t('vip.order.Pending'),
                    paid: t('vip.order.Paid'),
                    cancelled: t('vip.order.Cancelled'),
                    unpaid: t('vip.order.Unpaid'),
                },
                operator: false,
            },
            { label: t('vip.order.pay_time'), prop: 'pay_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('vip.order.start_time'), prop: 'start_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('vip.order.expire_time'), prop: 'expire_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('vip.order.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
        ],
        dblClickNotEditColumn: [undefined],
    }
)

provide('baTable', baTable)

baTable.mount()
baTable.getData()
</script>

<style scoped lang="scss"></style>
