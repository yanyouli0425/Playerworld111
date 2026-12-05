<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('accompany.clubMember.Quick search placeholder')"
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
                    <span class="table-header-operate-text">{{ t('accompany.clubMember.Batch audit pass') }}</span>
                </el-button>
                <el-button
                    v-blur
                    @click="onAuditReject"
                    type="danger"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-CircleClose" />
                    <span class="table-header-operate-text">{{ t('accompany.clubMember.Batch audit reject') }}</span>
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
import { ElMessageBox } from 'element-plus'

defineOptions({
    name: 'accompany/clubMember',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = [
    {
        render: 'tipButton' as const,
        name: 'auditPass',
        title: t('accompany.clubMember.Audit pass'),
        text: t('accompany.clubMember.Audit pass'),
        type: 'success' as const,
        icon: 'fa fa-check',
        display: (row: anyObj) => row.apply_status === 'pending',
        click: (row: anyObj) => {
            ElMessageBox.confirm(t('accompany.clubMember.Confirm audit pass'), t('accompany.clubMember.Audit pass'), {
                confirmButtonText: t('Confirm'),
                cancelButtonText: t('Cancel'),
                type: 'warning',
            })
                .then(() => {
                    baTable.api.postData('auditPass', { ids: row.id.toString() }).then(() => {
                        baTable.onTableHeaderAction('refresh', {})
                    })
                })
                .catch(() => {})
        },
    },
    {
        render: 'tipButton' as const,
        name: 'auditReject',
        title: t('accompany.clubMember.Audit reject'),
        text: t('accompany.clubMember.Audit reject'),
        type: 'danger' as const,
        icon: 'fa fa-times',
        display: (row: anyObj) => row.apply_status === 'pending',
        click: (row: anyObj) => {
            baTable.form.items = { id: row.id, audit_remark: '' }
            baTable.toggleForm('auditReject')
        },
    },
    {
        render: 'tipButton' as const,
        name: 'kick',
        title: t('accompany.clubMember.Kick'),
        text: t('accompany.clubMember.Kick'),
        type: 'warning' as const,
        icon: 'fa fa-user-times',
        display: (row: anyObj) => row.member_status === 'active',
        click: (row: anyObj) => {
            ElMessageBox.confirm(t('accompany.clubMember.Confirm kick'), t('accompany.clubMember.Kick'), {
                confirmButtonText: t('Confirm'),
                cancelButtonText: t('Cancel'),
                type: 'warning',
            })
                .then(() => {
                    baTable.api.postData('kick', { ids: row.id.toString() }).then(() => {
                        baTable.onTableHeaderAction('refresh', {})
                    })
                })
                .catch(() => {})
        },
    },
]

const baTable = new baTableClass(
    new baTableApi('/admin/accompany.ClubMember/'),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('accompany.clubMember.Id'), prop: 'id', align: 'center', width: 70 },
            { label: t('accompany.clubMember.user_id'), prop: 'user.nickname', align: 'center', operator: 'LIKE' },
            { label: t('accompany.clubMember.mobile'), prop: 'user.mobile', align: 'center', operator: 'LIKE' },
            { label: t('accompany.clubMember.merchant_id'), prop: 'merchant.club_name', align: 'center', operator: 'LIKE' },
            {
                label: t('accompany.clubMember.apply_status'),
                prop: 'apply_status',
                align: 'center',
                render: 'tag',
                custom: { pending: 'warning', pass: 'success', reject: 'danger' },
                replaceValue: {
                    pending: t('accompany.clubMember.Pending'),
                    pass: t('accompany.clubMember.Pass'),
                    reject: t('accompany.clubMember.Reject'),
                },
                operator: '=',
            },
            {
                label: t('accompany.clubMember.member_status'),
                prop: 'member_status',
                align: 'center',
                render: 'tag',
                custom: { none: 'info', active: 'success', left: 'warning', kicked: 'danger' },
                replaceValue: {
                    none: t('accompany.clubMember.None'),
                    active: t('accompany.clubMember.Active'),
                    left: t('accompany.clubMember.Left'),
                    kicked: t('accompany.clubMember.Kicked'),
                },
                operator: '=',
            },
            { label: t('accompany.clubMember.apply_remark'), prop: 'apply_remark', align: 'center', showOverflowTooltip: true },
            { label: t('accompany.clubMember.apply_time'), prop: 'apply_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('accompany.clubMember.join_time'), prop: 'join_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('accompany.clubMember.Operate'),
                align: 'center',
                width: 280,
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    }
)

// 批量审核通过
const onAuditPass = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    const ids = baTable.table.selection.map((item: anyObj) => item.id)
    ElMessageBox.confirm(t('accompany.clubMember.Confirm audit pass'), t('accompany.clubMember.Audit pass'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        type: 'warning',
    })
        .then(() => {
            baTable.api.postData('auditPass', { ids: ids.join(',') }).then(() => {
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
