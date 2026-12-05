<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('user.withdraw.Quick search placeholder')"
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
                    <span class="table-header-operate-text">{{ t('user.withdraw.Batch audit pass') }}</span>
                </el-button>
                <el-button
                    v-blur
                    @click="onAuditReject"
                    type="danger"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-CircleClose" />
                    <span class="table-header-operate-text">{{ t('user.withdraw.Batch audit reject') }}</span>
                </el-button>
                <el-button
                    v-blur
                    @click="onMarkPaid"
                    type="primary"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-CircleCheck" />
                    <span class="table-header-operate-text">{{ t('user.withdraw.Batch mark paid') }}</span>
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
import { url } from '/@/api/backend/user/withdraw'
import { ElMessageBox } from 'element-plus'

defineOptions({
    name: 'user/withdraw',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = [
    ...defaultOptButtons(['delete']),
    {
        render: 'tipButton' as const,
        name: 'auditPass',
        title: t('user.withdraw.Audit pass'),
        text: t('user.withdraw.Audit pass'),
        type: 'primary' as const,
        icon: 'fa fa-check',
        class: 'table-row-audit-pass',
        display: (row: anyObj) => row.status === 'pending',
        click: (row: anyObj) => {
            ElMessageBox.confirm(t('user.withdraw.Confirm audit pass'), t('user.withdraw.Audit pass'), {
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
        title: t('user.withdraw.Audit reject'),
        text: t('user.withdraw.Audit reject'),
        type: 'danger' as const,
        icon: 'fa fa-times',
        class: 'table-row-audit-reject',
        display: (row: anyObj) => row.status === 'pending',
        click: (row: anyObj) => {
            baTable.form.items = { id: row.id, audit_remark: '' }
            baTable.toggleForm('auditReject')
        },
    },
    {
        render: 'tipButton' as const,
        name: 'markPaid',
        title: t('user.withdraw.Mark paid'),
        text: t('user.withdraw.Mark paid'),
        type: 'success' as const,
        icon: 'fa fa-check-circle',
        class: 'table-row-mark-paid',
        display: (row: anyObj) => row.status === 'pass',
        click: (row: anyObj) => {
            ElMessageBox.confirm(t('user.withdraw.Confirm mark paid'), t('user.withdraw.Mark paid'), {
                confirmButtonText: t('Confirm'),
                cancelButtonText: t('Cancel'),
                type: 'warning',
            })
                .then(() => {
                    baTable.api.postData('markPaid', { ids: row.id.toString() }).then(() => {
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
            { label: t('user.withdraw.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('user.withdraw.Id'), width: 70 },
            { label: t('user.withdraw.user_id'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.withdraw.Fuzzy query') },
            { label: t('user.withdraw.payment_account_id'), prop: 'paymentAccount.account', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.withdraw.Fuzzy query') },
            { label: t('user.withdraw.amount'), prop: 'amount', align: 'center', operator: '=', operatorPlaceholder: t('user.withdraw.amount')},
            { label: t('user.withdraw.fee'), prop: 'fee', align: 'center', operator: '=', operatorPlaceholder: t('user.withdraw.fee')},
            { label: t('user.withdraw.actual_amount'), prop: 'actual_amount', align: 'center', operator: '=', operatorPlaceholder: t('user.withdraw.actual_amount')},
            {
                label: t('user.withdraw.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { pending: 'warning', pass: 'success', reject: 'danger', paid: 'info' },
                replaceValue: {
                    pending: t('user.withdraw.Pending'),
                    pass: t('user.withdraw.Pass'),
                    reject: t('user.withdraw.Reject'),
                    paid: t('user.withdraw.Paid'),
                },
                operator: '=',
                operatorPlaceholder: t('user.withdraw.status'),
                
            },
            { label: t('user.withdraw.audit_remark'), prop: 'audit_remark', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.withdraw.Fuzzy query'), showOverflowTooltip: true },
            { label: t('user.withdraw.audit_time'), prop: 'audit_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('user.withdraw.pay_time'), prop: 'pay_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('user.withdraw.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('user.withdraw.Operate'),
                align: 'center',
                width: '250',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            status: 'pending',
        },
    }
)

// 批量审核通过
const onAuditPass = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    const ids = baTable.table.selection.map((item: anyObj) => item.id)
    ElMessageBox.confirm(t('user.withdraw.Confirm audit pass'), t('user.withdraw.Audit pass'), {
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

// 批量标记已打款
const onMarkPaid = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    const ids = baTable.table.selection.map((item: anyObj) => item.id)
    ElMessageBox.confirm(t('user.withdraw.Confirm mark paid'), t('user.withdraw.Mark paid'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        type: 'warning',
    })
        .then(() => {
            baTable.api.postData('markPaid', { ids: ids.join(',') }).then(() => {
                baTable.onTableHeaderAction('refresh', {})
                baTable.table.selection = []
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
