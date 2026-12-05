<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('gameZone.gameZone.Quick search placeholder')"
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
                    <span class="table-header-operate-text">{{ t('gameZone.gameZone.Batch audit pass') }}</span>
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
import { url } from '/@/api/backend/gameZone/gameZone'
import { ElMessageBox } from 'element-plus'

defineOptions({
    name: 'gameZone/gameZone',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['edit', 'delete'])
optButtons.unshift(
    {
        render: 'tipButton',
        name: 'auditPass',
        title: t('gameZone.gameZone.Audit pass'),
        type: 'primary',
        icon: 'fa fa-check',
        class: 'table-row-audit-pass',
        display: (row: anyObj) => row.audit_status === 'pending',
        click: (row: anyObj) => {
            ElMessageBox.confirm(t('gameZone.gameZone.Confirm audit pass'), t('gameZone.gameZone.Audit pass'), {
                confirmButtonText: t('Confirm'),
                cancelButtonText: t('Cancel'),
                type: 'warning',
            })
                .then(() => {
                    baTable.api.postData('auditPass', { ids: String(row.id) }).then(() => {
                        baTable.onTableHeaderAction('refresh', {})
                        baTable.table.selection = []
                    })
                })
                .catch(() => {})
        },
    },
    {
        render: 'tipButton',
        name: 'auditReject',
        title: t('gameZone.gameZone.Audit reject'),
        type: 'danger',
        icon: 'fa fa-times',
        class: 'table-row-audit-reject',
        display: (row: anyObj) => row.audit_status === 'pending',
        click: (row: anyObj) => {
            baTable.toggleForm('auditReject', row)
        },
    }
)

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('gameZone.gameZone.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('gameZone.gameZone.Id'), width: 70 },
            { label: t('gameZone.gameZone.merchant_id'), prop: 'merchant.club_name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('gameZone.gameZone.Fuzzy query'), width: 140 },
            { label: t('gameZone.gameZone.category_id'), prop: 'category.name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('gameZone.gameZone.Fuzzy query'), width: 120 },
            { label: t('gameZone.gameZone.game_category_id'), prop: 'gameCategory.name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('gameZone.gameZone.Fuzzy query'), width: 120 },
            { label: t('gameZone.gameZone.game_id'), prop: 'game.name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('gameZone.gameZone.Fuzzy query'), width: 120 },
            { label: t('gameZone.gameZone.title'), prop: 'title', align: 'center', operator: 'LIKE', operatorPlaceholder: t('gameZone.gameZone.Fuzzy query') },
            { label: t('gameZone.gameZone.price'), prop: 'price', align: 'center', operator: '=', operatorPlaceholder: t('gameZone.gameZone.price'), width: 100 },
            {
                label: t('gameZone.gameZone.merchant_status'),
                prop: 'merchant_status',
                align: 'center',
                render: 'tag',
                custom: { draft: 'info', online: 'success', offline: 'warning' },
                replaceValue: {
                    draft: t('gameZone.gameZone.Draft'),
                    online: t('gameZone.gameZone.Online'),
                    offline: t('gameZone.gameZone.Offline'),
                },
                width: 100,
            },
            {
                label: t('gameZone.gameZone.audit_status'),
                prop: 'audit_status',
                align: 'center',
                render: 'tag',
                custom: { pending: 'warning', pass: 'success', reject: 'danger' },
                replaceValue: {
                    pending: t('gameZone.gameZone.Pending'),
                    pass: t('gameZone.gameZone.Pass'),
                    reject: t('gameZone.gameZone.Reject'),
                },
                width: 120,
            },
            { label: t('gameZone.gameZone.view_count'), prop: 'view_count', align: 'center', operator: '=', operatorPlaceholder: t('gameZone.gameZone.view_count'), width: 100 },
            { label: t('gameZone.gameZone.order_count'), prop: 'order_count', align: 'center', operator: '=', operatorPlaceholder: t('gameZone.gameZone.order_count'), width: 100 },
            { label: t('gameZone.gameZone.audit_time'), prop: 'audit_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('gameZone.gameZone.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('gameZone.gameZone.Operate'),
                align: 'center',
                width: '220',
                fixed: 'right',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            merchant_status: 'draft',
            audit_status: 'pending',
            status: 'enable',
            price: 0,
            view_count: 0,
            order_count: 0,
            is_admin_top: 0,
            is_merchant_top: 0,
            is_priority: 0,
            images: [],
            game_category_id: 0,
            game_id: 0,
        },
    }
)

// 批量审核通过
const onAuditPass = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    const ids = baTable.table.selection.map((item: anyObj) => item.id) || []
    if (ids.length === 0) {
        return
    }
    ElMessageBox.confirm(t('gameZone.gameZone.Confirm audit pass'), t('gameZone.gameZone.Audit pass'), {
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
}

.table-header-operate {
    margin-left: 8px;

    &:first-child {
        margin-left: 0;
    }
}
</style>
