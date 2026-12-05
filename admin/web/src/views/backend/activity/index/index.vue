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
import { url, draw, grantReward } from '/@/api/backend/activity/activity'
import { ElMessageBox, ElMessage } from 'element-plus'

defineOptions({
    name: 'activity/index',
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
    {
        render: 'tipButton',
        name: 'draw',
        title: t('activity.activity.Draw'),
        text: t('activity.activity.Draw'),
        type: 'warning',
        icon: 'el-icon-Present',
        display: (row: TableRow) => row.type !== 'normal' && row.is_drawn != 1,
        click: (row: TableRow) => {
            ElMessageBox.confirm('确定要手动开奖吗？开奖后将无法撤销', '提示', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                type: 'warning',
            }).then(() => {
                draw(row.id).then(() => {
                    ElMessage.success('开奖成功')
                    baTable.onTableHeaderAction('refresh', {})
                }).catch(() => {})
            }).catch(() => {})
        },
    },
    {
        render: 'tipButton',
        name: 'grantAllRewards',
        title: '发放奖励',
        text: '发放奖励',
        type: 'success',
        icon: 'el-icon-Ticket',
        display: (row: TableRow) => row.type !== 'normal' && row.is_drawn == 1 && row.pending_grant_count > 0,
        click: (row: TableRow) => {
            ElMessageBox.confirm('确定要发放该活动的所有奖励吗？', '提示', {
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                type: 'warning',
            }).then(() => {
                grantReward(row.id).then((res: any) => {
                    ElMessage.success(res?.data?.msg || res?.msg || '发放成功')
                    baTable.onTableHeaderAction('refresh', {})
                }).catch(() => {
                    baTable.onTableHeaderAction('refresh', {})
                })
            }).catch(() => {})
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
            {
                label: t('activity.activity.type'),
                prop: 'type',
                align: 'center',
                render: 'tag',
                custom: { normal: 'info', lottery: 'success', guaranteed: 'warning' },
                replaceValue: { normal: t('activity.activity.type_normal'), lottery: t('activity.activity.type_lottery'), guaranteed: t('activity.activity.type_guaranteed') },
            },
            {
                label: t('activity.activity.participation_type'),
                prop: 'participation_type',
                align: 'center',
                render: 'tag',
                custom: { direct: '', post_tag: 'success', post_view: 'warning' },
                replaceValue: { direct: t('activity.activity.participation_direct'), post_tag: t('activity.activity.participation_post_tag'), post_view: t('activity.activity.participation_post_view') },
            },
            { label: t('activity.activity.registration_count'), prop: 'registration_count', align: 'center', render: 'slot', width: 100 },
            { label: t('activity.activity.start_time'), prop: 'start_time', align: 'center', render: 'datetime', width: 160 },
            { label: t('activity.activity.end_time'), prop: 'end_time', align: 'center', render: 'datetime', width: 160 },
            {
                label: t('activity.activity.is_drawn'),
                prop: 'is_drawn',
                align: 'center',
                render: 'tag',
                custom: { 0: 'info', 1: 'success' },
                replaceValue: { 0: t('activity.activity.not_drawn'), 1: t('activity.activity.drawn') },
                width: 100,
            },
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
                width: 260,
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            type: 'lottery',
            scope: 'platform',
            participation_type: 'direct',
            participation_tag_id: 0,
            participation_view_count: 100,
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
