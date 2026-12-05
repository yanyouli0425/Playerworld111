<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('hotUpdate.version.Quick search placeholder')"
        />
        <Table ref="tableRef" />
        <PopupForm />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, useTemplateRef } from 'vue'
import { ElMessageBox } from 'element-plus'
import { useI18n } from 'vue-i18n'
import baTableClass from '/@/utils/baTable'
import { baTableApi } from '/@/api/common'
import { defaultOptButtons } from '/@/components/table'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import PopupForm from './popupForm.vue'
import { setLatest, url } from '/@/api/backend/hotUpdate/version'

defineOptions({
    name: 'hotUpdate/version/index',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = [
    ...defaultOptButtons(['edit', 'delete']),
    {
        render: 'tipButton' as const,
        name: 'setLatest',
        title: t('hotUpdate.version.Set latest'),
        type: 'primary' as const,
        icon: 'fa fa-check',
        display: (row: anyObj) => Number(row.is_latest) !== 1,
        click: (row: anyObj) => {
            ElMessageBox.confirm(t('hotUpdate.version.Confirm set latest'), t('hotUpdate.version.Set latest'), {
                confirmButtonText: t('Confirm'),
                cancelButtonText: t('Cancel'),
                type: 'warning',
            })
                .then(() => {
                    setLatest({ id: Number(row.id) }).then(() => {
                        baTable.onTableHeaderAction('refresh', {})
                    })
                })
                .catch(() => {})
        },
    },
]

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('hotUpdate.version.Id'), prop: 'id', align: 'center', width: 70, operator: '=' },
            { label: t('hotUpdate.version.version'), prop: 'version', align: 'center', operator: 'LIKE' },
            {
                label: t('hotUpdate.version.is_force'),
                prop: 'is_force',
                align: 'center',
                render: 'tag',
                custom: { 0: 'info', 1: 'danger' },
                replaceValue: { 0: t('hotUpdate.version.No'), 1: t('hotUpdate.version.Yes') },
                operator: '=',
            },
            {
                label: t('hotUpdate.version.is_latest'),
                prop: 'is_latest',
                align: 'center',
                render: 'tag',
                custom: { 0: 'info', 1: 'success' },
                replaceValue: { 0: t('hotUpdate.version.No'), 1: t('hotUpdate.version.Yes') },
                operator: '=',
            },
            { label: t('hotUpdate.version.wgt_file'), prop: 'wgt_file', align: 'center', operator: 'LIKE', showOverflowTooltip: true },
            { label: t('hotUpdate.version.update_desc'), prop: 'update_desc', align: 'center', operator: false, showOverflowTooltip: true },
            {
                label: t('hotUpdate.version.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('hotUpdate.version.Disable'), enable: t('hotUpdate.version.Enable') },
                operator: '=',
            },
            { label: t('hotUpdate.version.publish_time'), prop: 'publish_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('hotUpdate.version.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('hotUpdate.version.Operate'), align: 'center', width: 220, render: 'buttons', buttons: optButtons, operator: false },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            version: '',
            is_force: 0,
            update_desc: '',
            wgt_file: '',
            status: 'enable',
            is_latest: 0,
            publish_time: '',
        },
    }
)

provide('baTable', baTable)
onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
})
</script>

