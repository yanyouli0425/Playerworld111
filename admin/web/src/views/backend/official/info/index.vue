<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />
        <TableHeader
            :buttons="['refresh', 'edit', 'comSearch', 'columnDisplay']"
            :quick-search-placeholder="t('official.info.Quick search placeholder', { fields: t('official.info.company_name') })"
        />
        <Table ref="tableRef" />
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
import { url } from '/@/api/backend/official/info'

defineOptions({ name: 'official/info/index' })

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')
const optButtons = defaultOptButtons(['edit'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('official.info.Id'), prop: 'id', align: 'center', width: 70, operator: false },
            { label: t('official.info.company_name'), prop: 'company_name', align: 'center', operator: 'LIKE', showOverflowTooltip: true },
            { label: t('official.info.company_address'), prop: 'company_address', align: 'center', operator: 'LIKE', showOverflowTooltip: true, width: 200 },
            { label: t('official.info.after_sale_email'), prop: 'after_sale_email', align: 'center', operator: 'LIKE', width: 180 },
            { label: t('official.info.recruit_email'), prop: 'recruit_email', align: 'center', operator: 'LIKE', width: 180 },
            { label: t('official.info.cooperate_email'), prop: 'cooperate_email', align: 'center', operator: 'LIKE', width: 180 },
            { label: t('official.info.record_number'), prop: 'record_number', align: 'center', operator: 'LIKE', width: 160 },
            {
                label: t('official.info.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('official.info.Disable'), enable: t('official.info.Enable') },
            },
            { label: t('official.info.Update time'), prop: 'update_time', align: 'center', render: 'datetime', operator: 'RANGE', width: 160 },
            { label: t('official.info.Operate'), align: 'center', width: 120, render: 'buttons', buttons: optButtons, operator: false },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            id: 1,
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
