<template>
    <!-- 对话框表单 -->
    <el-dialog
        class="ba-operate-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="['Add', 'Edit'].includes(baTable.form.operate!)"
        @close="baTable.toggleForm"
        width="800px"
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
                    <FormItem
                        type="remoteSelect"
                        :label="t('user.behaviorTagMapping.behavior_type_id')"
                        v-model="baTable.form.items!.behavior_type_id"
                        prop="behavior_type_id"
                        :placeholder="t('user.behaviorTagMapping.Please select field', { field: t('user.behaviorTagMapping.behavior_type_id') })"
                        :input-attr="{
                            params: { search: [{ field: 'status', val: 'enable', operator: 'eq' }] },
                            field: 'name',
                            remoteUrl: '/admin/user.BehaviorType/index',
                        }"
                    />
                    <FormItem
                        type="remoteSelect"
                        :label="t('user.behaviorTagMapping.tag_id')"
                        v-model="baTable.form.items!.tag_id"
                        prop="tag_id"
                        :placeholder="t('user.behaviorTagMapping.Please select field', { field: t('user.behaviorTagMapping.tag_id') })"
                        :input-attr="{
                            params: { search: [{ field: 'status', val: 'enable', operator: 'eq' }] },
                            field: 'name',
                            remoteUrl: '/admin/user.tag.Tag/index',
                        }"
                    />
                    <el-form-item prop="condition_type" :label="t('user.behaviorTagMapping.condition_type')">
                        <el-select
                            v-model="baTable.form.items!.condition_type"
                            :placeholder="t('user.behaviorTagMapping.Please select field', { field: t('user.behaviorTagMapping.condition_type') })"
                        >
                            <el-option label="无条件" :value="0" />
                            <el-option label="游戏类型" :value="1" />
                            <el-option label="关键词" :value="2" />
                        </el-select>
                    </el-form-item>
                    <el-form-item
                        :label="t('user.behaviorTagMapping.condition_config')"
                        v-if="Number(baTable.form.items!.condition_type) !== 0"
                    >
                        <el-input
                            v-model="conditionConfigText"
                            type="textarea"
                            :rows="8"
                            :placeholder="getConditionConfigPlaceholder()"
                            @blur="handleConditionConfigBlur"
                        />
                        <div class="form-item-tip" v-html="getConditionConfigTip()"></div>
                    </el-form-item>
                    <el-form-item prop="base_count" :label="t('user.behaviorTagMapping.base_count')">
                        <el-input-number v-model="baTable.form.items!.base_count" :min="1" />
                        <div class="form-item-tip">单次触发基础次数，核心行为会自动×2</div>
                    </el-form-item>
                    <el-form-item prop="base_weight" :label="t('user.behaviorTagMapping.base_weight')">
                        <el-input-number v-model="baTable.form.items!.base_weight" :min="0" />
                        <div class="form-item-tip">单次触发基础权重，核心行为会自动×2</div>
                    </el-form-item>
                    <el-form-item prop="max_count" :label="t('user.behaviorTagMapping.max_count')">
                        <el-input-number v-model="baTable.form.items!.max_count" :min="0" />
                        <div class="form-item-tip">该规则累计次数上限，0表示无上限</div>
                    </el-form-item>
                    <FormItem
                        prop="status"
                        :label="t('user.behaviorTagMapping.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('user.behaviorTagMapping.Disable'), enable: t('user.behaviorTagMapping.Enable') },
                        }"
                    />
                </el-form>
            </div>
        </el-scrollbar>
        <template #footer>
            <div :style="'width: calc(100% - ' + baTable.form.labelWidth! / 1.8 + 'px)'">
                <el-button @click="baTable.toggleForm('')">{{ t('user.behaviorTagMapping.Cancel') }}</el-button>
                <el-button v-blur :loading="baTable.form.submitLoading" @click="baTable.onSubmit(formRef)" type="primary">
                    {{ baTable.form.operateIds && baTable.form.operateIds.length > 1 ? t('Save and edit next item') : t('user.behaviorTagMapping.Save') }}
                </el-button>
            </div>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { reactive, inject, useTemplateRef, watch, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import FormItem from '/@/components/formItem/index.vue'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'
import { ElMessage } from 'element-plus'

const config = useConfig()
const formRef = useTemplateRef('formRef')
const baTable = inject('baTable') as baTableClass

const { t } = useI18n()

// 条件配置文本（用于编辑）
const conditionConfigText = ref('')

// 处理条件配置失焦
const handleConditionConfigBlur = () => {
    const text = conditionConfigText.value.trim()
    if (!text) {
        baTable.form.items!.condition_config = ''
        return
    }
    try {
        const parsed = JSON.parse(text)
        baTable.form.items!.condition_config = parsed
    } catch (e) {
        ElMessage.error('JSON格式错误，请检查')
    }
}

// 监听表单数据变化，更新文本
watch(
    () => baTable.form.items?.condition_config,
    (newVal) => {
        if (!newVal) {
            conditionConfigText.value = ''
        } else if (typeof newVal === 'string') {
            conditionConfigText.value = newVal
        } else {
            conditionConfigText.value = JSON.stringify(newVal, null, 2)
        }
    },
    { immediate: true }
)

// 监听条件类型变化，初始化条件配置
watch(
    () => baTable.form.items?.condition_type,
    (newVal) => {
        if (newVal !== undefined && !baTable.form.items?.condition_config) {
            baTable.form.items!.condition_config = ''
        } else if (newVal == 0) {
            baTable.form.items!.condition_config = ''
        }
    }
)

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    behavior_type_id: [buildValidatorData({ name: 'required', title: t('user.behaviorTagMapping.behavior_type_id') })],
    tag_id: [buildValidatorData({ name: 'required', title: t('user.behaviorTagMapping.tag_id') })],
    condition_type: [buildValidatorData({ name: 'required', title: t('user.behaviorTagMapping.condition_type') })],
    base_count: [buildValidatorData({ name: 'required', title: t('user.behaviorTagMapping.base_count') })],
    base_weight: [buildValidatorData({ name: 'required', title: t('user.behaviorTagMapping.base_weight') })],
    status: [buildValidatorData({ name: 'required', title: t('user.behaviorTagMapping.status') })],
})

