<template>
    <!-- 对话框表单 -->
    <el-dialog
        class="ba-operate-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="['Add', 'Edit'].includes(baTable.form.operate!)"
        @close="baTable.toggleForm"
        width="80%"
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
                    @keyup.enter="baTable.onSubmit(formRef)"
                    :model="baTable.form.items"
                    :label-position="config.layout.shrink ? 'top' : 'right'"
                    :label-width="baTable.form.labelWidth + 'px'"
                    :rules="rules"
                    v-if="!baTable.form.loading"
                >
                    <el-form-item prop="name" :label="t('vip.benefit.name')">
                        <el-input
                            v-model="baTable.form.items!.name"
                            type="string"
                            :placeholder="t('vip.benefit.Please input field', { field: t('vip.benefit.name') })"
                        ></el-input>
                    </el-form-item>
                    <FormItem prop="image" :label="t('vip.benefit.image')" type="image" v-model="baTable.form.items!.image" />
                    <el-form-item prop="description" :label="t('vip.benefit.description')">
                        <el-input
                            v-model="baTable.form.items!.description"
                            type="textarea"
                            :rows="4"
                            :placeholder="t('vip.benefit.Please input field', { field: t('vip.benefit.description') })"
                        ></el-input>
                    </el-form-item>
                    <el-form-item prop="weigh" :label="t('vip.benefit.weigh')">
                        <el-input-number v-model="baTable.form.items!.weigh" :min="0" />
                    </el-form-item>
                    <FormItem
                        prop="status"
                        :label="t('vip.benefit.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('vip.benefit.Disable'), enable: t('vip.benefit.Enable') },
                        }"
                    />
                </el-form>
            </div>
        </el-scrollbar>
        <template #footer>
            <div>
                <el-button @click="baTable.toggleForm('')">{{ t('Cancel') }}</el-button>
                <el-button v-blur :loading="baTable.form.submitLoading" @click="baTable.onSubmit(formRef)" type="primary">
                    {{ t('Save') }}
                </el-button>
            </div>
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

defineOptions({
    name: 'vip/benefit/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    name: [
        buildValidatorData({ name: 'required', title: t('vip.benefit.name') }),
        { max: 50, message: t('vip.benefit.name') + '长度不能超过50个字符', trigger: 'blur' },
    ],
    image: [buildValidatorData({ name: 'required', title: t('vip.benefit.image') })],
    description: [{ max: 500, message: t('vip.benefit.description') + '长度不能超过500个字符', trigger: 'blur' }],
    weigh: [buildValidatorData({ name: 'integer', title: t('vip.benefit.weigh') })],
    status: [buildValidatorData({ name: 'required', title: t('vip.benefit.status') })],
})
</script>

<style scoped lang="scss"></style>
