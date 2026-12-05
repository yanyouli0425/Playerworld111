<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />
        <TableHeader :buttons="['refresh', 'edit', 'comSearch', 'columnDisplay']" :quick-search-placeholder="t('official.download.Quick search placeholder', { fields: t('official.download.platform') })" />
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
import { url } from '/@/api/backend/official/download'

defineOptions({ name: 'official/download/index' })

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')
const optButtons = defaultOptButtons(['edit'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('official.download.Id'), prop: 'id', align: 'center', width: 70, operator: false },
            {
                label: t('official.download.platform'),
                prop: 'platform',
                align: 'center',
                render: 'tag',
                custom: { ios: 'primary', android: 'success', windows: 'warning' },
                replaceValue: { ios: 'IOS', android: 'Android', windows: 'Windows' },
            },
            { label: t('official.download.url'), prop: 'url', align: 'center', operator: 'LIKE' },
            {
                label: t('official.download.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('official.download.Disable'), enable: t('official.download.Enable') },
            },
            { label: t('official.download.weigh'), prop: 'weigh', align: 'center', operator: '=', width: 80 },
            { label: t('official.download.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('official.download.Operate'), align: 'center', width: 120, render: 'buttons', buttons: optButtons, operator: false },
        ],
        dblClickNotEditColumn: [undefined],
    }
)

provide('baTable', baTable)
onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
})
</script>

