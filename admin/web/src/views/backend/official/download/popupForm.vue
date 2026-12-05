<template>
    <el-dialog class="ba-operate-dialog" :close-on-click-modal="false" :destroy-on-close="true" :model-value="['Edit'].includes(baTable.form.operate!)" @close="baTable.toggleForm">
        <template #header>
            <div class="title" v-drag="['.ba-operate-dialog', '.el-dialog__header']" v-zoom="'.ba-operate-dialog'">{{ baTable.form.operate ? t(baTable.form.operate) : '' }}</div>
        </template>
        <el-scrollbar v-loading="baTable.form.loading" class="ba-table-form-scrollbar">
            <div class="ba-operate-form" :class="'ba-' + baTable.form.operate + '-form'" :style="config.layout.shrink ? '' : 'width: calc(100% - ' + baTable.form.labelWidth! / 2 + 'px)'">
                <el-form ref="formRef" :model="baTable.form.items" :label-position="config.layout.shrink ? 'top' : 'right'" :label-width="baTable.form.labelWidth + 'px'" :rules="rules" v-if="!baTable.form.loading">
                    <el-form-item prop="platform" :label="t('official.download.platform')">
                        <el-input v-model="baTable.form.items!.platform" disabled />
                    </el-form-item>
                    <el-form-item prop="url" :label="t('official.download.url')">
                        <el-input v-model="baTable.form.items!.url" :placeholder="t('official.download.Please input field', { field: t('official.download.url') })" />
                    </el-form-item>
                    <el-form-item prop="weigh" :label="t('official.download.weigh')">
                        <el-input-number v-model="baTable.form.items!.weigh" :min="0" />
                    </el-form-item>
                    <FormItem prop="status" :label="t('official.download.status')" v-model="baTable.form.items!.status" type="radio" :input-attr="{ border: true, content: { disable: t('official.download.Disable'), enable: t('official.download.Enable') } }" />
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

defineOptions({ name: 'official/download/popupForm' })

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass
const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    url: [buildValidatorData({ name: 'required', title: t('official.download.url') })],
    status: [buildValidatorData({ name: 'required', title: t('official.download.status') })],
})
</script>

