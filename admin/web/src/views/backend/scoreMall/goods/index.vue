<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('scoreMall.goods.name') })"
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
import { url } from '/@/api/backend/scoreMall/goods'

defineOptions({
    name: 'scoreMall/goods',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['weigh-sort', 'edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('scoreMall.goods.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('scoreMall.goods.Id'), width: 70 },
            { label: t('scoreMall.goods.category_id'), prop: 'category.name', align: 'center', operator: false, render: 'tag' },
            { label: t('scoreMall.goods.name'), prop: 'name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('scoreMall.goods.Fuzzy query') },
            { label: t('scoreMall.goods.price'), prop: 'price', align: 'center', operator: '=', operatorPlaceholder: t('scoreMall.goods.price'), width: 100 },
            { label: t('scoreMall.goods.freight'), prop: 'freight', align: 'center', operator: '=', operatorPlaceholder: t('scoreMall.goods.freight'), width: 100 },
            { label: t('scoreMall.goods.stock'), prop: 'stock', align: 'center', operator: '=', operatorPlaceholder: t('scoreMall.goods.stock'), width: 80 },
            { label: t('scoreMall.goods.sales'), prop: 'sales', align: 'center', operator: '=', operatorPlaceholder: t('scoreMall.goods.sales'), width: 80 },
            {
                label: t('scoreMall.goods.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('scoreMall.goods.Disable'), enable: t('scoreMall.goods.Enable') },
            },
            { label: t('scoreMall.goods.weigh'), prop: 'weigh', align: 'center', operator: '=', operatorPlaceholder: t('scoreMall.goods.weigh'), width: 80 },
            { label: t('scoreMall.goods.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('scoreMall.goods.Operate'),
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
            weigh: 0,
            status: 'enable',
            price: 0,
            freight: 0,
            stock: 0,
            sales: 0,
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
