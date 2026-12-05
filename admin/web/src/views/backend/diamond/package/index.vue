<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('diamond.package.Quick search placeholder')"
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
import { url } from '/@/api/backend/diamond/package'

defineOptions({
    name: 'diamond/package',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['weigh-sort', 'edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('diamond.package.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('diamond.package.Id'), width: 70 },
            { label: t('diamond.package.name'), prop: 'name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('diamond.package.Fuzzy query') },
            {
                label: t('diamond.package.appleProductId'),
                prop: 'apple_product_id',
                align: 'left',
                minWidth: 160,
                showOverflowTooltip: true,
                operator: false,
            },
            { label: t('diamond.package.pay_amount'), prop: 'pay_amount', align: 'center', operator: '=', operatorPlaceholder: t('diamond.package.pay_amount'), width: 120 },
            { label: t('diamond.package.diamond_amount'), prop: 'diamond_amount', align: 'center', operator: '=', operatorPlaceholder: t('diamond.package.diamond_amount'), width: 120 },
            { label: t('diamond.package.bonus_diamond'), prop: 'bonus_diamond', align: 'center', operator: '=', operatorPlaceholder: t('diamond.package.bonus_diamond'), width: 120 },
            { label: t('diamond.package.total_diamond'), prop: 'total_diamond', align: 'center', operator: '=', operatorPlaceholder: t('diamond.package.total_diamond'), width: 120 },
            {
                label: t('diamond.package.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('diamond.package.Disable'), enable: t('diamond.package.Enable') },
                operator: '=',
                operatorPlaceholder: t('diamond.package.status'),
                width: 100,
            },
            { label: t('diamond.package.weigh'), prop: 'weigh', align: 'center', operator: '=', operatorPlaceholder: t('diamond.package.weigh'), width: 80 },
            { label: t('diamond.package.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('diamond.package.Operate'),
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
            apple_product_id: '',
            pay_amount: 0,
            diamond_amount: 0,
            bonus_diamond: 0,
            total_diamond: 0,
            weigh: 0,
            status: 'enable',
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
