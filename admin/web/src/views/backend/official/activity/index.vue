<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('official.activity.Quick search placeholder', { fields: t('official.activity.title') })"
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
import { url } from '/@/api/backend/official/activity'

defineOptions({ name: 'official/activity/index' })

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')
const optButtons = defaultOptButtons(['weigh-sort', 'edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('official.activity.Id'), prop: 'id', align: 'center', width: 70, operator: false },
            { label: t('official.activity.title'), prop: 'title', align: 'center', operator: 'LIKE' },
            { label: t('official.activity.image'), prop: 'image', align: 'center', render: 'image', operator: false, width: 100 },
            { label: t('official.activity.start_time'), prop: 'start_time', align: 'center', render: 'datetime', operator: 'RANGE', width: 160 },
            { label: t('official.activity.end_time'), prop: 'end_time', align: 'center', render: 'datetime', operator: 'RANGE', width: 160 },
            {
                label: t('official.activity.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('official.activity.Disable'), enable: t('official.activity.Enable') },
            },
            { label: t('official.activity.weigh'), prop: 'weigh', align: 'center', operator: '=', width: 80 },
            { label: t('official.activity.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('official.activity.Operate'), align: 'center', width: 150, render: 'buttons', buttons: optButtons, operator: false },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: { weigh: 0, status: 'enable' },
    }
)

provide('baTable', baTable)

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()?.then(() => baTable.dragSort())
})
</script>