const getConditionConfigPlaceholder = () => {
    const type = baTable.form.items?.condition_type
    switch (String(type)) {
        case '1':
            return `{
  "game_type": "LOL"
}`
        case '2':
            return `{
  "keywords": ["开黑", "组队"]
}`
        default:
            return '请输入JSON格式的条件配置，如 {"game_type":"LOL"} 或 {"keywords":["开黑","组队"]}'
    }
}

const getConditionConfigTip = () => {
    const type = baTable.form.items?.condition_type
    switch (String(type)) {
        case '1':
            return `<strong>1 = 游戏类型条件：</strong><br/>
• <code>game_type</code>：游戏类型（如：LOL、王者荣耀、FPS 等）<br/>
<strong>示例：</strong><br/>
<pre><code>{
  "game_type": "LOL"
}</code></pre>`
        case '2':
            return `<strong>2 = 关键词条件：</strong><br/>
• <code>keywords</code>：关键词数组（如：["开黑","组队"]）<br/>
<strong>说明：</strong>模糊匹配，任意关键词在行为数据中出现即视为匹配<br/>
<strong>示例：</strong><br/>
<pre><code>{
  "keywords": ["开黑", "组队"]
}</code></pre>`
        default:
            return '0 = 无条件（直接触发，无需填写条件配置）；其它类型请输入符合约定的 JSON 格式'
    }
}
</script>

<style scoped lang="scss">
.form-item-tip {
    font-size: 12px;
    color: var(--el-text-color-secondary);
    margin-top: 8px;
    line-height: 1.6;
    
    :deep(strong) {
        color: var(--el-text-color-primary);
        font-weight: 600;
    }
    
    :deep(code) {
        background-color: var(--el-fill-color-light);
        padding: 2px 6px;
        border-radius: 3px;
        font-family: 'Courier New', monospace;
        font-size: 11px;
        color: var(--el-color-primary);
    }
    
    :deep(ul) {
        margin: 4px 0;
        padding-left: 20px;
    }
    
    :deep(li) {
        margin: 2px 0;
    }
}
</style>
