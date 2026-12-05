<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('accompany.review.Quick search placeholder')"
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
                    <span class="table-header-operate-text">{{ t('accompany.review.Batch audit pass') }}</span>
                </el-button>
                <el-button
                    v-blur
                    @click="onAuditReject"
                    type="danger"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-CircleClose" />
                    <span class="table-header-operate-text">{{ t('accompany.review.Batch audit reject') }}</span>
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
import { defaultOptButtons } from '/@/components/table'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url, auditPassUrl, auditRejectUrl } from '/@/api/backend/accompany/review'
import { ElMessageBox } from 'element-plus'

defineOptions({
    name: 'accompany/review',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = [
    ...defaultOptButtons(['delete']),
    {
        render: 'tipButton' as const,
        name: 'auditPass',
        title: t('accompany.review.Audit pass'),
        type: 'primary' as const,
        icon: 'fa fa-check',
        class: 'table-row-audit-pass',
        display: (row: anyObj) => row.audit_status === 'pending',
        click: (row: anyObj) => {
            ElMessageBox.confirm(t('accompany.review.Confirm audit pass'), t('accompany.review.Audit pass'), {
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
        title: t('accompany.review.Audit reject'),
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
            { label: t('accompany.review.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('accompany.review.Id'), width: 70 },
            {
                label: t('accompany.review.review_type'),
                prop: 'review_type',
                align: 'center',
                render: 'tag',
                custom: { accompany: 'primary', game_zone: 'success' },
                replaceValue: {
                    accompany: t('accompany.review.Accompany Review'),
                    game_zone: t('accompany.review.Game Zone Review'),
                },
                operator: '=',
                operatorPlaceholder: t('accompany.review.review_type'),
                width: 120,
            },
            { label: t('accompany.review.Game Zone Title'), prop: 'gameZone.title', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.review.Fuzzy query'), width: 150 },
            { label: t('accompany.review.user_id'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.review.Fuzzy query') },
            { label: t('accompany.review.accompany_user_id'), prop: 'accompanyUser.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.review.Fuzzy query') },
            { label: t('accompany.review.rating'), prop: 'rating', align: 'center', operator: '=', operatorPlaceholder: t('accompany.review.rating'), width: 100 },
            { label: t('accompany.review.content'), prop: 'content', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.review.Fuzzy query'), showOverflowTooltip: true },
            {
                label: t('accompany.review.audit_status'),
                prop: 'audit_status',
                align: 'center',
                render: 'tag',
                custom: { pending: 'warning', pass: 'success', reject: 'danger' },
                replaceValue: {
                    pending: t('accompany.review.Pending'),
                    pass: t('accompany.review.Pass'),
                    reject: t('accompany.review.Reject'),
                },
                operator: '=',
                operatorPlaceholder: t('accompany.review.audit_status'),
                width: 120,
            },
            { label: t('accompany.review.audit_remark'), prop: 'audit_remark', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.review.Fuzzy query'), showOverflowTooltip: true },
            { label: t('accompany.review.audit_time'), prop: 'audit_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('accompany.review.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('accompany.review.Disable'), enable: t('accompany.review.Enable') },
                operator: '=',
                operatorPlaceholder: t('accompany.review.status'),
            },
            { label: t('accompany.review.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('accompany.review.Operate'),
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
            rating: 5.0,
            audit_status: 'pending',
            status: 'enable',
        },
    }
)

// 批量审核通过
const onAuditPass = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    const ids = baTable.table.selection.map((item: anyObj) => item.id)
    ElMessageBox.confirm(t('accompany.review.Confirm audit pass'), t('accompany.review.Audit pass'), {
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
