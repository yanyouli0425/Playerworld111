<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('user.paymentAccount.Quick search placeholder')"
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
import { url } from '/@/api/backend/user/paymentAccount'

defineOptions({
    name: 'user/paymentAccount',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('user.paymentAccount.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('user.paymentAccount.Id'), width: 70 },
            { label: t('user.paymentAccount.user_id'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.paymentAccount.Fuzzy query') },
            {
                label: t('user.paymentAccount.type'),
                prop: 'type',
                align: 'center',
                render: 'tag',
                custom: { wechat: 'success', alipay: 'primary', bank: 'info' },
                replaceValue: {
                    wechat: t('user.paymentAccount.Wechat'),
                    alipay: t('user.paymentAccount.Alipay'),
                    bank: t('user.paymentAccount.BankCard'),
                },
                operator: '=',
                operatorPlaceholder: t('user.paymentAccount.type'),
                width: 100,
            },
            { label: t('user.paymentAccount.account'), prop: 'account', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.paymentAccount.Fuzzy query') },
            { label: t('user.paymentAccount.real_name'), prop: 'real_name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.paymentAccount.Fuzzy query') },
            { label: t('user.paymentAccount.mobile'), prop: 'mobile', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.paymentAccount.Fuzzy query'), width: 120 },
            { label: t('user.paymentAccount.bank_name'), prop: 'bank_name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.paymentAccount.Fuzzy query'), width: 120 },
            { label: t('user.paymentAccount.bank_account'), prop: 'bank_account', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.paymentAccount.Fuzzy query'), width: 150 },
            { label: t('user.paymentAccount.qr_code'), prop: 'qr_code', align: 'center', render: 'image', operator: false, width: 100 },
            {
                label: t('user.paymentAccount.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('user.paymentAccount.Disable'), enable: t('user.paymentAccount.Enable') },
                operator: '=',
                operatorPlaceholder: t('user.paymentAccount.status'),
                width: 100,
            },
            {
                label: t('user.paymentAccount.is_default'),
                prop: 'is_default',
                align: 'center',
                render: 'tag',
                custom: { 0: 'info', 1: 'success' },
                replaceValue: { 0: t('user.paymentAccount.No'), 1: t('user.paymentAccount.Yes') },
                operator: '=',
                operatorPlaceholder: t('user.paymentAccount.is_default'),
                width: 100,
            },
            { label: t('user.paymentAccount.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('user.paymentAccount.Operate'),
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
            type: 'wechat',
            status: 'enable',
            is_default: 0,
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
