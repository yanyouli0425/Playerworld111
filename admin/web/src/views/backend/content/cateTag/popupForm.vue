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
                    <el-form-item prop="content_type" :label="t('content.cateTag.content_type')">
                        <el-select
                            v-model="baTable.form.items!.content_type"
                            :placeholder="t('content.cateTag.Please select field', { field: t('content.cateTag.content_type') })"
                        >
                            <el-option label="帖子" :value="1" />
                            <el-option label="陪玩" :value="2" />
                            <el-option label="玩法专区" :value="3" />
                        </el-select>
                    </el-form-item>
                    <!-- 内容分类ID：根据内容类型切换不同的远程下拉 -->
                    <FormItem
                        v-if="baTable.form.items!.content_type === 1"
                        type="remoteSelect"
                        :label="t('content.cateTag.content_cate_id')"
                        v-model="baTable.form.items!.content_cate_id"
                        prop="content_cate_id"
                        :placeholder="t('content.cateTag.Please select field', { field: t('content.cateTag.content_cate_id') })"
                        :input-attr="{
                            pk: 'id',
                            field: 'name',
                            remoteUrl: '/admin/game.Category/index',
                            params: { search: [{ field: 'status', val: 'enable', operator: 'eq' }] },
                            valueOnClear: 0,
                        }"
                        :attr="{
                            blockHelp: '不选择分类时可清空为默认配置（该类型全局生效）',
                        }"
                    />
                    <FormItem
                        v-else-if="baTable.form.items!.content_type === 2"
                        type="remoteSelect"
                        :label="t('content.cateTag.content_cate_id')"
                        v-model="baTable.form.items!.content_cate_id"
                        prop="content_cate_id"
                        :placeholder="t('content.cateTag.Please select field', { field: t('content.cateTag.content_cate_id') })"
                        :input-attr="{
                            pk: 'id',
                            field: 'name',
                            remoteUrl: '/admin/accompany.type/index',
                            params: { search: [{ field: 'status', val: 'enable', operator: 'eq' }] },
                            valueOnClear: 0,
                        }"
                        :attr="{
                            blockHelp: '清空则为默认配置（该类型全局生效），选择具体陪玩类型则仅对该类型生效',
                        }"
                    />
                    <FormItem
                        v-else-if="baTable.form.items!.content_type === 3"
                        type="remoteSelect"
                        :label="t('content.cateTag.content_cate_id')"
                        v-model="baTable.form.items!.content_cate_id"
                        prop="content_cate_id"
                        :placeholder="t('content.cateTag.Please select field', { field: t('content.cateTag.content_cate_id') })"
                        :input-attr="{
                            pk: 'id',
                            field: 'name',
                            remoteUrl: '/admin/gameZone.Category/index',
                            params: { search: [{ field: 'status', val: 'enable', operator: 'eq' }] },
                            valueOnClear: 0,
                        }"
                        :attr="{
                            blockHelp: '清空则为默认配置（该类型全局生效），选择具体玩法专区分类则仅对该分类生效',
                        }"
                    />
                    <FormItem
                        type="remoteSelect"
                        :label="t('content.cateTag.tag_id')"
                        v-model="baTable.form.items!.tag_id"
                        prop="tag_id"
                        :placeholder="t('content.cateTag.Please select field', { field: t('content.cateTag.tag_id') })"
                        :input-attr="{
                            params: { search: [{ field: 'status', val: 'enable', operator: 'eq' }] },
                            field: 'name',
                            remoteUrl: '/admin/user.tag.Tag/index',
                        }"
                    />
                    <el-form-item prop="match_weight" :label="t('content.cateTag.match_weight')">
                        <el-input-number v-model="baTable.form.items!.match_weight" :min="1" :max="5" />
                        <div class="form-item-tip">匹配权重，范围1-5，数值越大优先级越高</div>
                    </el-form-item>
                    <FormItem
                        prop="status"
                        :label="t('content.cateTag.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('content.cateTag.Disable'), enable: t('content.cateTag.Enable') },
                        }"
                    />
                </el-form>
            </div>
        </el-scrollbar>
        <template #footer>
            <div :style="'width: calc(100% - ' + baTable.form.labelWidth! / 1.8 + 'px)'">
                <el-button @click="baTable.toggleForm('')">{{ t('content.cateTag.Cancel') }}</el-button>
                <el-button v-blur :loading="baTable.form.submitLoading" @click="baTable.onSubmit(formRef)" type="primary">
                    {{ baTable.form.operateIds && baTable.form.operateIds.length > 1 ? t('Save and edit next item') : t('content.cateTag.Save') }}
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
    content_type: [buildValidatorData({ name: 'required', title: t('content.cateTag.content_type') })],
    content_cate_id: [buildValidatorData({ name: 'required', title: t('content.cateTag.content_cate_id') })],
    tag_id: [buildValidatorData({ name: 'required', title: t('content.cateTag.tag_id') })],
    match_weight: [buildValidatorData({ name: 'required', title: t('content.cateTag.match_weight') })],
    status: [buildValidatorData({ name: 'required', title: t('content.cateTag.status') })],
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
