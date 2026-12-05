<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('paymentAccount.index.Quick search placeholder')"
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
import { url } from '/@/api/merchant/paymentAccount/index'

defineOptions({
    name: 'merchant/paymentAccount',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('paymentAccount.index.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('paymentAccount.index.Id'), width: 70 },
            {
                label: t('paymentAccount.index.type'),
                prop: 'type',
                align: 'center',
                render: 'tag',
                custom: { wechat: 'success', alipay: 'primary', bank: 'info' },
                replaceValue: {
                    wechat: t('paymentAccount.index.WeChat'),
                    alipay: t('paymentAccount.index.Alipay'),
                    bank: t('paymentAccount.index.BankCard'),
                },
                operator: '=',
                operatorPlaceholder: t('paymentAccount.index.type'),
            },
            { label: t('paymentAccount.index.account'), prop: 'account', align: 'center', operator: 'LIKE', operatorPlaceholder: t('paymentAccount.index.Fuzzy query') },
            { label: t('paymentAccount.index.real_name'), prop: 'real_name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('paymentAccount.index.Fuzzy query') },
            { label: t('paymentAccount.index.mobile'), prop: 'mobile', align: 'center', operator: 'LIKE', operatorPlaceholder: t('paymentAccount.index.Fuzzy query') },
            { label: t('paymentAccount.index.bank_name'), prop: 'bank_name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('paymentAccount.index.Fuzzy query') },
            { label: t('paymentAccount.index.bank_account'), prop: 'bank_account', align: 'center', operator: 'LIKE', operatorPlaceholder: t('paymentAccount.index.Fuzzy query') },
            { label: t('paymentAccount.index.qr_code'), prop: 'qr_code', align: 'center', render: 'image', operator: false },
            {
                label: t('paymentAccount.index.is_default'),
                prop: 'is_default',
                align: 'center',
                render: 'tag',
                custom: { 0: 'info', 1: 'success' },
                replaceValue: {
                    0: t('paymentAccount.index.No'),
                    1: t('paymentAccount.index.Yes'),
                },
                width: 100,
            },
            {
                label: t('paymentAccount.index.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: {
                    disable: t('paymentAccount.index.Disable'),
                    enable: t('paymentAccount.index.Enable'),
                },
                operator: '=',
                operatorPlaceholder: t('paymentAccount.index.status'),
            },
            { label: t('paymentAccount.index.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE'},
            {
                label: t('paymentAccount.index.Operate'),
                align: 'center',
                width: '150',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined, 'status', 'is_default'],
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
