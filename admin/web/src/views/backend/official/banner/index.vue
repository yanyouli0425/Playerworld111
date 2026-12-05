<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />
        <TableHeader :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']" :quick-search-placeholder="t('official.banner.Quick search placeholder', { fields: t('official.banner.title') })" />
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
import { url } from '/@/api/backend/official/banner'

defineOptions({ name: 'official/banner/index' })

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')
const optButtons = defaultOptButtons(['weigh-sort', 'edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('official.banner.Id'), prop: 'id', align: 'center', width: 70, operator: false },
            {
                label: t('official.banner.type'),
                prop: 'type',
                align: 'center',
                render: 'tag',
                custom: { activity: 'primary', help: 'success' },
                replaceValue: { activity: t('official.banner.Type activity'), help: t('official.banner.Type help') },
                operator: '=',
            },
            { label: t('official.banner.title'), prop: 'title', align: 'center', operator: 'LIKE' },
            { label: t('official.banner.image'), prop: 'image', align: 'center', render: 'image', operator: false, width: 100 },
            {
                label: t('official.banner.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('official.banner.Disable'), enable: t('official.banner.Enable') },
            },
            { label: t('official.banner.weigh'), prop: 'weigh', align: 'center', operator: '=', width: 80 },
            { label: t('official.banner.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            { label: t('official.banner.Operate'), align: 'center', width: 150, render: 'buttons', buttons: optButtons, operator: false },
        ],
        dblClickNotEditColumn: [undefined],
    },
    { defaultItems: { type: 'activity', weigh: 0, status: 'enable' } }
)

provide('baTable', baTable)
onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()?.then(() => baTable.dragSort())
})
</script>

