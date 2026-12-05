<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('banner.title') })"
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
import { url } from '/@/api/backend/banner'

defineOptions({
    name: 'banner/index',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['weigh-sort', 'edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('banner.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('banner.Id'), width: 70 },
            {
                label: t('banner.position'),
                prop: 'position',
                align: 'center',
                render: 'tag',
                custom: { home: 'primary', product: 'success', game_zone: 'warning', team: 'danger' },
                replaceValue: { home: t('banner.Home'), product: t('banner.Product Banner'), game_zone: t('banner.Game Zone Banner'), team: t('banner.Team Banner') },
                operator: '=',
                operatorPlaceholder: t('banner.position'),
            },
            { label: t('banner.title'), prop: 'title', align: 'center', operator: 'LIKE', operatorPlaceholder: t('banner.Fuzzy query') },
            { label: t('banner.image'), prop: 'image', align: 'center', render: 'image', operator: false, width: 100 },
            {
                label: t('banner.link_type'),
                prop: 'link_type',
                align: 'center',
                render: 'tag',
                custom: { none: 'info', product: 'primary', post: 'success', merchant: 'warning', game: 'danger', game_zone: 'warning', page: '' },
                replaceValue: {
                    none: t('banner.None'),
                    product: t('banner.Product'),
                    post: t('banner.Post'),
                    merchant: t('banner.Merchant'),
                    game: t('banner.Game'),
                    game_zone: t('banner.Game Zone'),
                    page: t('banner.Page'),
                },
                operator: '=',
                operatorPlaceholder: t('banner.link_type'),
            },
            { label: t('banner.link_value'), prop: 'link_value', align: 'center', operator: 'LIKE', operatorPlaceholder: t('banner.link_value'), width: 150 },
            {
                label: t('banner.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('banner.Disable'), enable: t('banner.Enable') },
            },
            { label: t('banner.weigh'), prop: 'weigh', align: 'center', operator: '=', operatorPlaceholder: t('banner.weigh'), width: 80 },
            { label: t('banner.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('banner.Operate'),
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
            position: 'home',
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
