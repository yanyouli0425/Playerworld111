<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('announcement.index.title') })"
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

defineOptions({
    name: 'announcement/index',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const baTable = new baTableClass(
    new baTableApi('/admin/announcement.Announcement/'),
    {
        pk: 'id',
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('Id'), prop: 'id', align: 'center', width: 70, operator: '=', sortable: 'custom' },
            { label: t('announcement.index.cover'), prop: 'cover', align: 'center', render: 'image', operator: false },
            { label: t('announcement.index.title'), prop: 'title', align: 'left', operator: 'LIKE' },
            { label: t('announcement.index.publish_time'), prop: 'publish_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', operatorPlaceholder: t('Time range') },
            { label: t('State'), prop: 'status', align: 'center', render: 'tag', custom: { enable: 'success', disable: 'danger' }, replaceValue: { enable: t('Enable'), disable: t('Disable') } },
            { label: t('Weigh'), prop: 'weigh', align: 'center', sortable: 'custom' },
            { label: t('Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', operatorPlaceholder: t('Time range') },
            { label: t('Operate'), align: 'center', render: 'buttons', buttons: defaultOptButtons(['weigh-sort', 'edit', 'delete']), operator: false },
        ],
        dblClickNotEditColumn: [undefined],
        defaultOrder: { prop: 'weigh', order: 'desc' },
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
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
})
</script>

<style scoped lang="scss"></style>
