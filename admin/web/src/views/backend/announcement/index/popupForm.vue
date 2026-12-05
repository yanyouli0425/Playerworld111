<template>
    <div>
        <el-dialog
            class="ba-operate-dialog"
            :close-on-click-modal="false"
            :model-value="['Add', 'Edit'].includes(baTable.form.operate!)"
            @close="baTable.toggleForm"
            :destroy-on-close="true"
            width="60%"
        >
            <template #header>
                <div class="title" v-drag="['.ba-operate-dialog', '.el-dialog__header']" v-zoom="'.ba-operate-dialog'">
                    {{ baTable.form.operate ? t(baTable.form.operate) : '' }}
                </div>
            </template>
            <el-scrollbar v-loading="baTable.form.loading" class="ba-table-form-scrollbar">
                <div
                    class="ba-operate-form"
                    :class="'ba-' + baTable.form.operate + '-form'"
                    :style="'width: calc(100% - ' + baTable.form.labelWidth! / 2 + 'px)'"
                >
                    <el-form
                        v-if="!baTable.form.loading"
                        ref="formRef"
                        :model="baTable.form.items"
                        :label-position="config.layout.shrink ? 'top' : 'right'"
                        :label-width="baTable.form.labelWidth + 'px'"
                        :rules="rules"
                    >
                        <FormItem
                            :label="t('announcement.index.cover')"
                            type="image"
                            v-model="baTable.form.items!.cover"
                            prop="cover"
                        />
                        <FormItem
                            :label="t('announcement.index.title')"
                            type="string"
                            v-model="baTable.form.items!.title"
                            prop="title"
                            :placeholder="t('Please input field', { field: t('announcement.index.title') })"
                        />
                        <FormItem
                            :label="t('announcement.index.publish_time')"
                            type="datetime"
                            v-model="baTable.form.items!.publish_time"
                            prop="publish_time"
                            :placeholder="t('Please select field', { field: t('announcement.index.publish_time') })"
                        />
                        <FormItem
                            :label="t('announcement.index.detail')"
                            type="editor"
                            v-model="baTable.form.items!.detail"
                            prop="detail"
                        />
                        <FormItem
                            :label="t('State')"
                            type="radio"
                            v-model="baTable.form.items!.status"
                            prop="status"
                            :data="{ content: { enable: t('Enable'), disable: t('Disable') } }"
                        />
                        <FormItem :label="t('Weigh')" type="number" v-model="baTable.form.items!.weigh" prop="weigh" />
                    </el-form>
                </div>
            </el-scrollbar>
            <template #footer>
                <div :style="'width: calc(100% - ' + baTable.form.labelWidth! / 1.8 + 'px)'">
                    <el-button @click="baTable.toggleForm('')">{{ t('Cancel') }}</el-button>
                    <el-button v-blur :loading="baTable.form.submitLoading" @click="baTable.onSubmit(formRef)" type="primary">
                        {{ baTable.form.operateIds && baTable.form.operateIds.length > 1 ? t('Save and edit next item') : t('Save') }}
                    </el-button>
                </div>
            </template>
        </el-dialog>
    </div>
</template>

<script setup lang="ts">
import { ref, inject } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import FormItem from '/@/components/formItem/index.vue'
import type { FormInstance, FormRules } from 'element-plus'
import { useConfig } from '/@/stores/config'

const config = useConfig()
const formRef = ref<FormInstance>()
const baTable = inject('baTable') as baTableClass
const { t } = useI18n()

const rules = ref<FormRules>({
    title: [{ required: true, message: t('Please input field', { field: t('announcement.index.title') }), trigger: 'blur' }],
    cover: [{ required: true, message: t('Please select field', { field: t('announcement.index.cover') }), trigger: 'change' }],
    publish_time: [{ required: true, message: t('Please select field', { field: t('announcement.index.publish_time') }), trigger: 'change' }],
})
</script>

<style scoped lang="scss"></style>
