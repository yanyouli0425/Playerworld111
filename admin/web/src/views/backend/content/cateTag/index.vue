<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('content.cateTag.Id') + '/' + t('content.cateTag.content_type') })"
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
    name: 'content/cateTag/index',
})

const { t } = useI18n()
const optButtons = defaultOptButtons(['edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi('/admin/content.CateTag/'),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('content.cateTag.Id'), prop: 'id', align: 'center', width: 80, operator: '=', operatorPlaceholder: t('content.cateTag.id') },
            {
                label: t('content.cateTag.content_type'),
                prop: 'content_type',
                align: 'center',
                render: 'tag',
                replaceValue: { 1: '帖子', 2: '陪玩', 3: '玩法专区' },
                operator: '=',
                operatorPlaceholder: t('content.cateTag.content_type'),
            },
            {
                label: t('content.cateTag.content_cate_id'),
                prop: 'content_cate_id',
                align: 'center',
                render: 'tag',
                replaceValue: { 0: '默认配置（全局生效）' },
                operator: '=',
                operatorPlaceholder: t('content.cateTag.content_cate_id'),
            },
            { label: t('content.cateTag.tag_id'), prop: 'tag.name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('content.cateTag.tag_id') },
            { label: t('content.cateTag.match_weight'), prop: 'match_weight', align: 'center', operator: '=', operatorPlaceholder: t('content.cateTag.match_weight') },
            {
                label: t('content.cateTag.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                replaceValue: { enable: t('content.cateTag.Enable'), disable: t('content.cateTag.Disable') },
                operator: '=',
                operatorPlaceholder: t('content.cateTag.status'),
            },
            { label: t('content.cateTag.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE' },
            { label: t('content.cateTag.Update time'), prop: 'update_time', align: 'center', render: 'datetime', sortable: 'custom', operator: false },
            { label: t('content.cateTag.Operate'), align: 'center', width: 140, render: 'buttons', operator: false, buttons: optButtons },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: { status: 'enable', content_cate_id: 0, match_weight: 1 },
    }
)

baTable.mount()
baTable.getData()

provide('baTable', baTable)
</script>
