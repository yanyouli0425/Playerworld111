<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('activity.activity.title') })"
        />

        <!-- 表格 -->
        <Table ref="tableRef">
            <template #registration_count="scope">
                <el-tag type="info">{{ scope.row.registration_count || 0 }}</el-tag>
            </template>
        </Table>

        <!-- 表单 -->
        <PopupForm />

        <!-- 参与人员弹窗 -->
        <RegistrationDialog ref="registrationDialogRef" />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, useTemplateRef } from 'vue'
import baTableClass from '/@/utils/baTable'
import PopupForm from './popupForm.vue'
import RegistrationDialog from './registrationDialog.vue'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { defaultOptButtons } from '/@/components/table'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url } from '/@/api/merchant/activity/activity'

defineOptions({
    name: 'merchant/activity/index',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')
const registrationDialogRef = useTemplateRef<InstanceType<typeof RegistrationDialog>>('registrationDialogRef')

const optButtons: OptButton[] = [
    ...defaultOptButtons(['weigh-sort', 'edit', 'delete']),
    {
        render: 'tipButton',
        name: 'getRegistrationList',
        title: '参与人员',
        text: '参与人员',
        type: 'primary',
        icon: 'el-icon-User',
        click: (row: TableRow) => {
            registrationDialogRef.value?.open(row)
        },
    },
]

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('activity.activity.Id'), prop: 'id', align: 'center', operator: '=', width: 70 },
            { label: t('activity.activity.title'), prop: 'title', align: 'center', operator: 'LIKE' },
            // 商家端暂只支持普通活动，隐藏活动类型列
            // {
            //     label: t('activity.activity.type'),
            //     prop: 'type',
            //     align: 'center',
            //     render: 'tag',
            //     custom: { normal: 'info', lottery: 'success', guaranteed: 'warning' },
            //     replaceValue: { normal: t('activity.activity.type_normal'), lottery: t('activity.activity.type_lottery'), guaranteed: t('activity.activity.type_guaranteed') },
            // },
            { label: t('activity.activity.registration_count'), prop: 'registration_count', align: 'center', render: 'slot', width: 100 },
            { label: t('activity.activity.start_time'), prop: 'start_time', align: 'center', render: 'datetime', width: 160 },
            { label: t('activity.activity.end_time'), prop: 'end_time', align: 'center', render: 'datetime', width: 160 },
            // 普通活动无需开奖，隐藏是否开奖列
            // {
            //     label: t('activity.activity.is_drawn'),
            //     prop: 'is_drawn',
            //     align: 'center',
            //     render: 'tag',
            //     custom: { 0: 'info', 1: 'success' },
            //     replaceValue: { 0: t('activity.activity.not_drawn'), 1: t('activity.activity.drawn') },
            //     width: 100,
            // },
            {
                label: t('activity.activity.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('activity.activity.Disable'), enable: t('activity.activity.Enable') },
                width: 80,
            },
            { label: t('activity.activity.weigh'), prop: 'weigh', align: 'center', width: 80 },
            { label: t('activity.activity.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('activity.activity.Operate'),
                align: 'center',
                width: 200,
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            type: 'normal',  // 商家端暂只支持普通活动
            status: 'enable',
            weigh: 0,
            rewards: [],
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
