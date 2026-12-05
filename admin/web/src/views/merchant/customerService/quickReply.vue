<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('customerService.quickReply.content') })"
        />

        <Table />

        <PopupForm />
    </div>
</template>

<script setup lang="ts">
import { provide, onMounted } from 'vue'
import baTableClass from '/@/utils/baTable'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import PopupForm from './quickReplyPopupForm.vue'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { defaultOptButtons } from '/@/components/table'

defineOptions({
    name: 'customerService/quickReply',
})

const { t } = useI18n()

const baTable = new baTableClass(
    new baTableApi('/merchant/customerService.quickReply/'),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            // { label: t('Id'), prop: 'id', align: 'center', width: 80, operator: false },
            {
                label: t('customerService.quickReply.content'),
                prop: 'content',
                align: 'left',
                // minWidth: 260,
                operator: false,
            },
            {
                label: t('State'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { enable: 'success', disable: 'danger' },
                replaceValue: { enable: t('Enable'), disable: t('Disable') },
                operator: false,
            },
            {
                label: t('Weigh'),
                prop: 'weigh',
                align: 'center',
                // width: 100,
                operator: false,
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

