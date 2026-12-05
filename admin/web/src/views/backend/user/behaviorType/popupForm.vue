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
                    <el-form-item prop="name" :label="t('user.behaviorType.name')">
                        <el-input
                            v-model="baTable.form.items!.name"
                            type="string"
                            :placeholder="t('user.behaviorType.Please input field', { field: t('user.behaviorType.name') })"
                        ></el-input>
                    </el-form-item>
                    <el-form-item prop="module" :label="t('user.behaviorType.module')">
                        <el-select v-model="baTable.form.items!.module" :placeholder="t('user.behaviorType.Please select field', { field: t('user.behaviorType.module') })">
                            <el-option label="论坛" value="forum" />
                            <el-option label="陪玩" value="play" />
                            <el-option label="玩法专区" value="game_zone" />
                            <el-option label="通用" value="common" />
                        </el-select>
                    </el-form-item>
                    <el-form-item prop="is_core" :label="t('user.behaviorType.is_core')">
                        <el-radio-group v-model="baTable.form.items!.is_core">
                            <el-radio :label="1">是（核心行为×2倍数）</el-radio>
                            <el-radio :label="0">否</el-radio>
                        </el-radio-group>
                        <div class="form-item-tip">核心行为触发时，次数和权重自动×2</div>
                    </el-form-item>
                    <FormItem
                        prop="status"
                        :label="t('user.behaviorType.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('user.behaviorType.Disable'), enable: t('user.behaviorType.Enable') },
                        }"
                    />
                </el-form>
            </div>
        </el-scrollbar>
        <template #footer>
            <div :style="'width: calc(100% - ' + baTable.form.labelWidth! / 1.8 + 'px)'">
                <el-button @click="baTable.toggleForm('')">{{ t('user.behaviorType.Cancel') }}</el-button>
                <el-button v-blur :loading="baTable.form.submitLoading" @click="baTable.onSubmit(formRef)" type="primary">
                    {{ baTable.form.operateIds && baTable.form.operateIds.length > 1 ? t('Save and edit next item') : t('user.behaviorType.Save') }}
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
import FormItem from '/@/components/formItem/index.vue'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'

const config = useConfig()
const formRef = useTemplateRef('formRef')
const baTable = inject('baTable') as baTableClass

const { t } = useI18n()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    name: [buildValidatorData({ name: 'required', title: t('user.behaviorType.name') })],
    module: [buildValidatorData({ name: 'required', title: t('user.behaviorType.module') })],
    is_core: [buildValidatorData({ name: 'required', title: t('user.behaviorType.is_core') })],
    status: [buildValidatorData({ name: 'required', title: t('user.behaviorType.status') })],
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
