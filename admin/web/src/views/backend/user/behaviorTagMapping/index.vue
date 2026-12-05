<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: '' })"
        />

        <!-- 表格 -->
        <Table />

        <!-- 表单 -->
        <PopupForm />
    </div>
</template>

<script setup lang="ts">
import { provide } from 'vue'
import baTableClass from '/@/utils/baTable'
import PopupForm from './popupForm.vue'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { defaultOptButtons } from '/@/components/table'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url } from '/@/api/backend/user/behaviorTagMapping'

defineOptions({
    name: 'user/behaviorTagMapping',
})

const { t } = useI18n()

const optButtons = defaultOptButtons(['edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('user.behaviorTagMapping.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('user.behaviorTagMapping.Id'), width: 70 },
            {
                label: t('user.behaviorTagMapping.behavior_type_id'),
                prop: 'behaviorType.name',
                align: 'center',
                operator: '=',
                operatorPlaceholder: t('user.behaviorTagMapping.behavior_type_id'),
            },
            {
                label: t('user.behaviorTagMapping.tag_id'),
                prop: 'tag.name',
                align: 'center',
                operator: '=',
                operatorPlaceholder: t('user.behaviorTagMapping.tag_id'),
            },
            {
                label: t('user.behaviorTagMapping.condition_type'),
                prop: 'condition_type',
                align: 'center',
                operator: '=',
                operatorPlaceholder: t('user.behaviorTagMapping.condition_type'),
                render: 'tag',
                custom: { 0: 'info', 1: 'primary', 2: 'success' },
                replaceValue: {
                    0: t('user.behaviorTagMapping.Condition type.0'),
                    1: t('user.behaviorTagMapping.Condition type.1'),
                    2: t('user.behaviorTagMapping.Condition type.2'),
                },
            },
            { label: t('user.behaviorTagMapping.base_weight'), prop: 'base_weight', align: 'center', operator: '=', operatorPlaceholder: t('user.behaviorTagMapping.base_weight'), width: 100 },
            {
                label: t('user.behaviorTagMapping.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('user.behaviorTagMapping.Disable'), enable: t('user.behaviorTagMapping.Enable') },
            },
            { label: t('user.behaviorTagMapping.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('user.behaviorTagMapping.Operate'),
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
            condition_type: 0,
            base_count: 1,
            base_weight: 5,
            max_count: 50,
            priority: 0,
            status: 'enable',
        },
    }
)

baTable.mount()
baTable.getData()

provide('baTable', baTable)
</script>

<style scoped lang="scss"></style>
