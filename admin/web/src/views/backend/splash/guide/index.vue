<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('splash.guide.title') })"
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
import { url } from '/@/api/backend/splash/guide'

defineOptions({
    name: 'splash/guide/index',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')

const optButtons = defaultOptButtons(['weigh-sort', 'edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('splash.guide.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('splash.guide.Id'), width: 70 },
            {
                label: t('splash.guide.type'),
                prop: 'type',
                align: 'center',
                render: 'tag',
                custom: { splash: 'primary', guide: 'success' },
                replaceValue: { splash: t('splash.guide.Splash'), guide: t('splash.guide.Guide') },
                operator: '=',
                operatorPlaceholder: t('splash.guide.type'),
            },
            { label: t('splash.guide.title'), prop: 'title', align: 'center', operator: 'LIKE', operatorPlaceholder: t('splash.guide.Fuzzy query') },
            { label: t('splash.guide.image'), prop: 'image', align: 'center', render: 'image', operator: false, width: 100 },
            { label: t('splash.guide.duration'), prop: 'duration', align: 'center', operator: '=', operatorPlaceholder: t('splash.guide.duration'), width: 100 },
            {
                label: t('splash.guide.platform'),
                prop: 'platform',
                align: 'center',
                render: 'tag',
                custom: { all: 'info', ios: 'warning', android: 'success' },
                replaceValue: { all: t('splash.guide.All'), ios: t('splash.guide.iOS'), android: t('splash.guide.Android') },
                operator: '=',
                operatorPlaceholder: t('splash.guide.platform'),
            },
            {
                label: t('splash.guide.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('splash.guide.Disable'), enable: t('splash.guide.Enable') },
            },
            { label: t('splash.guide.weigh'), prop: 'weigh', align: 'center', operator: '=', operatorPlaceholder: t('splash.guide.weigh'), width: 80 },
            { label: t('splash.guide.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('splash.guide.Operate'),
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
            type: 'splash',
            weigh: 0,
            duration: 3,
            platform: 'all',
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
