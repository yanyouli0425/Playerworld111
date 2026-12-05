<template>
    <el-dialog class="ba-operate-dialog" :close-on-click-modal="false" :destroy-on-close="true" :model-value="['Add', 'Edit'].includes(baTable.form.operate!)" @close="baTable.toggleForm" width="80%">
        <template #header>
            <div class="title" v-drag="['.ba-operate-dialog', '.el-dialog__header']" v-zoom="'.ba-operate-dialog'">{{ baTable.form.operate ? t(baTable.form.operate) : '' }}</div>
        </template>
        <el-scrollbar v-loading="baTable.form.loading" class="ba-table-form-scrollbar">
            <div class="ba-operate-form" :class="'ba-' + baTable.form.operate + '-form'" :style="config.layout.shrink ? '' : 'width: calc(100% - ' + baTable.form.labelWidth! / 2 + 'px)'">
                <el-form ref="formRef" :model="baTable.form.items" :label-position="config.layout.shrink ? 'top' : 'right'" :label-width="baTable.form.labelWidth + 'px'" :rules="rules" v-if="!baTable.form.loading">
                    <el-form-item prop="title" :label="t('official.activity.title')">
                        <el-input v-model="baTable.form.items!.title" :placeholder="t('official.activity.Please input field', { field: t('official.activity.title') })" />
                    </el-form-item>
                    <FormItem prop="image" :label="t('official.activity.image')" type="image" v-model="baTable.form.items!.image" />
                    <el-form-item prop="start_time" :label="t('official.activity.start_time')">
                        <el-date-picker v-model="baTable.form.items!.start_time" type="datetime" value-format="X" :placeholder="t('official.activity.Please select field', { field: t('official.activity.start_time') })" />
                    </el-form-item>
                    <el-form-item prop="end_time" :label="t('official.activity.end_time')">
                        <el-date-picker v-model="baTable.form.items!.end_time" type="datetime" value-format="X" :placeholder="t('official.activity.Please select field', { field: t('official.activity.end_time') })" />
                    </el-form-item>
                    <FormItem prop="content" :label="t('official.activity.content')" type="editor" v-model="baTable.form.items!.content" />
                    <el-form-item prop="weigh" :label="t('official.activity.weigh')">
                        <el-input-number v-model="baTable.form.items!.weigh" :min="0" />
                    </el-form-item>
                    <FormItem prop="status" :label="t('official.activity.status')" v-model="baTable.form.items!.status" type="radio" :input-attr="{ border: true, content: { disable: t('official.activity.Disable'), enable: t('official.activity.Enable') } }" />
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

defineOptions({ name: 'official/activity/popupForm' })

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass
const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    title: [buildValidatorData({ name: 'required', title: t('official.activity.title') })],
    image: [buildValidatorData({ name: 'required', title: t('official.activity.image') })],
    start_time: [buildValidatorData({ name: 'required', title: t('official.activity.start_time') })],
    end_time: [buildValidatorData({ name: 'required', title: t('official.activity.end_time') })],
    content: [buildValidatorData({ name: 'required', title: t('official.activity.content') })],
    status: [buildValidatorData({ name: 'required', title: t('official.activity.status') })],
})
</script>

