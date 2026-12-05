<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'edit', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('accompany.gameCard.intro') })"
        >
            <div class="table-header-buttons">
                <el-button
                    v-blur
                    @click="onPriceAuditPass"
                    type="success"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-CircleCheck" />
                    <span class="table-header-operate-text">{{ t('accompany.gameCard.Batch price audit pass') }}</span>
                </el-button>
                <el-button
                    v-blur
                    @click="onPriceAuditReject"
                    type="danger"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-CircleClose" />
                    <span class="table-header-operate-text">{{ t('accompany.gameCard.Batch price audit reject') }}</span>
                </el-button>
            </div>
        </TableHeader>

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
import Icon from '/@/components/icon/index.vue'
import { useI18n } from 'vue-i18n'
import { baTableApi } from '/@/api/common'
import { url, priceAuditPassUrl, priceAuditRejectUrl } from '/@/api/backend/accompany/gameCard'
import { ElMessageBox } from 'element-plus'

defineOptions({
    name: 'accompany/gameCard',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = [
    {
        render: 'tipButton',
        name: 'priceAuditPass',
        title: t('accompany.gameCard.Price audit pass'),
        text: t('accompany.gameCard.Price audit pass'),
        type: 'success',
        icon: 'el-icon-CircleCheck',
        class: 'ba-table-operate-price-audit-pass',
        disabledTip: false,
        display: (row: anyObj) => row.price_audit_status === 'pending',
        click: (row: anyObj) => {
            onPriceAuditPassSingle(row.id)
        },
    },
    {
        render: 'tipButton',
        name: 'priceAuditReject',
        title: t('accompany.gameCard.Price audit reject'),
        text: t('accompany.gameCard.Price audit reject'),
        type: 'danger',
        icon: 'el-icon-CircleClose',
        class: 'ba-table-operate-price-audit-reject',
        disabledTip: false,
        display: (row: anyObj) => row.price_audit_status === 'pending',
        click: (row: anyObj) => {
            onPriceAuditRejectSingle(row.id)
        },
    },
    {
        render: 'tipButton',
        name: 'edit',
        title: t('Edit'),
        text: t('Edit'),
        type: 'primary',
        icon: 'el-icon-Edit',
        class: 'ba-table-operate-edit',
    },
]

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('accompany.gameCard.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('accompany.gameCard.Id'), width: 70 },
            { label: t('accompany.gameCard.user_id'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.gameCard.Fuzzy query') },
            { label: t('accompany.gameCard.game_id'), prop: 'game.name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.gameCard.Fuzzy query') },
            { label: t('accompany.gameCard.type_id'), prop: 'type.name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.gameCard.Fuzzy query') },
            { label: t('accompany.gameCard.level_id'), prop: 'level.level_name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.gameCard.Fuzzy query') },
            { label: t('accompany.gameCard.price'), prop: 'price', align: 'center', operator: '=', operatorPlaceholder: t('accompany.gameCard.price'), width: 120 },
            { label: t('accompany.gameCard.rank_tag'), prop: 'rank_tag', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.gameCard.Fuzzy query'), width: 120 },
            { label: t('accompany.gameCard.intro'), prop: 'intro', align: 'center', operator: 'LIKE', operatorPlaceholder: t('accompany.gameCard.Fuzzy query'), showOverflowTooltip: true },
            {
                label: t('accompany.gameCard.price_audit_status'),
                prop: 'price_audit_status',
                align: 'center',
                render: 'tag',
                custom: { none: 'info', pending: 'warning', pass: 'success', reject: 'danger' },
                replaceValue: {
                    none: t('accompany.gameCard.Price Audit None'),
                    pending: t('accompany.gameCard.Price Audit Pending'),
                    pass: t('accompany.gameCard.Price Audit Pass'),
                    reject: t('accompany.gameCard.Price Audit Reject'),
                },
            },
            {
                label: t('accompany.gameCard.is_complete'),
                prop: 'is_complete',
                align: 'center',
                render: 'tag',
                custom: { 0: 'warning', 1: 'success' },
                replaceValue: { 0: t('accompany.gameCard.Not complete'), 1: t('accompany.gameCard.Complete') },
                width: 100,
            },
            {
                label: t('accompany.gameCard.is_priority'),
                prop: 'is_priority',
                align: 'center',
                render: 'tag',
                custom: { 0: 'info', 1: 'success' },
                replaceValue: { 0: t('accompany.gameCard.No'), 1: t('accompany.gameCard.Yes') },
                width: 100,
            },
            {
                label: t('accompany.gameCard.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('accompany.gameCard.Disable'), enable: t('accompany.gameCard.Enable') },
            },
            { label: t('accompany.gameCard.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('accompany.gameCard.Operate'),
                align: 'center',
                width: '280',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
                fixed: 'right',
            },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            status: 'enable',
            price_audit_status: 'none',
            is_priority: 1,
            voice_intro_duration: 0,
        },
    }
)

provide('baTable', baTable)

const onPriceAuditPass = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    const ids = baTable.table.selection.map((item: anyObj) => item.id)
    ElMessageBox.confirm(t('accompany.gameCard.Are you sure to price audit pass the selected items?'), t('accompany.gameCard.Price audit pass'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        type: 'warning',
    })
        .then(() => {
            baTable.api.postData('priceAuditPass', { ids: ids.join(',') }).then(() => {
                baTable.onTableHeaderAction('refresh', {})
                baTable.table.selection = []
            })
        })
        .catch(() => {})
}

const onPriceAuditReject = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    const ids = baTable.table.selection.map((item: anyObj) => item.id)
    ElMessageBox.prompt(t('accompany.gameCard.Please enter rejection reason'), t('accompany.gameCard.Price audit reject'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        inputType: 'textarea',
        inputPlaceholder: t('accompany.gameCard.Please enter rejection reason'),
    })
        .then(({ value }) => {
            baTable.api.postData('priceAuditReject', { ids: ids.join(','), remark: value || '' }).then(() => {
                baTable.onTableHeaderAction('refresh', {})
                baTable.table.selection = []
            })
        })
        .catch(() => {})
}

const onPriceAuditPassSingle = (id: number) => {
    ElMessageBox.confirm(t('accompany.gameCard.Are you sure to price audit pass this item?'), t('accompany.gameCard.Price audit pass'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        type: 'warning',
    })
        .then(() => {
            baTable.api.postData('priceAuditPass', { ids: id.toString() }).then(() => {
                baTable.onTableHeaderAction('refresh', {})
            })
        })
        .catch(() => {})
}

const onPriceAuditRejectSingle = (id: number) => {
    ElMessageBox.prompt(t('accompany.gameCard.Please enter rejection reason'), t('accompany.gameCard.Price audit reject'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        inputType: 'textarea',
        inputPlaceholder: t('accompany.gameCard.Please enter rejection reason'),
    })
        .then(({ value }) => {
            baTable.api.postData('priceAuditReject', { ids: id.toString(), remark: value || '' }).then(() => {
                baTable.onTableHeaderAction('refresh', {})
            })
        })
        .catch(() => {})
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
    display: inline-flex;
    gap: 10px;
}

.table-header-operate {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.ba-table-operate-button {
    margin: 3px;
    padding: 5px 10px;
    font-size: 12px;
}
</style>
