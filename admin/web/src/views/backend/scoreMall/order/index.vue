<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('scoreMall.order.order_no') + ',' + t('scoreMall.order.goods_name') })"
        >
            <div class="table-header-buttons">
                <el-button
                    v-blur
                    @click="onCancel"
                    type="warning"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-Close" />
                    <span class="table-header-operate-text">{{ t('scoreMall.order.Batch cancel') }}</span>
                </el-button>
                <el-button
                    v-blur
                    @click="onComplete"
                    type="success"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-Check" />
                    <span class="table-header-operate-text">{{ t('scoreMall.order.Batch complete') }}</span>
                </el-button>
                <el-button
                    v-blur
                    @click="onApproveRefund"
                    type="success"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-CircleCheck" />
                    <span class="table-header-operate-text">{{ t('scoreMall.order.Batch approve refund') }}</span>
                </el-button>
                <el-button
                    v-blur
                    @click="onRejectRefund"
                    type="danger"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-CircleClose" />
                    <span class="table-header-operate-text">{{ t('scoreMall.order.Batch reject refund') }}</span>
                </el-button>
            </div>
        </TableHeader>

        <!-- 表格 -->
        <Table ref="tableRef" />

        <!-- 发货对话框 -->
        <ShipDialog />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, useTemplateRef, ref } from 'vue'
import baTableClass from '/@/utils/baTable'
import ShipDialog from './shipDialog.vue'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import Icon from '/@/components/icon/index.vue'
import { useI18n } from 'vue-i18n'
import { baTableApi } from '/@/api/common'
import { url } from '/@/api/backend/scoreMall/order'
import { ElMessageBox, ElInput } from 'element-plus'

