<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('consume.level.name') })"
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
import { url } from '/@/api/backend/consume/level'

defineOptions({
    name: 'consume/level',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['weigh-sort', 'edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('consume.level.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('consume.level.Id'), width: 70 },
            { label: t('consume.level.name'), prop: 'name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('consume.level.Fuzzy query') },
            {
                label: t('consume.level.minConsumedDiamonds'),
                prop: 'min_consumed_diamonds',
                align: 'center',
                operator: '=',
                operatorPlaceholder: t('consume.level.minConsumedDiamonds'),
                width: 170,
            },
            {
                label: t('consume.level.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('consume.level.Disable'), enable: t('consume.level.Enable') },
                operator: '=',
                operatorPlaceholder: t('consume.level.status'),
                width: 100,
            },
            { label: t('consume.level.weigh'), prop: 'weigh', align: 'center', operator: '=', operatorPlaceholder: t('consume.level.weigh'), width: 90 },
            { label: t('consume.level.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('consume.level.Operate'),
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
            min_consumed_diamonds: 0,
            weigh: 0,
            status: 'enable',
        },
    }
)

provide('baTable', baTable)

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()?.then(() => {
        baTable.dragSort()
    })
})
</script>

<style scoped lang="scss"></style>
