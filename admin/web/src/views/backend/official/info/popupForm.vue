<template>
    <el-dialog
        class="ba-operate-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="['Edit'].includes(baTable.form.operate!)"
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
                    <el-form-item prop="company_name" :label="t('official.info.company_name')">
                        <el-input v-model="baTable.form.items!.company_name" :placeholder="t('official.info.Please input field', { field: t('official.info.company_name') })" />
                    </el-form-item>
                    <el-form-item prop="company_address" :label="t('official.info.company_address')">
                        <el-input
                            v-model="baTable.form.items!.company_address"
                            type="textarea"
                            :rows="2"
                            :placeholder="t('official.info.Please input field', { field: t('official.info.company_address') })"
                        />
                    </el-form-item>
                    <el-form-item prop="after_sale_email" :label="t('official.info.after_sale_email')">
                        <el-input v-model="baTable.form.items!.after_sale_email" :placeholder="t('official.info.Please input field', { field: t('official.info.after_sale_email') })" />
                    </el-form-item>
                    <el-form-item prop="recruit_email" :label="t('official.info.recruit_email')">
                        <el-input v-model="baTable.form.items!.recruit_email" :placeholder="t('official.info.Please input field', { field: t('official.info.recruit_email') })" />
                    </el-form-item>
                    <el-form-item prop="cooperate_email" :label="t('official.info.cooperate_email')">
                        <el-input v-model="baTable.form.items!.cooperate_email" :placeholder="t('official.info.Please input field', { field: t('official.info.cooperate_email') })" />
                    </el-form-item>
                    <el-form-item prop="record_number" :label="t('official.info.record_number')">
                        <el-input v-model="baTable.form.items!.record_number" :placeholder="t('official.info.Please input field', { field: t('official.info.record_number') })" />
                    </el-form-item>
                    <FormItem
                        prop="status"
                        :label="t('official.info.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('official.info.Disable'), enable: t('official.info.Enable') },
                        }"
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

defineOptions({ name: 'official/info/popupForm' })

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass
const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    status: [buildValidatorData({ name: 'required', title: t('official.info.status') })],
})
</script>
