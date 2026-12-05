<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('ad.title') })"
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
import { url } from '/@/api/backend/ad'

defineOptions({
    name: 'ad',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['weigh-sort', 'edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('ad.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('ad.Id'), width: 70 },
            { label: t('ad.title'), prop: 'title', align: 'center', operator: 'LIKE', operatorPlaceholder: t('ad.Fuzzy query') },
            { label: t('ad.image'), prop: 'image', align: 'center', render: 'image', operator: false, width: 100 },
            { label: t('ad.content'), prop: 'content', align: 'center', operator: 'LIKE', operatorPlaceholder: t('ad.Fuzzy query'), width: 300, showOverflowTooltip: true },
            {
                label: t('ad.link_type'),
                prop: 'link_type',
                align: 'center',
                render: 'tag',
                custom: { none: 'info', product: 'primary', post: 'success', merchant: 'warning', game: 'danger', game_zone: 'warning', page: '' },
                replaceValue: {
                    none: t('ad.None'),
                    product: t('ad.Product'),
                    post: t('ad.Post'),
                    merchant: t('ad.Merchant'),
                    game: t('ad.Game'),
                    game_zone: t('ad.Game Zone'),
                    page: t('ad.Page'),
                },
                operator: '=',
                operatorPlaceholder: t('ad.link_type'),
            },
            { label: t('ad.link_value'), prop: 'link_value', align: 'center', operator: 'LIKE', operatorPlaceholder: t('ad.link_value'), width: 150 },
            {
                label: t('ad.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('ad.Disable'), enable: t('ad.Enable') },
            },
            { label: t('ad.weigh'), prop: 'weigh', align: 'center', operator: '=', operatorPlaceholder: t('ad.weigh'), width: 80 },
            { label: t('ad.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('ad.Operate'),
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
            link_type: 'none',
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
