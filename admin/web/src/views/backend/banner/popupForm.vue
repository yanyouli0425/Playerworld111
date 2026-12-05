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
                    <el-form-item prop="position" :label="t('banner.position')">
                        <el-radio-group v-model="baTable.form.items!.position">
                            <el-radio-button label="home">{{ t('banner.Home') }}</el-radio-button>
                            <el-radio-button label="product">{{ t('banner.Product Banner') }}</el-radio-button>
                            <el-radio-button label="game_zone">{{ t('banner.Game Zone Banner') }}</el-radio-button>
                            <el-radio-button label="team">{{ t('banner.Team Banner') }}</el-radio-button>
                        </el-radio-group>
                    </el-form-item>
                    <el-form-item prop="title" :label="t('banner.title')">
                        <el-input
                            v-model="baTable.form.items!.title"
                            type="string"
                            :placeholder="t('banner.Please input field', { field: t('banner.title') })"
                        ></el-input>
                    </el-form-item>
                    <FormItem prop="image" :label="t('banner.image')" type="image" v-model="baTable.form.items!.image" />
                    <FormItem prop="content" :label="t('banner.content')" type="editor" v-model="baTable.form.items!.content" />
                    <el-form-item prop="link_type" :label="t('banner.link_type')">
                        <el-select v-model="baTable.form.items!.link_type" :placeholder="t('banner.Please select field', { field: t('banner.link_type') })">
                            <el-option :label="t('banner.None')" value="none" />
                            <el-option :label="t('banner.Product')" value="product" />
                            <el-option :label="t('banner.Post')" value="post" />
                            <el-option :label="t('banner.Merchant')" value="merchant" />
                            <el-option :label="t('banner.Game')" value="game" />
                            <el-option :label="t('banner.Game Zone')" value="game_zone" />
                            <el-option :label="t('banner.Page')" value="page" />
                        </el-select>
                    </el-form-item>
                    <el-form-item
                        prop="link_value"
                        :label="t('banner.link_value')"
                        v-if="baTable.form.items!.link_type !== 'none' && baTable.form.items!.link_type !== 'page'"
                        class="link-value-form-item"
                    >
                        <FormItem
                            :key="'link_value_' + baTable.form.items!.link_type"
                            v-model="baTable.form.items!.link_value"
                            type="remoteSelect"
                            :placeholder="t('banner.Please select field', { field: t('banner.link_value') })"
                            :input-attr="getLinkValueRemoteAttr()"
                        />
                    </el-form-item>
                    <el-form-item
                        prop="link_value"
                        :label="t('banner.link_value')"
                        v-if="baTable.form.items!.link_type === 'page'"
                    >
                        <el-input
                            v-model="baTable.form.items!.link_value"
                            type="string"
                            placeholder="请输入内部页面路径"
                        ></el-input>
                    </el-form-item>
                    <el-form-item prop="weigh" :label="t('banner.weigh')">
                        <el-input-number v-model="baTable.form.items!.weigh" :min="0" />
                    </el-form-item>
                    <FormItem
                        prop="status"
                        :label="t('banner.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('banner.Disable'), enable: t('banner.Enable') },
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
    name: 'banner/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()

// 监听 link_type 变化，清空 link_value
let previousLinkType = ''
watch(
    () => baTable.form.items!.link_type,
    (newType, oldType) => {
        // 只在类型真正变化时才清空（不是初始化）
        if (oldType !== undefined && oldType !== newType) {
            // 如果选择"无链接"或"页面"，清空 link_value
            if (newType === 'none' || newType === 'page') {
                baTable.form.items!.link_value = ''
            }
            // 如果类型从非空值变为另一个非空值，也清空 link_value
            else if (previousLinkType && newType && previousLinkType !== newType) {
                baTable.form.items!.link_value = ''
            }
        }
        previousLinkType = newType || ''
    }
)

// 根据链接类型获取 remoteSelect 配置
const getLinkValueRemoteAttr = () => {
    const linkType = baTable.form.items!.link_type
    const configs: Record<string, any> = {
        product: {
            pk: 'id',
            field: 'name',
            remoteUrl: '/admin/scoreMall.Goods/index',
        },
        post: {
            pk: 'id',
            field: 'title',
            remoteUrl: '/admin/post.Post/index',
        },
        merchant: {
            pk: 'id',
            field: 'club_name',
            remoteUrl: '/admin/merchant.Club/index',
        },
        game: {
            pk: 'id',
            field: 'name',
            remoteUrl: '/admin/game.game/index',
        },
        game_zone: {
            pk: 'id',
            field: 'title',
            remoteUrl: '/admin/gameZone.GameZone/index',
        },
    }
    return configs[linkType] || {}
}

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    position: [buildValidatorData({ name: 'required', title: t('banner.position') })],
    title: [
        buildValidatorData({ name: 'required', title: t('banner.title') }),
        { max: 100, message: t('banner.title') + '长度不能超过100个字符', trigger: 'blur' },
    ],
    image: [buildValidatorData({ name: 'required', title: t('banner.image') })],
    link_type: [buildValidatorData({ name: 'required', title: t('banner.link_type') })],
    link_value: [
        {
            validator: (rule: any, val: string | null | undefined, callback: Function) => {
                if (baTable.form.items!.link_type === 'none') {
                    return callback()
                }
                if (!val || val.trim() === '') {
                    return callback(new Error(t('banner.link_value') + '不能为空'))
                }
                if (baTable.form.items!.link_type === 'page' && val.length > 255) {
                    return callback(new Error(t('banner.link_value') + '长度不能超过255个字符'))
                }
                return callback()
            },
            trigger: 'blur',
        },
    ],
    weigh: [buildValidatorData({ name: 'integer', title: t('banner.weigh') })],
    status: [buildValidatorData({ name: 'required', title: t('banner.status') })],
})
</script>

<style scoped lang="scss">
// 确保链接值远程下拉框宽度与其他输入框一致
.link-value-form-item {
    :deep(.el-form-item__content) {
        width: 100% !important;
        
        > .ba-input-item-remoteSelect {
            width: 100% !important;
            display: block !important;
            
            .el-form-item__content {
                width: 100% !important;
                display: block !important;
            }
        }
        
        .el-select {
            width: 100% !important;
            max-width: 100% !important;
        }
        
        .el-select .el-input {
            width: 100% !important;
        }
        
        .el-select .el-input__wrapper {
            width: 100% !important;
        }
        
        .w100 {
            width: 100% !important;
            display: block !important;
        }
    }
}
</style>
