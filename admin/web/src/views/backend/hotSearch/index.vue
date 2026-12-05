<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('hotSearch.Quick search placeholder')"
        >
            <div class="table-header-buttons">
                <el-button
                    v-blur
                    @click="onAuditPass"
                    type="success"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-CircleCheck" />
                    <span class="table-header-operate-text">{{ t('hotSearch.Batch audit pass') }}</span>
                </el-button>
                <el-button
                    v-blur
                    @click="onAuditReject"
                    type="danger"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-CircleClose" />
                    <span class="table-header-operate-text">{{ t('hotSearch.Batch audit reject') }}</span>
                </el-button>
            </div>
        </TableHeader>

        <!-- 表格 -->
        <Table ref="tableRef" />

        <!-- 表单 -->
        <PopupForm />

        <!-- 审核对话框 -->
        <AuditDialog />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, useTemplateRef } from 'vue'
import baTableClass from '/@/utils/baTable'
import PopupForm from './popupForm.vue'
import AuditDialog from './auditDialog.vue'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import Icon from '/@/components/icon/index.vue'
import { defaultOptButtons } from '/@/components/table'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url } from '/@/api/backend/hotSearch'
import { ElMessageBox } from 'element-plus'

defineOptions({
    name: 'hotSearch/index',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = [
    ...defaultOptButtons(['weigh-sort', 'edit', 'delete']),
    {
        render: 'tipButton' as const,
        name: 'auditPass',
        title: t('hotSearch.Audit pass'),
        type: 'primary' as const,
        icon: 'fa fa-check',
        class: 'table-row-audit-pass',
        display: (row: anyObj) => row.audit_status === 'pending',
        click: (row: anyObj) => {
            ElMessageBox.confirm(t('hotSearch.Confirm audit pass'), t('hotSearch.Audit pass'), {
                confirmButtonText: t('Confirm'),
                cancelButtonText: t('Cancel'),
                type: 'warning',
            })
                .then(() => {
                    baTable.api.postData('audit', { ids: row.id.toString(), audit_status: 'pass' }).then(() => {
                        baTable.onTableHeaderAction('refresh', {})
                    })
                })
                .catch(() => {})
        },
    },
    {
        render: 'tipButton' as const,
        name: 'auditReject',
        title: t('hotSearch.Audit reject'),
        type: 'danger' as const,
        icon: 'fa fa-times',
        class: 'table-row-audit-reject',
        display: (row: anyObj) => row.audit_status === 'pending',
        click: (row: anyObj) => {
            baTable.form.items = { id: row.id, audit_remark: '' }
            baTable.toggleForm('auditReject')
        },
    },
]

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('hotSearch.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('hotSearch.Id'), width: 70 },
            {
                label: t('hotSearch.type'),
                prop: 'type',
                align: 'center',
                render: 'tag',
                custom: { post: 'primary', accompany: 'success' },
                replaceValue: { post: t('hotSearch.Post'), accompany: t('hotSearch.Accompany') },
                operator: '=',
                operatorPlaceholder: t('hotSearch.type'),
            },
            { label: t('hotSearch.keyword'), prop: 'keyword', align: 'center', operator: 'LIKE', operatorPlaceholder: t('hotSearch.Fuzzy query') },
            { label: t('hotSearch.search_count'), prop: 'search_count', align: 'center', operator: '=', operatorPlaceholder: t('hotSearch.search_count'), width: 100 },
            { label: t('hotSearch.last_search_time'), prop: 'last_search_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('hotSearch.audit_status'),
                prop: 'audit_status',
                align: 'center',
                render: 'tag',
                custom: { pending: 'warning', pass: 'success', reject: 'danger' },
                replaceValue: {
                    pending: t('hotSearch.Pending'),
                    pass: t('hotSearch.Pass'),
                    reject: t('hotSearch.Reject'),
                },
                operator: '=',
                operatorPlaceholder: t('hotSearch.audit_status'),
                width: 120,
            },
            { label: t('hotSearch.audit_remark'), prop: 'audit_remark', align: 'center', operator: 'LIKE', operatorPlaceholder: t('hotSearch.Fuzzy query'), showOverflowTooltip: true },
            { label: t('hotSearch.audit_time'), prop: 'audit_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('hotSearch.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('hotSearch.Disable'), enable: t('hotSearch.Enable') },
                operator: '=',
                operatorPlaceholder: t('hotSearch.status'),
            },
            { label: t('hotSearch.weigh'), prop: 'weigh', align: 'center', operator: '=', operatorPlaceholder: t('hotSearch.weigh'), width: 80 },
            { label: t('hotSearch.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('hotSearch.Operate'),
                align: 'center',
                width: '200',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            type: 'post',
            keyword: '',
            search_count: 0,
            audit_status: 'pending',
            status: 'enable',
            weigh: 0,
        },
    }
)

// 批量审核通过
const onAuditPass = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    const ids = baTable.table.selection.map((item: anyObj) => item.id)
    ElMessageBox.confirm(t('hotSearch.Confirm audit pass'), t('hotSearch.Audit pass'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        type: 'warning',
    })
        .then(() => {
            baTable.api.postData('audit', { ids: ids.join(','), audit_status: 'pass' }).then(() => {
                baTable.onTableHeaderAction('refresh', {})
                baTable.table.selection = []
            })
        })
        .catch(() => {})
}

// 批量审核拒绝
const onAuditReject = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    const ids = baTable.table.selection.map((item: anyObj) => item.id)
    baTable.form.items = { ids: ids, audit_remark: '' }
    baTable.toggleForm('auditReject')
}

provide('baTable', baTable)

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()?.then(() => {
        baTable.dragSort()
    })
})
</script>

<style scoped lang="scss">
.table-header-buttons {
    margin-left: 10px;
    display: inline-flex;
    gap: 10px;
}

.table-header-operate {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
</style>
