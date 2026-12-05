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
                    :model="baTable.form.items"
                    :label-position="config.layout.shrink ? 'top' : 'right'"
                    :label-width="baTable.form.labelWidth + 'px'"
                    :rules="rules"
                    v-if="!baTable.form.loading"
                >
                    <el-form-item prop="name" :label="t('coupon.coupon.name')">
                        <el-input
                            v-model="baTable.form.items!.name"
                            type="string"
                            :placeholder="t('coupon.coupon.Please input field', { field: t('coupon.coupon.name') })"
                        ></el-input>
                    </el-form-item>
                    <FormItem
                        prop="type"
                        :label="t('coupon.coupon.type')"
                        v-model="baTable.form.items!.type"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { full_reduce: t('coupon.coupon.Full reduce'), no_threshold: t('coupon.coupon.No threshold') },
                        }"
                    />
                    <el-form-item prop="condition_amount" :label="t('coupon.coupon.condition_amount')">
                        <el-input-number v-model="baTable.form.items!.condition_amount" :min="0" :precision="2" :step="0.01" />
                    </el-form-item>
                    <el-form-item prop="deduct_amount" :label="t('coupon.coupon.deduct_amount')">
                        <el-input-number v-model="baTable.form.items!.deduct_amount" :min="0" :precision="2" :step="0.01" />
                    </el-form-item>
                    <FormItem
                        prop="validity_mode"
                        :label="t('coupon.coupon.validity_mode')"
                        v-model="baTable.form.items!.validity_mode"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: {
                                fixed_range: t('coupon.coupon.Validity fixed range'),
                                natural_day: t('coupon.coupon.Validity natural day'),
                            },
                        }"
                    />
                    <el-form-item
                        v-if="baTable.form.items!.validity_mode === 'fixed_range'"
                        prop="valid_start_time"
                        :label="t('coupon.coupon.valid_start_time')"
                    >
                        <el-date-picker
                            v-model="baTable.form.items!.valid_start_time"
                            type="datetime"
                            value-format="X"
                            :placeholder="t('coupon.coupon.Please select field', { field: t('coupon.coupon.valid_start_time') })"
                        />
                    </el-form-item>
                    <el-form-item
                        v-if="baTable.form.items!.validity_mode === 'fixed_range'"
                        prop="valid_end_time"
                        :label="t('coupon.coupon.valid_end_time')"
                    >
                        <el-date-picker
                            v-model="baTable.form.items!.valid_end_time"
                            type="datetime"
                            value-format="X"
                            :placeholder="t('coupon.coupon.Please select field', { field: t('coupon.coupon.valid_end_time') })"
                        />
                    </el-form-item>
                    <el-form-item
                        v-if="baTable.form.items!.validity_mode === 'natural_day'"
                        prop="valid_natural_days"
                        :label="t('coupon.coupon.valid_natural_days')"
                    >
                        <el-input-number v-model="baTable.form.items!.valid_natural_days" :min="1" :step="1" />
                    </el-form-item>
                    <el-form-item prop="remark" :label="t('coupon.coupon.remark')">
                        <el-input v-model="baTable.form.items!.remark" type="textarea" :rows="3" />
                    </el-form-item>
                    <el-form-item prop="weigh" :label="t('coupon.coupon.weigh')">
                        <el-input-number v-model="baTable.form.items!.weigh" :min="0" />
                    </el-form-item>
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
    name: 'coupon/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    name: [buildValidatorData({ name: 'required', title: t('coupon.coupon.name') })],
    type: [buildValidatorData({ name: 'required', title: t('coupon.coupon.type') })],
    deduct_amount: [buildValidatorData({ name: 'required', title: t('coupon.coupon.deduct_amount') })],
    validity_mode: [buildValidatorData({ name: 'required', title: t('coupon.coupon.validity_mode') })],
})
</script>

<style scoped lang="scss"></style>
