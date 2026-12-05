<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('post.post.title') })"
        >
            <div>
                <el-button
                    v-blur
                    @click="onAudit"
                    type="warning"
                    class="table-header-operate"
                    :disabled="baTable.table.loading || !(baTable.table.selection && baTable.table.selection.length > 0)"
                >
                    <Icon color="#ffffff" size="14" name="el-icon-Check" />
                    <span class="table-header-operate-text">{{ t('post.post.Batch audit') }}</span>
                </el-button>
            </div>
        </TableHeader>

        <!-- 表格 -->
        <Table />

        <!-- 表单 -->
        <PopupForm />

        <!-- 审核对话框 -->
        <el-dialog v-model="auditDialog" title="审核帖子" width="500px">
            <el-form :model="auditForm" label-width="100px">
                <el-form-item label="审核状态" required>
                    <el-radio-group v-model="auditForm.audit_status">
                        <el-radio label="pass">{{ t('post.post.Pass') }}</el-radio>
                        <el-radio label="reject">{{ t('post.post.Reject') }}</el-radio>
                    </el-radio-group>
                </el-form-item>
                <el-form-item label="审核备注">
                    <el-input v-model="auditForm.audit_remark" type="textarea" :rows="3" />
                </el-form-item>
            </el-form>
            <template #footer>
                <el-button @click="auditDialog = false">取消</el-button>
                <el-button type="primary" @click="submitAudit" :loading="auditLoading">确定</el-button>
            </template>
        </el-dialog>
    </div>
</template>

<script setup lang="ts">
import { provide, ref } from 'vue'
import baTableClass from '/@/utils/baTable'
import PopupForm from './popupForm.vue'
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { defaultOptButtons } from '/@/components/table'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url, audit } from '/@/api/backend/post/post'
import Icon from '/@/components/icon/index.vue'

defineOptions({
    name: 'post',
})

const { t } = useI18n()

const optButtons = defaultOptButtons(['edit', 'delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('post.post.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('post.post.Id'), width: 70 },
            {
                label: t('post.post.user'),
                prop: 'user.nickname',
                align: 'center',
                render: 'tag',
                operator: false,
            },
            { label: t('post.post.title'), prop: 'title', align: 'center', operator: 'LIKE', operatorPlaceholder: t('post.post.Fuzzy query') },
            { label: t('post.post.content'), prop: 'content', align: 'center', operator: 'LIKE', operatorPlaceholder: t('post.post.Fuzzy query'), width: 200 },
            {
                label: t('post.post.media_type'),
                prop: 'media_type',
                align: 'center',
                render: 'tag',
                custom: { image: 'success', video: 'warning' },
                replaceValue: { image: t('post.post.Image text'), video: t('post.post.Video') },
                operator: false,
                width: 90,
            },
            { label: t('post.post.images'), prop: 'images', align: 'center', render: 'images', operator: false, width: 130 },
            { label: t('post.post.video_cover'), prop: 'video_cover', align: 'center', render: 'image', operator: false, width: 100 },
            {
                label: t('post.post.audit_status'),
                prop: 'audit_status',
                align: 'center',
                render: 'tag',
                custom: { pending: 'info', pass: 'success', reject: 'danger' },
                replaceValue: {
                    pending: t('post.post.Pending'),
                    pass: t('post.post.Pass'),
                    reject: t('post.post.Reject'),
                },
                operator: false,
            },
            {
                label: t('post.post.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('post.post.Disable'), enable: t('post.post.Enable') },
            },
            { label: t('post.post.view_count'), prop: 'view_count', align: 'center', operator: '=', operatorPlaceholder: t('post.post.view_count'), width: 100 },
            { label: t('post.post.like_count'), prop: 'like_count', align: 'center', operator: '=', operatorPlaceholder: t('post.post.like_count'), width: 100 },
            { label: t('post.post.comment_count'), prop: 'comment_count', align: 'center', operator: '=', operatorPlaceholder: t('post.post.comment_count'), width: 100 },
            { label: t('post.post.collect_count'), prop: 'collect_count', align: 'center', operator: '=', operatorPlaceholder: t('post.post.collect_count'), width: 100 },
            { label: t('post.post.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('post.post.Operate'),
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
            media_type: 'image',
            audit_status: 'pending',
            status: 'enable',
            view_count: 0,
            like_count: 0,
            comment_count: 0,
            collect_count: 0,
        },
    }
)

provide('baTable', baTable)

const auditDialog = ref(false)
const auditLoading = ref(false)
const auditForm = ref({
    audit_status: 'pass',
    audit_remark: '',
})

const onAudit = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    auditDialog.value = true
}

const submitAudit = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    const ids = baTable.table.selection.map((item: any) => item.id)
    auditLoading.value = true
    audit(ids, auditForm.value.audit_status, auditForm.value.audit_remark)
        .then(() => {
            baTable.onTableHeaderAction('refresh', {})
            baTable.table.selection = []
            auditDialog.value = false
        })
        .finally(() => {
            auditLoading.value = false
        })
}

baTable.mount()
baTable.getData()
</script>

<style scoped lang="scss">
.table-header-operate {
    margin-left: 12px;
}
</style>
