<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('user.address.receiver_name') + ',' + t('user.address.receiver_mobile') })"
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
import { url } from '/@/api/backend/user/address'

defineOptions({
    name: 'user/address',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('user.address.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('user.address.Id'), width: 70 },
            { label: t('user.address.user_id'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.address.Fuzzy query') },
            { label: t('user.address.receiver_name'), prop: 'receiver_name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.address.Fuzzy query') },
            { label: t('user.address.receiver_mobile'), prop: 'receiver_mobile', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.address.Fuzzy query') },
            { label: t('user.address.city'), prop: 'city_text', align: 'center', operator: false },
            { label: t('user.address.address'), prop: 'address', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.address.Fuzzy query') },
            { label: t('user.address.postal_code'), prop: 'postal_code', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.address.Fuzzy query'), width: 120 },
            {
                label: t('user.address.is_default'),
                prop: 'is_default',
                align: 'center',
                render: 'tag',
                custom: { 0: 'info', 1: 'success' },
                replaceValue: { 0: t('user.address.No'), 1: t('user.address.Yes') },
            },
            {
                label: t('user.address.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('user.address.Disable'), enable: t('user.address.Enable') },
            },
            { label: t('user.address.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('user.address.Operate'),
                align: 'center',
                width: '150',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            is_default: 0,
            status: 'enable',
        },
    }
)

provide('baTable', baTable)

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
})
</script>

<style scoped lang="scss"></style>
