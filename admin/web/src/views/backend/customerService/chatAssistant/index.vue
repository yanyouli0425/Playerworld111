<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('customerService.chatAssistant.question') })"
        />

        <Table />

        <PopupForm />

        <el-dialog
            v-model="auditState.visible"
            class="ba-operate-dialog"
            :title="t('customerService.chatAssistant.Audit title')"
            width="520px"
            :destroy-on-close="true"
        >
            <el-form label-width="100px" v-if="auditState.row">
                <el-form-item :label="t('customerService.chatAssistant.question')">
                    <div class="ellipsis-2">{{ auditState.row.question }}</div>
                </el-form-item>
                <el-form-item :label="t('customerService.chatAssistant.Audit status')" required>
                    <el-radio-group v-model="auditState.form.audit_status">
                        <el-radio label="pass">{{ t('customerService.chatAssistant.pass') }}</el-radio>
                        <el-radio label="reject">{{ t('customerService.chatAssistant.reject') }}</el-radio>
                        <el-radio label="pending">{{ t('customerService.chatAssistant.pending') }}</el-radio>
                    </el-radio-group>
                </el-form-item>
                <el-form-item :label="t('customerService.chatAssistant.Audit remark')">
                    <el-input v-model="auditState.form.audit_remark" type="textarea" :rows="3" maxlength="255" show-word-limit />
                </el-form-item>
            </el-form>
            <template #footer>
                <el-button @click="auditState.visible = false">{{ t('Cancel') }}</el-button>
                <el-button type="primary" :loading="auditState.loading" @click="submitAudit">{{ t('customerService.chatAssistant.Submit audit') }}</el-button>
            </template>
        </el-dialog>
    </div>
</template>

<script setup lang="ts">
import { provide, onMounted, reactive } from 'vue'
import baTableClass from '/@/utils/baTable'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import PopupForm from './popupForm.vue'
import { baTableApi } from '/@/api/common'
import { defaultOptButtons } from '/@/components/table'
import { useI18n } from 'vue-i18n'
import type { TableRow } from '/@/api/common'

defineOptions({
    name: 'customerService/chatAssistant',
})

const { t } = useI18n()

const optButtons = defaultOptButtons(['edit', 'delete'])
optButtons.unshift({
    render: 'tipButton',
    name: 'audit',
    title: t('customerService.chatAssistant.Audit'),
    type: 'warning',
    icon: 'fa fa-gavel',
    display: (row: TableRow) => row.owner_type === 'merchant',
    click: (row: TableRow) => {
        auditState.row = row
        auditState.form = {
            audit_status: (row.audit_status as string) || 'pending',
            audit_remark: (row.audit_remark as string) || '',
        }
        auditState.visible = true
    },
})

const auditState = reactive({
    visible: false,
    loading: false,
    row: null as TableRow | null,
    form: {
        audit_status: 'pending',
        audit_remark: '',
    },
})

const baTable = new baTableClass(
    new baTableApi('/admin/customerService.ChatAssistant/'),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            {
                label: t('customerService.chatAssistant.clubName'),
                prop: 'club_name',
                align: 'left',
                minWidth: 140,
                operator: false,
            },
            {
                label: t('customerService.chatAssistant.question'),
                prop: 'question',
                align: 'left',
                operator: 'LIKE',
                operatorPlaceholder: t('Fuzzy query'),
                minWidth: 200,
                showOverflowTooltip: true,
            },
            {
                label: t('Weigh'),
                prop: 'weigh',
                align: 'center',
                width: 90,
                operator: '=',
            },
            {
                label: t('State'),
                prop: 'status',
                align: 'center',
                width: 100,
                render: 'tag',
                operator: 'eq',
                replaceValue: { enable: t('Enable'), disable: t('Disable') },
                custom: { enable: 'success', disable: 'info' },
            },
            {
                label: t('customerService.chatAssistant.Audit status'),
                prop: 'audit_status',
                align: 'center',
                width: 110,
                render: 'tag',
                operator: 'eq',
                replaceValue: {
                    pending: t('customerService.chatAssistant.pending'),
                    pass: t('customerService.chatAssistant.pass'),
                    reject: t('customerService.chatAssistant.reject'),
                },
                custom: { pending: 'warning', pass: 'success', reject: 'danger' },
            },
            {
                label: t('customerService.chatAssistant.Club filter'),
                prop: 'owner_id',
                align: 'center',
                show: false,
                operator: 'eq',
                comSearchRender: 'remoteSelect',
                remote: {
                    pk: 'id',
                    field: 'club_name',
                    remoteUrl: '/admin/merchant.Club/index',
                },
                operatorPlaceholder: t('customerService.chatAssistant.Owner id hint'),
                comSearchColAttr: { sm: 8 },
            },
            {
                label: t('Create time'),
                prop: 'create_time',
                align: 'center',
                render: 'datetime',
                operator: 'RANGE',
                sortable: 'custom',
                width: 170,
            },
            {
                label: t('Operate'),
                align: 'center',
                width: 160,
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    },
    {
        defaultItems: {
            owner_type: 'merchant',
            owner_id: 0,
            status: 'enable',
            weigh: 0,
            audit_status: 'pending',
            audit_remark: '',
        },
    }
)

provide('baTable', baTable)

const submitAudit = () => {
    if (!auditState.row?.id) return
    auditState.loading = true
    baTable.api
        .postData('audit', {
            id: auditState.row.id,
            audit_status: auditState.form.audit_status,
            audit_remark: auditState.form.audit_remark,
        })
        .then(() => {
            auditState.visible = false
            baTable.onTableHeaderAction('refresh', {})
        })
        .finally(() => {
            auditState.loading = false
        })
}

onMounted(() => {
    baTable.mount()
    baTable.getData()
})
</script>

<style scoped lang="scss">
.ellipsis-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    word-break: break-all;
}
</style>