defineOptions({
    name: 'scoreMall/order',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = [
    {
        render: 'tipButton',
        name: 'ship',
        title: t('scoreMall.order.Ship'),
        text: t('scoreMall.order.Ship'),
        type: 'primary',
        icon: 'el-icon-Truck',
        class: 'ba-table-operate-ship',
        disabledTip: false,
        display: (row: anyObj) => row.order_status === 'pending',
        click: (row: anyObj) => {
            baTable.form.items = row
            baTable.toggleForm('ship')
        },
    },
    {
        render: 'tipButton',
        name: 'cancel',
        title: t('scoreMall.order.Cancel'),
        text: t('scoreMall.order.Cancel'),
        type: 'warning',
        icon: 'el-icon-Close',
        class: 'ba-table-operate-cancel',
        disabledTip: false,
        display: (row: anyObj) => row.order_status === 'unpaid' || row.order_status === 'pending',
        click: (row: anyObj) => {
            onCancelSingle(row.id)
        },
    },
    {
        render: 'tipButton',
        name: 'complete',
        title: t('scoreMall.order.Complete'),
        text: t('scoreMall.order.Complete'),
        type: 'success',
        icon: 'el-icon-Check',
        class: 'ba-table-operate-complete',
        disabledTip: false,
        display: (row: anyObj) => row.order_status === 'shipped',
        click: (row: anyObj) => {
            onCompleteSingle(row.id)
        },
    },
    {
        render: 'tipButton',
        name: 'approveRefund',
        title: t('scoreMall.order.Approve refund'),
        text: t('scoreMall.order.Approve refund'),
        type: 'success',
        icon: 'el-icon-CircleCheck',
        class: 'ba-table-operate-approve-refund',
        disabledTip: false,
        display: (row: anyObj) => row.refund_status === 'applying',
        click: (row: anyObj) => {
            onApproveRefundSingle(row.id)
        },
    },
    {
        render: 'tipButton',
        name: 'rejectRefund',
        title: t('scoreMall.order.Reject refund'),
        text: t('scoreMall.order.Reject refund'),
        type: 'danger',
        icon: 'el-icon-CircleClose',
        class: 'ba-table-operate-reject-refund',
        disabledTip: false,
        display: (row: anyObj) => row.refund_status === 'applying',
        click: (row: anyObj) => {
            onRejectRefundSingle(row.id)
        },
    },
]

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('scoreMall.order.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('scoreMall.order.Id'), width: 70 },
            { label: t('scoreMall.order.order_no'), prop: 'order_no', align: 'center', operator: 'LIKE', operatorPlaceholder: t('scoreMall.order.Fuzzy query'), width: 180 },
            {
                label: t('scoreMall.order.order_status'),
                prop: 'order_status',
                align: 'center',
                render: 'tag',
                custom: { unpaid: 'warning', pending: 'info', shipped: 'warning', completed: 'success', cancelled: 'danger' },
                replaceValue: {
                    unpaid: t('scoreMall.order.Unpaid'),
                    pending: t('scoreMall.order.Pending'),
                    shipped: t('scoreMall.order.Shipped'),
                    completed: t('scoreMall.order.Completed'),
                    cancelled: t('scoreMall.order.Cancelled'),
                },
                operator: '=',
                operatorPlaceholder: t('scoreMall.order.order_status'),
                width: 120,
            },
            {
                label: t('scoreMall.order.refund_status'),
                prop: 'refund_status',
                align: 'center',
                render: 'tag',
                custom: { none: 'info', applying: 'warning', approved: 'success', rejected: 'danger', refunded: 'success' },
                replaceValue: {
                    none: t('scoreMall.order.Refund None'),
                    applying: t('scoreMall.order.Refund Applying'),
                    approved: t('scoreMall.order.Refund Approved'),
                    rejected: t('scoreMall.order.Refund Rejected'),
                    refunded: t('scoreMall.order.Refund Refunded'),
                },
                operator: '=',
                operatorPlaceholder: t('scoreMall.order.refund_status'),
                width: 120,
            },
            { label: t('scoreMall.order.refund_reason'), prop: 'refund_reason', align: 'center', operator: 'LIKE', operatorPlaceholder: t('scoreMall.order.Fuzzy query'), width: 200, showOverflowTooltip: true },
            { label: t('scoreMall.order.user_id'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('scoreMall.order.Fuzzy query'), width: 120 },
            { label: t('scoreMall.order.goods_image'), prop: 'goods.image', align: 'center', render: 'image', operator: false, width: 80 },
            { label: t('scoreMall.order.goods_name'), prop: 'goods_name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('scoreMall.order.Fuzzy query'), width: 200, showOverflowTooltip: true },
            { label: t('scoreMall.order.spec_info'), prop: 'spec_info', align: 'center', operator: false, width: 150, showOverflowTooltip: true },
            { label: t('scoreMall.order.price'), prop: 'price', align: 'center', operator: '=', operatorPlaceholder: t('scoreMall.order.price'), width: 100 },
            { label: t('scoreMall.order.quantity'), prop: 'quantity', align: 'center', operator: '=', operatorPlaceholder: t('scoreMall.order.quantity'), width: 80 },
            { label: t('scoreMall.order.total_score'), prop: 'total_score', align: 'center', operator: '=', operatorPlaceholder: t('scoreMall.order.total_score'), width: 100 },
            { label: t('scoreMall.order.freight'), prop: 'freight', align: 'center', operator: '=', operatorPlaceholder: t('scoreMall.order.freight'), width: 100 },
            { label: t('scoreMall.order.receiver_name'), prop: 'receiver_name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('scoreMall.order.Fuzzy query'), width: 120 },
            { label: t('scoreMall.order.receiver_mobile'), prop: 'receiver_mobile', align: 'center', operator: 'LIKE', operatorPlaceholder: t('scoreMall.order.Fuzzy query'), width: 130 },
            { label: t('scoreMall.order.receiver_address'), prop: 'receiver_address', align: 'center', operator: 'LIKE', operatorPlaceholder: t('scoreMall.order.Fuzzy query'), width: 200, showOverflowTooltip: true },
            { label: t('scoreMall.order.express_company_id'), prop: 'expressCompany.name', align: 'center', operator: false, width: 120 },
            { label: t('scoreMall.order.express_no'), prop: 'express_no', align: 'center', operator: 'LIKE', operatorPlaceholder: t('scoreMall.order.Fuzzy query'), width: 150 },
            { label: t('scoreMall.order.ship_time'), prop: 'ship_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('scoreMall.order.complete_time'), prop: 'complete_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('scoreMall.order.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('scoreMall.order.Operate'),
                align: 'center',
                width: '280',
                fixed: 'right',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    }
)

provide('baTable', baTable)

const onCancel = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    ElMessageBox.confirm(t('scoreMall.order.Are you sure you want to cancel the selected orders?'), t('scoreMall.order.Cancel'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        type: 'warning',
    })
        .then(() => {
            const ids = baTable.table.selection.map((item: any) => item.id)
            return baTable.api.postData('cancel', { ids })
        })
        .then(() => {
            baTable.onTableHeaderAction('refresh', {})
            baTable.table.selection = []
        })
        .catch(() => {
            // 用户取消操作
        })
}

const onComplete = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    ElMessageBox.confirm(t('scoreMall.order.Are you sure you want to complete the selected orders?'), t('scoreMall.order.Complete'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        type: 'success',
    })
        .then(() => {
            const ids = baTable.table.selection.map((item: any) => item.id)
            return baTable.api.postData('complete', { ids })
        })
        .then(() => {
            baTable.onTableHeaderAction('refresh', {})
            baTable.table.selection = []
        })
        .catch(() => {
            // 用户取消操作
        })
}

const onCancelSingle = (id: number) => {
    ElMessageBox.confirm(t('scoreMall.order.Are you sure you want to cancel this order?'), t('scoreMall.order.Cancel'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        type: 'warning',
    })
        .then(() => {
            return baTable.api.postData('cancel', { ids: [id] })
        })
        .then(() => {
            baTable.onTableHeaderAction('refresh', {})
        })
        .catch(() => {
            // 用户取消操作
        })
}

const onCompleteSingle = (id: number) => {
    ElMessageBox.confirm(t('scoreMall.order.Are you sure you want to complete this order?'), t('scoreMall.order.Complete'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        type: 'success',
    })
        .then(() => {
            return baTable.api.postData('complete', { ids: [id] })
        })
        .then(() => {
            baTable.onTableHeaderAction('refresh', {})
        })
        .catch(() => {
            // 用户取消操作
        })
}

const onApproveRefund = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    ElMessageBox.confirm(t('scoreMall.order.Are you sure you want to approve the refund for the selected orders?'), t('scoreMall.order.Approve refund'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        type: 'success',
    })
        .then(() => {
            const ids = baTable.table.selection.map((item: any) => item.id)
            return baTable.api.postData('approveRefund', { ids })
        })
        .then(() => {
            baTable.onTableHeaderAction('refresh', {})
            baTable.table.selection = []
        })
        .catch(() => {
            // 用户取消操作
        })
}

const onRejectRefund = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    ElMessageBox.prompt(t('scoreMall.order.Please input reject reason'), t('scoreMall.order.Reject refund'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        inputType: 'textarea',
        inputPlaceholder: t('scoreMall.order.Please input reject reason'),
        inputValidator: (value: string) => {
            if (!value || value.trim() === '') {
                return t('scoreMall.order.Reject reason cannot be empty')
            }
            return true
        },
    })
        .then(({ value }) => {
            const ids = baTable.table.selection.map((item: any) => item.id)
            return baTable.api.postData('rejectRefund', { ids, remark: value })
        })
        .then(() => {
            baTable.onTableHeaderAction('refresh', {})
            baTable.table.selection = []
        })
        .catch(() => {
            // 用户取消操作
        })
}

const onApproveRefundSingle = (id: number) => {
    ElMessageBox.confirm(t('scoreMall.order.Are you sure you want to approve the refund for this order?'), t('scoreMall.order.Approve refund'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        type: 'success',
    })
        .then(() => {
            return baTable.api.postData('approveRefund', { ids: [id] })
        })
        .then(() => {
            baTable.onTableHeaderAction('refresh', {})
        })
        .catch(() => {
            // 用户取消操作
        })
}

const onRejectRefundSingle = (id: number) => {
    ElMessageBox.prompt(t('scoreMall.order.Please input reject reason'), t('scoreMall.order.Reject refund'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        inputType: 'textarea',
        inputPlaceholder: t('scoreMall.order.Please input reject reason'),
        inputValidator: (value: string) => {
            if (!value || value.trim() === '') {
                return t('scoreMall.order.Reject reason cannot be empty')
            }
            return true
        },
    })
        .then(({ value }) => {
            return baTable.api.postData('rejectRefund', { ids: [id], remark: value })
        })
        .then(() => {
            baTable.onTableHeaderAction('refresh', {})
        })
        .catch(() => {
            // 用户取消操作
        })
}

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
})
</script>

<style scoped lang="scss">
.table-header-buttons {
    margin-left: 10px;
}

// 优化操作按钮间距
:deep(.ba-table-operate-ship),
:deep(.ba-table-operate-cancel),
:deep(.ba-table-operate-complete),
:deep(.ba-table-operate-approve-refund),
:deep(.ba-table-operate-reject-refund) {
    margin: 3px !important;
    padding: 5px 10px !important;
    font-size: 12px;
}
</style>
