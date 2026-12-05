<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('gameZone.gameZone.Quick search placeholder')"
        />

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
import { defaultOptButtons } from '/@/components/table'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url } from '/@/api/merchant/gameZone/gameZone'
import createAxios from '/@/utils/axios'

defineOptions({
    name: 'merchant/gameZone/gameZone',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['edit', 'delete'])
optButtons.unshift(
    {
        render: 'tipButton',
        name: 'online',
        title: t('gameZone.gameZone.Online'),
        type: 'success',
        icon: 'fa fa-arrow-up',
        class: 'table-row-online',
        display: (row: anyObj) => row.audit_status === 'pass' && row.merchant_status === 'offline',
        click: (row: anyObj) => {
            toggleStatus(row.id, 'online')
        },
    },
    {
        render: 'tipButton',
        name: 'offline',
        title: t('gameZone.gameZone.Offline'),
        type: 'warning',
        icon: 'fa fa-arrow-down',
        class: 'table-row-offline',
        display: (row: anyObj) => row.audit_status === 'pass' && row.merchant_status === 'online',
        click: (row: anyObj) => {
            toggleStatus(row.id, 'offline')
        },
    }
)

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('gameZone.gameZone.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('gameZone.gameZone.Id'), width: 70 },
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
            { label: t('gameZone.gameZone.audit_remark'), prop: 'audit_remark', align: 'center', operator: false, showOverflowTooltip: true, width: 200 },
            { label: t('gameZone.gameZone.view_count'), prop: 'view_count', align: 'center', operator: '=', operatorPlaceholder: t('gameZone.gameZone.view_count'), width: 100 },
            { label: t('gameZone.gameZone.order_count'), prop: 'order_count', align: 'center', operator: '=', operatorPlaceholder: t('gameZone.gameZone.order_count'), width: 100 },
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
            is_merchant_top: 0,
            is_priority: 0,
            images: [],
            game_category_id: 0,
            game_id: 0,
        },
    }
)

// 上下架操作
const toggleStatus = async (id: number, status: string) => {
    try {
        await createAxios({
            url: url('toggleStatus'),
            method: 'post',
            data: { id, status },
        })
        baTable.onTableHeaderAction('refresh', {})
    } catch (e) {
        console.error(e)
    }
}

provide('baTable', baTable)

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
})
</script>

<style scoped lang="scss"></style>
