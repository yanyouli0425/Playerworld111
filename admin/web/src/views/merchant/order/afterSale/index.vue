<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('order.afterSale.Quick search placeholder')"
        >

            <el-button
                v-blur
                @click="onProcess"
                type="primary"
                class="table-header-operate"
                style="margin-left: 12px;"
                :disabled="baTable.table.loading || !canBatchProcess"
            >
                <Icon color="#ffffff" size="14" name="el-icon-CircleCheck" />
                <span class="table-header-operate-text">{{ t('order.afterSale.Batch process') }}</span>
            </el-button>
            <el-button
                v-blur
                @click="onAppealToPlatform"
                type="warning"
                class="table-header-operate"
                :disabled="baTable.table.loading || !canBatchAppeal"
            >
                <Icon color="#ffffff" size="14" name="el-icon-Service" />
                <span class="table-header-operate-text">{{ t('order.afterSale.Batch appeal to platform') }}</span>
            </el-button>

        </TableHeader>

        <!-- 表格 -->
        <Table ref="tableRef" />

        <!-- 详情对话框 -->
        <DetailDialog />
        <!-- 处理对话框 -->
        <ProcessDialog />
        <!-- 上诉平台客服对话框 -->
        <AppealDialog />
    </div>
</template>

<script setup lang="ts">
import { computed, onMounted, provide, useTemplateRef } from 'vue'
import { ElMessage } from 'element-plus'
import baTableClass from '/@/utils/baTable'
import DetailDialog from './detailDialog.vue'
import ProcessDialog from './processDialog.vue'
import AppealDialog from './appealDialog.vue'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import Icon from '/@/components/icon/index.vue'
import { defaultOptButtons } from '/@/components/table'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url } from '/@/api/merchant/order/afterSale'
import { getDetail } from '/@/api/merchant/order/afterSale'

