<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('user.tag.name') + '/' + t('user.tag.weight_base') })"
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
import { url, statistics } from '/@/api/backend/user/tag'
import { ElMessageBox } from 'element-plus'

defineOptions({
    name: 'user/tag/index',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['weigh-sort', 'edit', 'delete'])
optButtons.push({
    render: 'tipButton',
    name: 'statistics',
    title: t('user.tag.Statistics'),
    text: '',
    type: 'primary',
    icon: 'el-icon-DataAnalysis',
    class: 'table-row-statistics',
    disabledTip: false,
    click: (row: anyObj) => {
        statistics(row.id).then((res) => {
            ElMessageBox.alert(
                `<div style="line-height: 2;">
                    <p>${t('user.tag.User count')}: ${res.data.user_count}</p>
                    <p>${t('user.tag.Average weight')}: ${res.data.avg_weight}</p>
                    <p>${t('user.tag.Total weight')}: ${res.data.total_weight}</p>
                    <p>${t('user.tag.Average count')}: ${res.data.avg_count}</p>
                </div>`,
                t('user.tag.Statistics'),
                {
                    type: 'info',
                    dangerouslyUseHTMLString: true,
                }
            )
        })
    },
})

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('user.tag.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('user.tag.Id'), width: 70 },
            { label: t('user.tag.name'), prop: 'name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.tag.Fuzzy query') },
            { label: t('user.tag.weight_base'), prop: 'weight_base', align: 'center', operator: '=', operatorPlaceholder: t('user.tag.weight_base'), width: 120 },
            {
                label: t('user.tag.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('user.tag.Disable'), enable: t('user.tag.Enable') },
            },
            { label: t('user.tag.sort'), prop: 'weigh', align: 'center', operator: '=', operatorPlaceholder: t('user.tag.sort'), width: 80 },
            { label: t('user.tag.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('user.tag.Operate'),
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
            status: 'enable',
            weight_base: 1,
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
