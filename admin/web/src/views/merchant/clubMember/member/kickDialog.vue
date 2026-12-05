<template>
    <el-dialog
        v-model="visible"
        :title="t('clubMember.member.Kick')"
        width="500px"
        :close-on-click-modal="false"
        @close="onClose"
    >
        <el-form ref="formRef" :model="form" label-width="100px">
            <el-form-item :label="t('clubMember.member.leave_reason')" prop="leave_reason">
                <el-input
                    v-model="form.leave_reason"
                    type="textarea"
                    :rows="4"
                    :placeholder="t('clubMember.member.Please input kick reason')"
                />
            </el-form-item>
        </el-form>
        <template #footer>
            <el-button @click="onClose">{{ t('Cancel') }}</el-button>
            <el-button type="danger" :loading="loading" @click="onSubmit">{{ t('clubMember.member.Confirm kick') }}</el-button>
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
    leave_reason: '',
})

const visible = computed(() => baTable.form.operate === 'kick')

watch(
    () => baTable.form.items,
    (val) => {
        if (val) {
            form.value.leave_reason = val.leave_reason || ''
        }
    },
    { immediate: true }
)

const onClose = () => {
    baTable.toggleForm('')
    form.value.leave_reason = ''
}

const onSubmit = async () => {
    loading.value = true
    try {
        await baTable.api.postData('kick', {
            ids: baTable.form.items?.id?.toString(),
            leave_reason: form.value.leave_reason || '俱乐部踢出',
        })
        baTable.onTableHeaderAction('refresh', {})
        onClose()
    } finally {
        loading.value = false
    }
}
</script>
