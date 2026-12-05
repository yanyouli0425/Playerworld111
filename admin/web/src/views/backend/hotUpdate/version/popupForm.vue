<template>
    <el-dialog class="ba-operate-dialog" :close-on-click-modal="false" :destroy-on-close="true" :model-value="['Add', 'Edit'].includes(baTable.form.operate!)" @close="baTable.toggleForm">
        <template #header>
            <div class="title" v-drag="['.ba-operate-dialog', '.el-dialog__header']" v-zoom="'.ba-operate-dialog'">{{ baTable.form.operate ? t(baTable.form.operate) : '' }}</div>
        </template>
        <el-scrollbar v-loading="baTable.form.loading" class="ba-table-form-scrollbar">
            <div class="ba-operate-form" :class="'ba-' + baTable.form.operate + '-form'" :style="config.layout.shrink ? '' : 'width: calc(100% - ' + baTable.form.labelWidth! / 2 + 'px)'">
                <el-form ref="formRef" :model="baTable.form.items" :label-position="config.layout.shrink ? 'top' : 'right'" :label-width="baTable.form.labelWidth + 'px'" :rules="rules" v-if="!baTable.form.loading">
                    <el-form-item prop="version" :label="t('hotUpdate.version.version')">
                        <el-input v-model="baTable.form.items!.version" :placeholder="t('hotUpdate.version.Please input field', { field: t('hotUpdate.version.version') })" />
                    </el-form-item>
                    <FormItem prop="wgt_file" :label="t('hotUpdate.version.wgt_file')" v-model="baTable.form.items!.wgt_file" type="file" :input-attr="{ accept: '.wgt,application/octet-stream' }" />
                    <el-form-item prop="publish_time" :label="t('hotUpdate.version.publish_time')">
                        <el-date-picker
                            v-model="baTable.form.items!.publish_time"
                            type="datetime"
                            value-format="YYYY-MM-DD HH:mm:ss"
                            :placeholder="t('hotUpdate.version.Please select field', { field: t('hotUpdate.version.publish_time') })"
                        />
                    </el-form-item>
                    <el-form-item prop="update_desc" :label="t('hotUpdate.version.update_desc')">
                        <el-input
                            v-model="baTable.form.items!.update_desc"
                            type="textarea"
                            :rows="5"
                            maxlength="2000"
                            show-word-limit
                            :placeholder="t('hotUpdate.version.Please input field', { field: t('hotUpdate.version.update_desc') })"
                        />
                    </el-form-item>
                    <FormItem
                        prop="is_force"
                        :label="t('hotUpdate.version.is_force')"
                        v-model="baTable.form.items!.is_force"
                        type="radio"
                        :input-attr="{ border: true, content: { 0: t('hotUpdate.version.No'), 1: t('hotUpdate.version.Yes') } }"
                    />
                    <FormItem
                        prop="is_latest"
                        :label="t('hotUpdate.version.is_latest')"
                        v-model="baTable.form.items!.is_latest"
                        type="radio"
                        :input-attr="{ border: true, content: { 0: t('hotUpdate.version.No'), 1: t('hotUpdate.version.Yes') } }"
                    />
                    <FormItem
                        prop="status"
                        :label="t('hotUpdate.version.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{ border: true, content: { disable: t('hotUpdate.version.Disable'), enable: t('hotUpdate.version.Enable') } }"
                    />
                </el-form>
            </div>
        </el-scrollbar>
        <template #footer>
            <el-button @click="baTable.toggleForm('')">{{ t('Cancel') }}</el-button>
            <el-button v-blur :loading="baTable.form.submitLoading" @click="baTable.onSubmit(formRef)" type="primary">{{ t('Save') }}</el-button>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { inject, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import FormItem from '/@/components/formItem/index.vue'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'

defineOptions({ name: 'hotUpdate/version/popupForm' })

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass
const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    version: [buildValidatorData({ name: 'required', title: t('hotUpdate.version.version') })],
    wgt_file: [buildValidatorData({ name: 'required', title: t('hotUpdate.version.wgt_file') })],
    is_force: [buildValidatorData({ name: 'required', title: t('hotUpdate.version.is_force') })],
    is_latest: [buildValidatorData({ name: 'required', title: t('hotUpdate.version.is_latest') })],
    status: [buildValidatorData({ name: 'required', title: t('hotUpdate.version.status') })],
})
</script>

