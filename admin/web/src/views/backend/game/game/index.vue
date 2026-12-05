<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('game.game.name') })"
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
import { url } from '/@/api/backend/game/game'

defineOptions({
    name: 'game',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['weigh-sort', 'edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('game.game.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('game.game.Id'), width: 70 },
            { label: t('game.game.name'), prop: 'name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('game.game.Fuzzy query') },
            { label: t('game.game.icon'), prop: 'icon', align: 'center', render: 'image', operator: false, width: 100 },
            {
                label: t('game.game.category'),
                prop: 'category.name',
                align: 'center',
                render: 'tag',
                operator: false,
            },
            {
                label: t('game.game.price_unit'),
                prop: 'price_unit',
                align: 'center',
                render: 'tag',
                custom: { hour: 'success', round: 'info' },
                replaceValue: { hour: t('game.game.Hour'), round: t('game.game.Round') },
                width: 100,
            },
            {
                label: t('game.game.is_hot'),
                prop: 'is_hot',
                align: 'center',
                render: 'tag',
                custom: { 0: 'info', 1: 'success' },
                replaceValue: { 0: t('game.game.Not hot'), 1: t('game.game.Is hot') },
            },
            {
                label: t('game.game.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('game.game.Disable'), enable: t('game.game.Enable') },
            },
            { label: t('game.game.weigh'), prop: 'weigh', align: 'center', operator: '=', operatorPlaceholder: t('game.game.weigh'), width: 80 },
            { label: t('game.game.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('game.game.Operate'),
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
            is_hot: 0,
            weigh: 0,
            status: 'enable',
            price_unit: 'hour',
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
