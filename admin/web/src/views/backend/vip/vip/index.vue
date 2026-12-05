<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('vip.vip.name') })"
        />

        <!-- 表格 -->
        <Table ref="tableRef">
            <template #consumeLevelSlot>
                <el-table-column :label="t('vip.vip.consumeLevel')" align="center" width="220">
                    <template #default="scope">
                        <span>{{ formatConsumeLevel(scope.row.consumeLevel || scope.row.consume_level) }}</span>
                    </template>
                </el-table-column>
            </template>
            <template #benefitsSlot>
                <el-table-column :label="t('vip.vip.benefits')" align="center" width="220">
                    <template #default="scope">
                        <span>{{ formatBenefits(scope.row.benefits) }}</span>
                    </template>
                </el-table-column>
            </template>
        </Table>

        <!-- 表单 -->
        <PopupForm />

        <MemberListDialog ref="memberListDialogRef" />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, useTemplateRef } from 'vue'
import baTableClass from '/@/utils/baTable'
import PopupForm from './popupForm.vue'
import MemberListDialog from './memberListDialog.vue'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { defaultOptButtons } from '/@/components/table'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url } from '/@/api/backend/vip/vip'

defineOptions({
    name: 'vip',
})

const { t } = useI18n()
const tableRef = useTemplateRef('tableRef')
const memberListDialogRef = useTemplateRef<InstanceType<typeof MemberListDialog>>('memberListDialogRef')

const formatBenefits = (benefits: any) => {
    if (!benefits || !benefits.length) return '-'
    return benefits.map((b: any) => b.name).join('、')
}

const formatConsumeLevel = (level: any) => {
    if (!level) return '-'
    const name = level.name || '-'
    const min = level.min_consumed_diamonds ?? 0
    return `${name}（${t('vip.vip.requiredConsumedDiamonds')}：${min}）`
}

const optButtons: OptButton[] = [
    ...defaultOptButtons(['weigh-sort', 'edit', 'delete']),
    {
        // 使用 basicButton：不依赖单独子权限节点 vip/index/members（未入库或未授权时 tipButton 会因 auth 失败不渲染）
        render: 'basicButton',
        name: 'members',
        title: t('vip.vip.member_list'),
        text: t('vip.vip.member_list'),
        type: 'primary',
        icon: 'fa fa-users',
        click: (row: TableRow) => {
            memberListDialogRef.value?.open(row)
        },
    },
]

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('vip.vip.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('vip.vip.Id'), width: 70 },
            { label: t('vip.vip.name'), prop: 'name', align: 'center', operator: 'LIKE', operatorPlaceholder: t('vip.vip.Fuzzy query') },
            // { label: t('vip.vip.original_price'), prop: 'original_price', align: 'center', operator: '=', operatorPlaceholder: t('vip.vip.original_price'), width: 100 },
            // { label: t('vip.vip.price'), prop: 'price', align: 'center', operator: '=', operatorPlaceholder: t('vip.vip.price'), width: 100 },
            // { label: t('vip.vip.discount'), prop: 'discount', align: 'center', operator: '=', operatorPlaceholder: t('vip.vip.discount'), width: 100 },
            // { label: t('vip.vip.duration'), prop: 'duration', align: 'center', operator: '=', operatorPlaceholder: t('vip.vip.duration'), width: 100 },
            {
                render: 'slot',
                slotName: 'consumeLevelSlot',
                operator: false,
            },
            {
                show: false,
                label: t('vip.vip.consumeLevel'),
                prop: 'consume_level_id',
                align: 'center',
                operator: 'eq',
                comSearchRender: 'remoteSelect',
                remote: {
                    pk: 'id',
                    field: 'name',
                    remoteUrl: '/admin/consume.Level/index',
                },
                operatorPlaceholder: t('vip.vip.Please select field', { field: t('vip.vip.consumeLevel') }),
            },
            {
                render: 'slot',
                slotName: 'benefitsSlot',
                operator: false,
            },
            {
                label: t('vip.vip.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('vip.vip.Disable'), enable: t('vip.vip.Enable') },
            },
            { label: t('vip.vip.weigh'), prop: 'weigh', align: 'center', operator: '=', operatorPlaceholder: t('vip.vip.weigh'), width: 80 },
            { label: t('vip.vip.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('vip.vip.Operate'),
                align: 'center',
                width: '220',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            original_price: 0,
            price: 0,
            discount: 0,
            duration: 0,
            consume_level_id: 0,
            weigh: 0,
            status: 'enable',
            benefit_ids: [],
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
