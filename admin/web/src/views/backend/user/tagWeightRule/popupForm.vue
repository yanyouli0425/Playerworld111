<template>
    <!-- 对话框表单 -->
    <el-dialog
        class="ba-operate-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="['Add', 'Edit'].includes(baTable.form.operate!)"
        @close="baTable.toggleForm"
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
                    <el-form-item prop="time_decay_rate" :label="t('user.tagWeightRule.time_decay_rate')">
                        <el-input-number v-model="baTable.form.items!.time_decay_rate" :min="0.8" :max="1" :step="0.01" :precision="2" />
                        <div class="form-item-tip">日衰减率，范围0.8-1，数值越小衰减越快</div>
                    </el-form-item>
                    <el-form-item prop="max_total_weight" :label="t('user.tagWeightRule.max_total_weight')">
                        <el-input-number v-model="baTable.form.items!.max_total_weight" :min="1" />
                        <div class="form-item-tip">单标签权重上限，超过该值将不再累计</div>
                    </el-form-item>
                    <el-form-item prop="min_effect_count" :label="t('user.tagWeightRule.min_effect_count')">
                        <el-input-number v-model="baTable.form.items!.min_effect_count" :min="0" />
                        <div class="form-item-tip">标签有效最小次数，低于此次数不参与匹配</div>
                    </el-form-item>
                    <el-form-item prop="min_effect_weight" :label="t('user.tagWeightRule.min_effect_weight')">
                        <el-input-number v-model="baTable.form.items!.min_effect_weight" :min="0" />
                        <div class="form-item-tip">标签有效最小权重，低于此权重不参与匹配</div>
                    </el-form-item>
                </el-form>
            </div>
        </el-scrollbar>
        <template #footer>
            <div :style="'width: calc(100% - ' + baTable.form.labelWidth! / 1.8 + 'px)'">
                <el-button @click="baTable.toggleForm('')">{{ t('user.tagWeightRule.Cancel') }}</el-button>
                <el-button v-blur :loading="baTable.form.submitLoading" @click="baTable.onSubmit(formRef)" type="primary">
                    {{ t('user.tagWeightRule.Save') }}
                </el-button>
            </div>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { reactive, inject, useTemplateRef } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'

const config = useConfig()
const formRef = useTemplateRef('formRef')
const baTable = inject('baTable') as baTableClass

const { t } = useI18n()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    time_decay_rate: [buildValidatorData({ name: 'required', title: t('user.tagWeightRule.time_decay_rate') })],
    max_total_weight: [buildValidatorData({ name: 'required', title: t('user.tagWeightRule.max_total_weight') })],
    min_effect_count: [buildValidatorData({ name: 'required', title: t('user.tagWeightRule.min_effect_count') })],
    min_effect_weight: [buildValidatorData({ name: 'required', title: t('user.tagWeightRule.min_effect_weight') })],
})
</script>

<style scoped lang="scss">
.form-item-tip {
    font-size: 12px;
    color: var(--el-text-color-secondary);
    margin-top: 4px;
    line-height: 1.5;
}
</style>
