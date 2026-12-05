<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('user.profileAudit.Quick search placeholder')"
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
                    <span class="table-header-operate-text">{{ t('user.profileAudit.Batch audit pass') }}</span>
                </el-button>
                <el-button
                    v-blur
                    @click="onAuditReject"
                    type="danger"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-CircleClose" />
                    <span class="table-header-operate-text">{{ t('user.profileAudit.Batch audit reject') }}</span>
                </el-button>
            </div>
        </TableHeader>

        <!-- 表格 -->
        <Table ref="tableRef" />

        <!-- 审核对话框 -->
        <AuditDialog />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, useTemplateRef } from 'vue'
import baTableClass from '/@/utils/baTable'
import AuditDialog from './auditDialog.vue'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import Icon from '/@/components/icon/index.vue'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url } from '/@/api/backend/user/profileAudit'
import { ElMessageBox } from 'element-plus'

defineOptions({
    name: 'user/profileAudit',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = [
    {
        render: 'tipButton',
        name: 'auditPass',
        title: t('user.profileAudit.Audit pass'),
        text: t('user.profileAudit.Audit pass'),
        type: 'success',
        icon: 'el-icon-CircleCheck',
        class: 'table-row-audit-pass',
        disabledTip: false,
        display: (row: anyObj) => row.audit_status === 'pending',
        click: (row: anyObj) => {
            onAuditPassSingle(row.id)
        },
    },
    {
        render: 'tipButton',
        name: 'auditReject',
        title: t('user.profileAudit.Audit reject'),
        text: t('user.profileAudit.Audit reject'),
        type: 'danger',
        icon: 'el-icon-CircleClose',
        class: 'table-row-audit-reject',
        disabledTip: false,
        display: (row: anyObj) => row.audit_status === 'pending',
        click: (row: anyObj) => {
            onAuditRejectSingle(row.id)
        },
    },
]

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('user.profileAudit.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('user.profileAudit.Id'), width: 70 },
            { label: t('user.profileAudit.user_id'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.profileAudit.Fuzzy query') },
            {
                label: t('user.profileAudit.type'),
                prop: 'type',
                align: 'center',
                render: 'tag',
                custom: { avatar: 'primary', background: 'success', accompany_background: 'warning' },
                replaceValue: {
                    avatar: t('user.profileAudit.Avatar'),
                    background: t('user.profileAudit.Background'),
                    accompany_background: t('user.profileAudit.Accompany background'),
                },
                width: 100,
            },
            {
                label: t('user.profileAudit.file_url'),
                prop: 'file_url',
                align: 'center',
                render: 'image',
                width: 100,
            },
            {
                label: t('user.profileAudit.audit_status'),
                prop: 'audit_status',
                align: 'center',
                render: 'tag',
                custom: { pending: 'warning', pass: 'success', reject: 'danger' },
                replaceValue: {
                    pending: t('user.profileAudit.Pending'),
                    pass: t('user.profileAudit.Pass'),
                    reject: t('user.profileAudit.Reject'),
                },
                width: 120,
            },
            { label: t('user.profileAudit.audit_remark'), prop: 'audit_remark', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.profileAudit.Fuzzy query'), showOverflowTooltip: true },
            { label: t('user.profileAudit.audit_time'), prop: 'audit_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('user.profileAudit.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('user.profileAudit.Operate'),
                align: 'center',
                width: '280',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
                fixed: 'right',
            },
        ],
        dblClickNotEditColumn: [undefined],
    }
)

// 批量审核通过
const onAuditPass = () => {
    const ids = baTable.table.selection?.map((item: anyObj) => item.id) || []
    if (ids.length === 0) {
        return
    }
    ElMessageBox.confirm(t('user.profileAudit.Confirm audit pass'), t('user.profileAudit.Audit pass'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        type: 'warning',
    })
        .then(() => {
            baTable.api
                .postData('auditPass', { ids: ids.join(',') })
                .then(() => {
                    baTable.onTableHeaderAction('refresh', {})
                    baTable.table.selection = []
                })
        })
        .catch(() => {})
}

// 批量审核拒绝
const onAuditReject = () => {
    const ids = baTable.table.selection?.map((item: anyObj) => item.id) || []
    if (ids.length === 0) {
        return
    }
    ElMessageBox.prompt(t('user.profileAudit.Please enter rejection reason'), t('user.profileAudit.Batch audit reject'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        inputType: 'textarea',
        inputPlaceholder: t('user.profileAudit.Please enter rejection reason'),
    })
        .then(({ value }) => {
            baTable.api
                .postData('auditReject', { ids: ids.join(','), remark: value || '' })
                .then(() => {
                    baTable.onTableHeaderAction('refresh', {})
                    baTable.table.selection = []
                })
        })
        .catch(() => {})
}

// 单个审核通过
const onAuditPassSingle = (id: number) => {
    ElMessageBox.confirm(t('user.profileAudit.Confirm audit pass'), t('user.profileAudit.Audit pass'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        type: 'warning',
    })
        .then(() => {
            baTable.api
                .postData('auditPass', { ids: id.toString() })
                .then(() => {
                    baTable.onTableHeaderAction('refresh', {})
                })
        })
        .catch(() => {})
}

// 单个审核拒绝
const onAuditRejectSingle = (id: number) => {
    ElMessageBox.prompt(t('user.profileAudit.Please enter rejection reason'), t('user.profileAudit.Audit reject'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        inputType: 'textarea',
        inputPlaceholder: t('user.profileAudit.Please enter rejection reason'),
    })
        .then(({ value }) => {
            baTable.api
                .postData('auditReject', { ids: id.toString(), remark: value || '' })
                .then(() => {
                    baTable.onTableHeaderAction('refresh', {})
                })
        })
        .catch(() => {})
}

provide('baTable', baTable)

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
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
