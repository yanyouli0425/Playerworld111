<template>
    <el-dialog
        v-model="visible"
        :title="t('accompany.clubMember.Audit reject')"
        width="500px"
        :close-on-click-modal="false"
        @close="onClose"
    >
        <el-form ref="formRef" :model="form" label-width="100px">
            <el-form-item :label="t('accompany.clubMember.audit_remark')" prop="audit_remark">
                <el-input
                    v-model="form.audit_remark"
                    type="textarea"
                    :rows="4"
                    :placeholder="t('accompany.clubMember.Please input reject reason')"
                />
            </el-form-item>
        </el-form>
        <template #footer>
            <el-button @click="onClose">{{ t('Cancel') }}</el-button>
            <el-button type="primary" :loading="loading" @click="onSubmit">{{ t('Confirm') }}</el-button>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { ref, inject, watch, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'

const { t } = useI18n()
const baTable = inject('baTable') as baTableClass

const formRef = ref()
const loading = ref(false)
const form = ref({
    audit_remark: '',
})

const visible = computed(() => baTable.form.operate === 'auditReject')

watch(
    () => baTable.form.items,
    (val) => {
        if (val) {
            form.value.audit_remark = val.audit_remark || ''
        }
    },
    { immediate: true }
)

const onClose = () => {
    baTable.toggleForm('')
    form.value.audit_remark = ''
}

const onSubmit = async () => {
    loading.value = true
    try {
        const ids = baTable.form.items?.ids || baTable.form.items?.id
        await baTable.api.postData('auditReject', {
            ids: Array.isArray(ids) ? ids.join(',') : ids.toString(),
            audit_remark: form.value.audit_remark,
        })
        baTable.onTableHeaderAction('refresh', {})
        onClose()
    } finally {
        loading.value = false
    }
}
</script>
