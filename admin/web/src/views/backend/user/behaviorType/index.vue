<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('user.behaviorType.name') + '/' + t('user.behaviorType.module') })"
        />

        <!-- 表格 -->
        <Table ref="tableRef" />

        <!-- 表单 -->
        <PopupForm />
    </div>
</template>

<script setup lang="ts">
import { provide, useTemplateRef, onMounted } from 'vue'
import baTableClass from '/@/utils/baTable'
import PopupForm from './popupForm.vue'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { defaultOptButtons } from '/@/components/table'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url } from '/@/api/backend/user/behaviorType'

defineOptions({
    name: 'user/behaviorType/index',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['edit'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('user.behaviorType.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('user.behaviorType.Id'), width: 70 },
            { label: t('user.behaviorType.name'), prop: 'name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('user.behaviorType.Fuzzy query') },
            { label: t('user.behaviorType.module'), prop: 'module', align: 'center', operator: '=', operatorPlaceholder: t('user.behaviorType.module'), render: 'tag', replaceValue: { 'forum': t('论坛'), 'play': t('陪玩'), 'game_zone': t('玩法专区'), 'common': t('通用') } },
            { label: t('user.behaviorType.is_core'), prop: 'is_core', align: 'center', operator: '=', operatorPlaceholder: t('user.behaviorType.is_core'), render: 'tag', replaceValue: { '1': t('是'), '0': t('否') }, width: 120 },
            {
                label: t('user.behaviorType.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('user.behaviorType.Disable'), enable: t('user.behaviorType.Enable') },
            },
            { label: t('user.behaviorType.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('user.behaviorType.Operate'),
                align: 'center',
                width: '100',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            status: 'enable',
        },
    }
)

provide('baTable', baTable)

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
})

// 注意：核心行为禁止新增/删除，所以移除了添加和删除按钮
</script>

<style scoped lang="scss"></style>
