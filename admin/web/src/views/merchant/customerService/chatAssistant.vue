<template>
    <div class="default-main ba-table-box">
        <el-alert type="warning" :closable="false" class="ba-table-alert" :title="t('customerService.chatAssistant.Submit tip')" />

        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <TableHeader :buttons="['refresh', 'add', 'edit', 'delete']" :quick-search-placeholder="t('Quick search placeholder', { fields: t('customerService.chatAssistant.question') })" />

        <Table />

        <PopupForm />
    </div>
</template>

<script setup lang="ts">
import { provide, onMounted } from 'vue'
import baTableClass from '/@/utils/baTable'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import PopupForm from './chatAssistantPopupForm.vue'
import { baTableApi } from '/@/api/common'
import createAxios from '/@/utils/axios'
import { useI18n } from 'vue-i18n'
import { defaultOptButtons } from '/@/components/table'

defineOptions({
    name: 'customerService/chatAssistant',
})

const { t } = useI18n()

/** 商家端删除接口为 POST + ids，与默认 baTableApi 的 DELETE 不一致 */
class MerchantChatAssistantApi extends baTableApi {
    del(ids: string[]) {
        return createAxios(
            {
                url: this.actionUrl.get('del')!,
                method: 'post',
                data: { ids },
            },
            {
                showSuccessMessage: true,
            }
        )
    }
}

const baTable = new baTableClass(
    new MerchantChatAssistantApi('/merchant/customerService.ChatAssistant/'),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            {
                label: t('customerService.chatAssistant.question'),
                prop: 'question',
                align: 'left',
                operator: false,
                minWidth: 160,
                showOverflowTooltip: true,
            },
            {
                label: t('State'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                operator: false,
                replaceValue: { enable: t('Enable'), disable: t('Disable') },
                custom: { enable: 'success', disable: 'info' },
                width: 88,
            },
            {
                label: t('customerService.chatAssistant.Audit status'),
                prop: 'audit_status',
                align: 'center',
                render: 'tag',
                operator: false,
                replaceValue: {
                    pending: t('customerService.chatAssistant.pending'),
                    pass: t('customerService.chatAssistant.pass'),
                    reject: t('customerService.chatAssistant.reject'),
                },
                custom: { pending: 'warning', pass: 'success', reject: 'danger' },
                width: 96,
            },
            {
                label: t('customerService.chatAssistant.Audit remark'),
                prop: 'audit_remark',
                align: 'left',
                operator: false,
                minWidth: 140,
                showOverflowTooltip: true,
            },
            {
                label: t('Weigh'),
                prop: 'weigh',
                align: 'center',
                operator: false,
                width: 90,
            },
            {
                label: t('Operate'),
                align: 'center',
                width: 120,
                render: 'buttons',
                buttons: defaultOptButtons(['edit', 'delete']),
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            status: 'enable',
            audit_status: 'pending',
            audit_remark: '',
            weigh: 0,
        },
    }
)

provide('baTable', baTable)

onMounted(() => {
    baTable.mount()
    baTable.getData()
})
</script>
