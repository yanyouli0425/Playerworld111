<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('scoreMall.expressCompany.name') + ',' + t('scoreMall.expressCompany.code') })"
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
import { url } from '/@/api/backend/scoreMall/expressCompany'

defineOptions({
    name: 'scoreMall/expressCompany',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['weigh-sort', 'edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('scoreMall.expressCompany.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('scoreMall.expressCompany.Id'), width: 70 },
            { label: t('scoreMall.expressCompany.name'), prop: 'name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('scoreMall.expressCompany.Fuzzy query') },
            { label: t('scoreMall.expressCompany.code'), prop: 'code', align: 'center', operator: 'LIKE', operatorPlaceholder: t('scoreMall.expressCompany.Fuzzy query') },
            {
                label: t('scoreMall.expressCompany.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('scoreMall.expressCompany.Disable'), enable: t('scoreMall.expressCompany.Enable') },
            },
            { label: t('scoreMall.expressCompany.weigh'), prop: 'weigh', align: 'center', operator: '=', operatorPlaceholder: t('scoreMall.expressCompany.weigh'), width: 80 },
            { label: t('scoreMall.expressCompany.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('scoreMall.expressCompany.Operate'),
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
