<template>
    <el-dialog
        class="ba-operate-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="['Add', 'Edit'].includes(baTable.form.operate!)"
        @close="baTable.toggleForm"
        width="720px"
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
                :style="config.layout.shrink ? '' : 'width: calc(100% - ' + baTable.form.labelWidth! / 2 + 'px)'"
            >
                <el-form
                    ref="formRef"
                    :model="baTable.form.items"
                    :label-position="config.layout.shrink ? 'top' : 'right'"
                    :label-width="baTable.form.labelWidth + 'px'"
                    :rules="rules"
                    v-if="!baTable.form.loading"
                >
                    <el-alert
                        v-if="baTable.form.items!.owner_type === 'platform'"
                        type="info"
                        :closable="false"
                        :title="t('customerService.chatAssistant.platform')"
                    />
                    <FormItem
                        v-if="baTable.form.items!.owner_type === 'merchant'"
                        prop="owner_id"
                        :label="t('customerService.chatAssistant.clubName')"
                        type="remoteSelect"
                        v-model="baTable.form.items!.owner_id"
                        :input-attr="{
                            pk: 'id',
                            field: 'club_name',
                            remoteUrl: '/admin/merchant.Club/index',
                        }"
                        :placeholder="t('customerService.chatAssistant.Owner id hint')"
                    />
                    <el-form-item prop="question" :label="t('customerService.chatAssistant.question')">
                        <el-input
                            v-model="baTable.form.items!.question"
                            maxlength="200"
                            show-word-limit
                            :placeholder="t('Please input field', { field: t('customerService.chatAssistant.question') })"
                        />
                    </el-form-item>
                    <el-form-item prop="answer" :label="t('customerService.chatAssistant.answer')">
                        <el-input
                            v-model="baTable.form.items!.answer"
                            type="textarea"
                            :rows="6"
                            :placeholder="t('Please input field', { field: t('customerService.chatAssistant.answer') })"
                        />
                    </el-form-item>
                    <el-form-item prop="weigh" :label="t('Weigh')">
                        <el-input-number v-model="baTable.form.items!.weigh" :min="0" :max="9999" />
                    </el-form-item>
                    <FormItem
                        v-if="baTable.form.items!.owner_type === 'platform'"
                        :label="t('State')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { enable: t('Enable'), disable: t('Disable') },
                        }"
                    />
                    <template v-if="baTable.form.items!.owner_type === 'merchant'">
                        <el-divider content-position="left">{{ t('customerService.chatAssistant.Audit status') }}</el-divider>
                        <FormItem
                            :label="t('customerService.chatAssistant.Audit status')"
                            v-model="baTable.form.items!.audit_status"
                            type="radio"
                            :input-attr="{
                                border: true,
                                content: {
                                    pending: t('customerService.chatAssistant.pending'),
                                    pass: t('customerService.chatAssistant.pass'),
                                    reject: t('customerService.chatAssistant.reject'),
                                },
                            }"
                        />
                        <el-form-item :label="t('customerService.chatAssistant.Audit remark')">
                            <el-input v-model="baTable.form.items!.audit_remark" type="textarea" :rows="2" maxlength="255" show-word-limit />
                        </el-form-item>
                    </template>
                    <el-alert
                        v-if="baTable.form.items!.owner_type === 'merchant'"
                        type="info"
                        :closable="false"
                        :title="t('customerService.chatAssistant.After merchant submit')"
                    />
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
</template>

<script setup lang="ts">
import { reactive, inject } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import { useConfig } from '/@/stores/config'
import { useTemplateRef } from 'vue'
import type { FormItemRule } from 'element-plus'
import FormItem from '/@/components/formItem/index.vue'
import { buildValidatorData } from '/@/utils/validate'

const config = useConfig()
const formRef = useTemplateRef('formRef')
const baTable = inject('baTable') as baTableClass

const { t } = useI18n()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    question: [buildValidatorData({ name: 'required', title: t('customerService.chatAssistant.question') })],
    answer: [buildValidatorData({ name: 'required', title: t('customerService.chatAssistant.answer') })],
    owner_id: [
        {
            validator: (_r, v, cb) => {
                const ot = baTable.form.items?.owner_type
                if (ot === 'merchant' && (!v || Number(v) <= 0)) {
                    cb(new Error(t('Please select field', { field: t('customerService.chatAssistant.clubName') })))
                } else {
                    cb()
                }
            },
            trigger: 'change',
        },
    ],
})

</script>
