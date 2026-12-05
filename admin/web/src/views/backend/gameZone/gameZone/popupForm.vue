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
                    <FormItem
                        prop="merchant_id"
                        :label="t('gameZone.gameZone.merchant_id')"
                        type="remoteSelect"
                        v-model="baTable.form.items!.merchant_id"
                        :input-attr="{
                            pk: 'id',
                            field: 'club_name',
                            remoteUrl: '/admin/merchant.Club/index',
                        }"
                        :placeholder="t('gameZone.gameZone.Please select field', { field: t('gameZone.gameZone.merchant_id') })"
                    />

                    <FormItem
                        prop="category_id"
                        :label="t('gameZone.gameZone.category_id')"
                        type="remoteSelect"
                        v-model="baTable.form.items!.category_id"
                        :input-attr="{
                            pk: 'id',
                            field: 'name',
                            remoteUrl: '/admin/gameZone.Category/index',
                        }"
                        :placeholder="t('gameZone.gameZone.Please select field', { field: t('gameZone.gameZone.category_id') })"
                    />

                    <FormItem prop="image" :label="t('gameZone.gameZone.image')" type="image" v-model="baTable.form.items!.image" />

                    <el-form-item prop="title" :label="t('gameZone.gameZone.title')">
                        <el-input
                            v-model="baTable.form.items!.title"
                            type="string"
                            :placeholder="t('gameZone.gameZone.Please input field', { field: t('gameZone.gameZone.title') })"
                            maxlength="100"
                            show-word-limit
                        />
                    </el-form-item>

                    <el-form-item prop="description" :label="t('gameZone.gameZone.description')">
                        <el-input
                            v-model="baTable.form.items!.description"
                            type="textarea"
                            :rows="3"
                            :placeholder="t('gameZone.gameZone.Please input field', { field: t('gameZone.gameZone.description') })"
                            maxlength="255"
                            show-word-limit
                        />
                    </el-form-item>

                    <el-form-item prop="images" :label="t('gameZone.gameZone.images')">
                        <FormItem type="images" v-model="baTable.form.items!.images" />
                    </el-form-item>

                    <FormItem
                        prop="game_category_id"
                        :label="t('gameZone.gameZone.game_category_id')"
                        type="remoteSelect"
                        v-model="baTable.form.items!.game_category_id"
                        :input-attr="{
                            pk: 'id',
                            field: 'name',
                            remoteUrl: '/admin/game.Category/index',
                        }"
                        :placeholder="t('gameZone.gameZone.Please select field', { field: t('gameZone.gameZone.game_category_id') })"
                    />

                    <FormItem
                        :key="baTable.form.items!.game_category_id"
                        prop="game_id"
                        :label="t('gameZone.gameZone.game_id')"
                        type="remoteSelect"
                        v-model="baTable.form.items!.game_id"
                        :input-attr="{
                            pk: 'id',
                            field: 'name',
                            remoteUrl: '/admin/game.game/index',
                            params: baTable.form.items!.game_category_id ? { game_category_id: baTable.form.items!.game_category_id } : {},
                        }"
                        :placeholder="t('gameZone.gameZone.Please select field', { field: t('gameZone.gameZone.game_id') })"
                    />

                    <el-form-item prop="price" :label="t('gameZone.gameZone.price')">
                        <el-input-number
                            v-model="baTable.form.items!.price"
                            :min="0"
                            :precision="2"
                            style="width: 100%"
                            :placeholder="t('gameZone.gameZone.Please input field', { field: t('gameZone.gameZone.price') })"
                        />
                    </el-form-item>

                    <el-form-item prop="accompany_count" :label="t('gameZone.gameZone.accompany_count')">
                        <el-input-number
                            v-model="baTable.form.items!.accompany_count"
                            :min="1"
                            :max="10"
                            :step="1"
                            :precision="0"
                            style="width: 100%"
                            :placeholder="t('gameZone.gameZone.Please input field', { field: t('gameZone.gameZone.accompany_count') })"
                        />
                        <div class="form-tip">{{ t('gameZone.gameZone.accompany_count_tip') }}</div>
                    </el-form-item>

                    <el-form-item prop="detail" :label="t('gameZone.gameZone.detail')">
                        <FormItem type="editor" v-model="baTable.form.items!.detail" />
                    </el-form-item>

                    <FormItem
                        prop="merchant_status"
                        :label="t('gameZone.gameZone.merchant_status')"
                        v-model="baTable.form.items!.merchant_status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: {
                                draft: t('gameZone.gameZone.Draft'),
                                online: t('gameZone.gameZone.Online'),
                                offline: t('gameZone.gameZone.Offline'),
                            },
                        }"
                    />

                    <FormItem
                        prop="audit_status"
                        :label="t('gameZone.gameZone.audit_status')"
                        v-model="baTable.form.items!.audit_status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: {
                                pending: t('gameZone.gameZone.Pending'),
                                pass: t('gameZone.gameZone.Pass'),
                                reject: t('gameZone.gameZone.Reject'),
                            },
                        }"
                    />

                    <el-form-item prop="is_admin_top" :label="t('gameZone.gameZone.is_admin_top')">
                        <el-switch v-model="baTable.form.items!.is_admin_top" :active-value="1" :inactive-value="0" />
                    </el-form-item>

                    <el-form-item prop="is_merchant_top" :label="t('gameZone.gameZone.is_merchant_top')">
                        <el-switch v-model="baTable.form.items!.is_merchant_top" :active-value="1" :inactive-value="0" />
                    </el-form-item>

                    <el-form-item prop="is_priority" :label="t('gameZone.gameZone.is_priority')">
                        <el-switch v-model="baTable.form.items!.is_priority" :active-value="1" :inactive-value="0" />
                    </el-form-item>

                    <FormItem
                        prop="status"
                        :label="t('gameZone.gameZone.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('gameZone.gameZone.Disable'), enable: t('gameZone.gameZone.Enable') },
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
import { inject, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import FormItem from '/@/components/formItem/index.vue'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'

defineOptions({
    name: 'gameZone/gameZone/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    merchant_id: [buildValidatorData({ name: 'required', title: t('gameZone.gameZone.merchant_id') })],
    category_id: [buildValidatorData({ name: 'required', title: t('gameZone.gameZone.category_id') })],
    image: [buildValidatorData({ name: 'required', title: t('gameZone.gameZone.image') })],
    title: [
        buildValidatorData({ name: 'required', title: t('gameZone.gameZone.title') }),
        { max: 100, message: t('gameZone.gameZone.title') + '长度不能超过100个字符', trigger: 'blur' },
    ],
    description: [
        buildValidatorData({ name: 'required', title: t('gameZone.gameZone.description') }),
        { max: 255, message: t('gameZone.gameZone.description') + '长度不能超过255个字符', trigger: 'blur' },
    ],
    game_category_id: [buildValidatorData({ name: 'required', title: t('gameZone.gameZone.game_category_id') })],
    game_id: [buildValidatorData({ name: 'required', title: t('gameZone.gameZone.game_id') })],
    price: [buildValidatorData({ name: 'required', title: t('gameZone.gameZone.price') })],
    accompany_count: [buildValidatorData({ name: 'required', title: t('gameZone.gameZone.accompany_count') })],
    detail: [buildValidatorData({ name: 'required', title: t('gameZone.gameZone.detail') })],
    merchant_status: [buildValidatorData({ name: 'required', title: t('gameZone.gameZone.merchant_status') })],
    audit_status: [buildValidatorData({ name: 'required', title: t('gameZone.gameZone.audit_status') })],
    status: [buildValidatorData({ name: 'required', title: t('gameZone.gameZone.status') })],
})

// 处理数据格式转换
watch(
    () => baTable.form.items,
    (newVal) => {
        if (newVal) {
            // 处理images：如果是字符串，转换为数组
            if (typeof newVal.images === 'string' && newVal.images) {
                try {
                    newVal.images = JSON.parse(newVal.images)
                } catch (e) {
                    newVal.images = []
                }
            }
        }
    },
    { immediate: true, deep: true }
)

// 保存初始的游戏分类ID，用于判断是否真的变化了
let initialGameCategoryId: number | null = null
// 标记是否已经初始化完成，避免初始化时的误触发
let isInitialized = false

// 监听表单数据加载，保存初始的游戏分类ID
watch(
    () => baTable.form.items,
    (newVal) => {
        if (newVal && baTable.form.operate === 'Edit') {
            // 编辑模式下，保存初始的游戏分类ID
            initialGameCategoryId = newVal.game_category_id || null
            // 标记初始化完成
            isInitialized = true
        } else if (newVal && baTable.form.operate === 'Add') {
            // 新增模式下，重置初始值
            initialGameCategoryId = null
            isInitialized = true
        } else {
            isInitialized = false
        }
    },
    { immediate: true }
)

// 监听游戏分类变化，清空游戏ID（仅在分类真正变化时，避免编辑时误清空）
watch(
    () => baTable.form.items?.game_category_id,
    (newVal, oldVal) => {
        // 如果还未初始化完成，不清空（避免初始化时的误触发）
        if (!isInitialized) {
            return
        }
        
        // 如果值没有变化（考虑类型转换），直接返回（避免重复触发）
        const newValNum = newVal ? Number(newVal) : null
        const oldValNum = oldVal ? Number(oldVal) : null
        if (newValNum === oldValNum && newValNum !== null) {
            return
        }
        
        // 如果是初始化（oldVal 为 undefined 或 null），且是编辑模式，不清空
        if ((oldVal === undefined || oldVal === null) && baTable.form.operate === 'Edit') {
            return
        }
        
        // 只有在分类真正变化时才清空游戏ID
        // 避免编辑时初始化导致的误清空
        if (
            baTable.form.items &&
            // 编辑模式下，只有在分类真的变化了（与初始值不同）时才清空
            (baTable.form.operate !== 'Edit' || initialGameCategoryId === null || newValNum !== Number(initialGameCategoryId))
        ) {
            baTable.form.items.game_id = 0
        }
    }
)
</script>

<style scoped lang="scss">
.form-tip {
    line-height: 1.4;
    margin-top: 4px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
}
</style>
