<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <!-- 表格顶部菜单 -->
        <TableHeader
            :buttons="['refresh', 'delete', 'comSearch', 'quickSearch', 'columnDisplay']"
            :quick-search-placeholder="t('Quick search placeholder', { fields: t('post.comment.content') })"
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
                    <span class="table-header-operate-text">{{ t('post.comment.Batch audit') }}</span>
                </el-button>
            </div>
        </TableHeader>

        <!-- 表格 -->
        <Table />

        <!-- 审核对话框 -->
        <el-dialog v-model="auditDialog" title="审核评论" width="500px">
            <el-form :model="auditForm" label-width="100px">
                <el-form-item label="审核状态" required>
                    <el-radio-group v-model="auditForm.audit_status">
                        <el-radio label="pass">{{ t('post.comment.Pass') }}</el-radio>
                        <el-radio label="reject">{{ t('post.comment.Reject') }}</el-radio>
                    </el-radio-group>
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
import Table from '/@/components/table/index.vue'
import TableHeader from '/@/components/table/header/index.vue'
import { defaultOptButtons } from '/@/components/table'
import { baTableApi } from '/@/api/common'
import { useI18n } from 'vue-i18n'
import { url, audit } from '/@/api/backend/post/comment'
import Icon from '/@/components/icon/index.vue'

defineOptions({
    name: 'post/comment',
})

const { t } = useI18n()

const optButtons = defaultOptButtons(['delete'])

const baTable = new baTableClass(
    new baTableApi(url()),
    {
        column: [
            { type: 'selection', align: 'center', operator: false },
            { label: t('post.comment.Id'), prop: 'id', align: 'center', operator: '=', operatorPlaceholder: t('post.comment.Id'), width: 70 },
            { label: t('post.comment.Post'), prop: 'post.title', align: 'center', operator: 'LIKE', operatorPlaceholder: t('post.comment.Fuzzy query'), width: 200, showOverflowTooltip: true },
            { label: t('post.comment.Commenter'), prop: 'user.nickname', align: 'center', operator: 'LIKE', operatorPlaceholder: t('post.comment.Fuzzy query'), width: 120 },
            { label: t('post.comment.User avatar'), prop: 'user.avatar', align: 'center', render: 'image', operator: false, width: 80 },
            { label: t('post.comment.pid'), prop: 'pid', align: 'center', operator: '=', operatorPlaceholder: t('post.comment.pid'), width: 80 },
            { label: t('post.comment.content'), prop: 'content', align: 'center', operator: 'LIKE', operatorPlaceholder: t('post.comment.Fuzzy query'), width: 300, showOverflowTooltip: true },
            {
                label: t('post.comment.audit_status'),
                prop: 'audit_status',
                align: 'center',
                render: 'tag',
                custom: { pending: 'warning', pass: 'success', reject: 'danger' },
                replaceValue: {
                    pending: t('post.comment.Pending'),
                    pass: t('post.comment.Pass'),
                    reject: t('post.comment.Reject'),
                },
                operator: '=',
                operatorPlaceholder: t('post.comment.audit_status'),
            },
            {
                label: t('post.comment.status'),
                prop: 'status',
                align: 'center',
                render: 'tag',
                custom: { disable: 'danger', enable: 'success' },
                replaceValue: { disable: t('post.comment.Disable'), enable: t('post.comment.Enable') },
            },
            { label: t('post.comment.Create time'), prop: 'create_time', align: 'center', render: 'datetime', sortable: 'custom', operator: 'RANGE', width: 160 },
            {
                label: t('post.comment.Operate'),
                align: 'center',
                width: '150',
                render: 'buttons',
                buttons: optButtons,
                operator: false,
            },
        ],
        dblClickNotEditColumn: [undefined],
    }
)

const auditDialog = ref(false)
const auditLoading = ref(false)
const auditForm = ref({
    audit_status: 'pass',
})

const onAudit = () => {
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    auditForm.value = {
        audit_status: 'pass',
    }
    auditDialog.value = true
}

const submitAudit = () => {
    if (!auditForm.value.audit_status) {
        return
    }
    if (!baTable.table.selection || baTable.table.selection.length === 0) {
        return
    }
    auditLoading.value = true
    audit(
        baTable.table.selection.map((item: any) => item.id),
        auditForm.value.audit_status
    )
        .then(() => {
            baTable.onTableHeaderAction('refresh', {})
            baTable.table.selection = []
            auditDialog.value = false
        })
        .finally(() => {
            auditLoading.value = false
        })
}

provide('baTable', baTable)

baTable.mount()
baTable.getData()
</script>

<style scoped lang="scss">
.table-header-operate {
    margin-left: 12px;
}
</style>