defineOptions({
    name: 'merchant/order/afterSale',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = [
    ...defaultOptButtons([]),
    {
        render: 'tipButton' as const,
        name: 'detail',
        title: t('order.afterSale.Detail'),
        text: t('order.afterSale.Detail'),
        type: 'info' as const,
        icon: 'fa fa-search-plus',
        class: 'table-row-detail',
        click: (row: anyObj) => onDetail(row),
    },
    {
        render: 'tipButton' as const,
        name: 'process',
        title: t('order.afterSale.Process'),
        text: t('order.afterSale.Process'),
        type: 'primary' as const,
        icon: 'fa fa-check',
        class: 'table-row-process',
        display: (row: anyObj) => row.status === 'processing' && (row.handler_type || 'platform') === 'club',
        click: (row: anyObj) => {
            const payAmount = row.pay_amount ?? row.order?.pay_amount
            baTable.form.items = {
                id: row.id,
                ids: [row.id],
                order_id: row.order_id ?? row.order?.id ?? 0,
                process_remark: '',
                pay_amount: payAmount,
                refund_amount: row.refund_amount,
                service_deduct_amount: row.service_deduct_amount,
                order_type: row.order_type ?? row.order?.order_type ?? '',
                merchant_id: row.merchant_id ?? row.order?.merchant_id ?? 0,
                participants: [] as any[],
            }
            baTable.toggleForm('process')
        },
    },
    {
        render: 'tipButton' as const,
        name: 'appealToPlatform',
        title: t('order.afterSale.Appeal to platform'),
        text: t('order.afterSale.Appeal to platform'),
        type: 'warning' as const,
        icon: 'el-icon-Service',
        class: 'table-row-appeal',
        display: (row: anyObj) => row.status === 'processing' && (row.handler_type || 'platform') === 'club',
        click: (row: anyObj) => {
            baTable.form.items = { id: row.id, ids: [row.id], process_remark: '' }
            baTable.toggleForm('appealToPlatform')
        },
    },
]

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('order.afterSale.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('order.afterSale.Id'), width: 70 },
            { label: t('order.afterSale.order_no'), prop: 'order_no', align: 'center', operator: 'LIKE', operatorPlaceholder: t('order.afterSale.Fuzzy query'), width: 150 },
            {
                label: t('order.afterSale.order_type'),
                prop: 'order_type',
                align: 'center',
                render: 'tag',
                custom: { accompany: 'primary', game_zone: 'success' },
                replaceValue: {
                    accompany: t('order.afterSale.Accompany order'),
                    game_zone: t('order.afterSale.Game zone order'),
                },
                operator: false,
                width: 120,
            },
            { label: t('order.afterSale.User nickname'), prop: 'user_nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('order.afterSale.Fuzzy query'), width: 120 },
            { label: t('order.afterSale.Accompany nickname'), prop: 'accompany_nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('order.afterSale.Fuzzy query'), width: 120 },
            {
                label: t('order.afterSale.applicant_type'),
                prop: 'applicant_type',
                align: 'center',
                render: 'tag',
                custom: { user: 'primary', accompany: 'success' },
                replaceValue: {
                    user: t('order.afterSale.User'),
                    accompany: t('order.afterSale.Accompany'),
                },
                width: 100,
            },
            { label: t('order.afterSale.reason'), prop: 'reason', align: 'center', operator: 'LIKE', operatorPlaceholder: t('order.afterSale.Fuzzy query'), width: 200 },
            { label: t('order.afterSale.pay_amount'), prop: 'pay_amount', align: 'center', operator: '=', operatorPlaceholder: t('order.afterSale.pay_amount'), width: 120 },
            { label: t('order.afterSale.service_deduct_amount'), prop: 'service_deduct_amount', align: 'center', operator: '=', operatorPlaceholder: t('order.afterSale.service_deduct_amount'), width: 150 },
            { label: t('order.afterSale.refund_amount'), prop: 'refund_amount', align: 'center', operator: '=', operatorPlaceholder: t('order.afterSale.refund_amount'), width: 120 },
            {
                label: t('order.afterSale.handler_type'),
                prop: 'handler_type',
                align: 'center',
                render: 'tag',
                custom: { club: 'primary', platform: 'warning' },
                replaceValue: {
                    club: t('order.afterSale.club'),
                    platform: t('order.afterSale.platform'),
                },
                width: 100,
            },
            {
                label: t('order.afterSale.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { processing: 'warning', processed: 'success', cancelled: 'info' },
                replaceValue: {
                    processing: t('order.afterSale.Processing'),
                    processed: t('order.afterSale.Processed'),
                    cancelled: t('order.afterSale.Cancelled'),
                },
                operator: '=',
                operatorPlaceholder: t('order.afterSale.status'),
                width: 120,
            },
            { label: t('order.afterSale.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('order.afterSale.Operate'),
                align: 'center',
                width: '150',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    }
)

provide('baTable', baTable)

const canBatchProcess = computed(() => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) return false
    return baTable.table.selection.some((r: anyObj) => r.status === 'processing' && (r.handler_type || 'platform') === 'club')
})
const canBatchAppeal = computed(() => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) return false
    return baTable.table.selection.some((r: anyObj) => r.status === 'processing' && (r.handler_type || 'platform') === 'club')
})

const needsGameZoneParticipantsRow = (r: anyObj) =>
    (r.order_type ?? r.order?.order_type ?? '') === 'game_zone' && Number(r.service_deduct_amount ?? 0) > 0

const onProcess = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) return
    const rows = baTable.table.selection.filter((r: anyObj) => r.status === 'processing' && (r.handler_type || 'platform') === 'club')
    if (rows.length === 0) return
    if (rows.some((r: anyObj) => needsGameZoneParticipantsRow(r))) {
        const mids = new Set(rows.map((r: anyObj) => Number(r.merchant_id ?? r.order?.merchant_id ?? 0)))
        const types = new Set(rows.map((r: anyObj) => String(r.order_type ?? r.order?.order_type ?? '')))
        if (types.size > 1 || mids.size > 1) {
            ElMessage.error(t('order.afterSale.Batch process game zone same club'))
            return
        }
        // 分账参与陪玩与订单一对一：跨订单批量分账无法用同一份 participants
        const oids = new Set(rows.map((r: anyObj) => Number(r.order_id ?? r.order?.id ?? 0)))
        if (oids.size > 1) {
            ElMessage.error(t('order.afterSale.Batch process game zone same order'))
            return
        }
    }
    const ids = rows.map((item: anyObj) => item.id)
    const first = rows[0]
    const payAmount = first.pay_amount ?? first.order?.pay_amount
    baTable.form.items = {
        ids,
        order_id: first.order_id ?? first.order?.id ?? 0,
        process_remark: '',
        pay_amount: payAmount,
        refund_amount: first.refund_amount,
        service_deduct_amount: first.service_deduct_amount,
        order_type: first.order_type ?? first.order?.order_type ?? '',
        merchant_id: first.merchant_id ?? first.order?.merchant_id ?? 0,
        participants: [] as any[],
    }
    baTable.toggleForm('process')
}

const onAppealToPlatform = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) return
    const rows = baTable.table.selection.filter((r: anyObj) => r.status === 'processing' && (r.handler_type || 'platform') === 'club')
    if (rows.length === 0) return
    const ids = rows.map((item: anyObj) => item.id)
    baTable.form.items = { ids, process_remark: '' }
    baTable.toggleForm('appealToPlatform')
}

function onDetail(row: anyObj) {
    if (!row?.id) return
    baTable.form.extend!['detailLoading'] = true
    baTable.form.extend!['detail'] = null
    baTable.toggleForm('detail')
    getDetail(Number(row.id))
        .then((res) => {
            baTable.form.extend!['detail'] = res.data
        })
        .catch(() => {
            baTable.toggleForm('')
        })
        .finally(() => {
            baTable.form.extend!['detailLoading'] = false
        })
}

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
})
</script>

<style scoped lang="scss"></style>
