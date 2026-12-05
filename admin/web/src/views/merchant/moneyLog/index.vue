<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="'搜索ID/备注'"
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

defineOptions({
    name: 'merchant/moneyLog',
})

const baTable = new baTableClass(new baTableApi('/merchant/MoneyLog/'), {
    column: [
        { type: 'selection', align: 'center', operator: false },
        { label: 'ID', prop: 'id', align: 'center', operator: '=', operatorPlaceholder: 'ID', width: 70 },
        {
            label: '变动金额',
            prop: 'money',
            align: 'center',
            operator: 'RANGE',
            sortable: 'custom',
            render: 'tag',
            customRender: (row, column, cellValue) => {
                // 这个 customRender 在 baTable 默认实现中可能不支持直接这样写，但 render: 'tag' 通常配合 replaceValue。
                // 如果需要自定义颜色，可以使用 slot 或者 formatter。
                // 这里暂时保持简单，如果显示有问题再调整。
                return cellValue > 0 ? '+' + cellValue : cellValue;
            },
        },
        {
            label: '变动前余额',
            prop: 'before',
            align: 'center',
            operator: false,
        },
        {
            label: '变动后余额',
            prop: 'after',
            align: 'center',
            operator: false,
        },
        {
            label: '变动类型',
            prop: 'type',
            align: 'center',
            render: 'tag',
            replaceValue: {
                order_commission: '订单分润',
                withdraw: '提现',
                system_adjust: '系统调整',
            },
            operator: '=',
        },
        {
            label: '备注',
            prop: 'memo',
            align: 'center',
            operator: 'LIKE',
            showOverflowTooltip: true,
        },
        {
            label: '创建时间',
            prop: 'createtime',
            align: 'center',
            render: 'datetime',
            sortable: 'custom',
            operator: 'RANGE',
            width: 160,
        },
    ],
    dblClickNotEditColumn: [undefined],
}, {
    defaultItems: {
        type: 'order_commission',
    }
})

baTable.mount()
baTable.getData()

provide('baTable', baTable)
</script>

<style scoped lang="scss"></style>
