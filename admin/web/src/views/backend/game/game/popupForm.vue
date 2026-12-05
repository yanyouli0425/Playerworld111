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
                    <el-form-item prop="name" :label="t('game.game.name')">
                        <el-input
                            v-model="baTable.form.items!.name"
                            type="string"
                            :placeholder="t('game.game.Please input field', { field: t('game.game.name') })"
                        ></el-input>
                    </el-form-item>
                    <FormItem prop="icon" :label="t('game.game.icon')" type="image" v-model="baTable.form.items!.icon" />
                    <FormItem
                        prop="category_id"
                        :label="t('game.game.category')"
                        type="remoteSelect"
                        v-model="baTable.form.items!.category_id"
                        :input-attr="{
                            pk: 'id',
                            field: 'name',
                            remoteUrl: '/admin/game.Category/index',
                        }"
                        :placeholder="t('game.game.Please select field', { field: t('game.game.category') })"
                    />
                    <FormItem
                        prop="is_hot"
                        :label="t('game.game.is_hot')"
                        v-model="baTable.form.items!.is_hot"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { 0: t('game.game.Not hot'), 1: t('game.game.Is hot') },
                        }"
                    />
                    <FormItem
                        prop="price_unit"
                        :label="t('game.game.price_unit')"
                        v-model="baTable.form.items!.price_unit"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { hour: t('game.game.Hour'), round: t('game.game.Round') },
                        }"
                    />
                    <!-- 娱乐陪配置：申请表单 + 等级价格区间(普通、明星级) -->
                    <el-form-item :label="t('game.game.Entertainment config')">
                        <el-card class="form-config-card" shadow="never">
                            <template #header>
                                <div class="form-config-header">
                                    <Icon name="el-icon-Document" />
                                    <span>{{ t('game.game.Accompany type form') }}</span>
                                    <el-button type="primary" size="small" @click="addFormField('entertainment')" class="header-btn">
                                        <Icon name="el-icon-Plus" />
                                        {{ t('game.game.Add form field') }}
                                    </el-button>
                                </div>
                            </template>
                            <div v-if="entertainmentFormFields.length === 0" class="empty-state">
                                <el-empty :description="t('game.game.No form fields')" :image-size="60" />
                            </div>
                            <div v-for="(field, fieldIndex) in entertainmentFormFields" :key="'ent-' + fieldIndex" class="form-field-item">
                                <el-card class="field-item-card" shadow="never">
                                    <div class="field-item-header">
                                        <el-input v-model="field.name" :placeholder="t('game.game.Field name')" class="field-name-input">
                                            <template #prefix><Icon name="el-icon-Edit" /></template>
                                        </el-input>
                                        <el-select v-model="field.type" :placeholder="t('game.game.Field type')" class="field-type-select" @change="handleFieldTypeChange('entertainment', fieldIndex)">
                                            <el-option :label="t('game.game.Field type text')" value="text" />
                                            <el-option :label="t('game.game.Field type textarea')" value="textarea" />
                                            <el-option :label="t('game.game.Field type select')" value="select" />
                                            <el-option :label="t('game.game.Field type image')" value="image" />
                                        </el-select>
                                        <FormItem v-model="field.required" type="switch" :input-attr="{ activeText: t('game.game.Required'), inactiveText: t('game.game.Optional') }" class="field-required-switch" />
                                        <el-button type="danger" size="small" @click="removeFormField('entertainment', fieldIndex)"><Icon name="el-icon-Delete" />{{ t('game.game.Delete') }}</el-button>
                                    </div>
                                    <div v-if="field.type === 'select'" class="field-options-section">
                                        <div class="field-options-label"><Icon name="el-icon-List" /><span>{{ t('game.game.Field options') }}</span></div>
                                        <div class="field-options-container">
                                            <el-tag v-for="(option, optionIndex) in field.options" :key="optionIndex" closable @close="removeFieldOption('entertainment', fieldIndex, optionIndex)" class="option-tag" effect="plain">{{ option }}</el-tag>
                                            <el-button type="primary" size="small" text @click="addFieldOption('entertainment', fieldIndex)" class="add-option-btn"><Icon name="el-icon-Plus" />{{ t('game.game.Add option') }}</el-button>
                                        </div>
                                    </div>
                                </el-card>
                            </div>
                            <div class="level-section">
                                <div class="level-section-title">{{ t('game.game.Level price range') }}</div>
                                <el-table :data="entertainmentLevels" border size="small">
                                    <el-table-column prop="level_name" :label="t('game.game.level_name')" width="120" />
                                    <el-table-column :label="t('game.game.min_price_per_level')" width="140">
                                        <template #default="{ row }"><el-input-number v-model="row.min_price" :min="0" :precision="2" size="small" /></template>
                                    </el-table-column>
                                    <el-table-column :label="t('game.game.max_price_per_level')" width="140">
                                        <template #default="{ row }"><el-input-number v-model="row.max_price" :min="0" :precision="2" size="small" /></template>
                                    </el-table-column>
                                </el-table>
                            </div>
                        </el-card>
                    </el-form-item>
                    <!-- 技术陪配置：申请表单 + 等级价格区间(一级、二级、三级、明星级) -->
                    <el-form-item :label="t('game.game.Technical config')">
                        <el-card class="form-config-card" shadow="never">
                            <template #header>
                                <div class="form-config-header">
                                    <Icon name="el-icon-Document" />
                                    <span>{{ t('game.game.Accompany type form') }}</span>
                                    <el-button type="primary" size="small" @click="addFormField('technical')" class="header-btn">
                                        <Icon name="el-icon-Plus" />
                                        {{ t('game.game.Add form field') }}
                                    </el-button>
                                </div>
                            </template>
                            <div v-if="technicalFormFields.length === 0" class="empty-state">
                                <el-empty :description="t('game.game.No form fields')" :image-size="60" />
                            </div>
                            <div v-for="(field, fieldIndex) in technicalFormFields" :key="'tec-' + fieldIndex" class="form-field-item">
                                <el-card class="field-item-card" shadow="never">
                                    <div class="field-item-header">
                                        <el-input v-model="field.name" :placeholder="t('game.game.Field name')" class="field-name-input">
                                            <template #prefix><Icon name="el-icon-Edit" /></template>
                                        </el-input>
                                        <el-select v-model="field.type" :placeholder="t('game.game.Field type')" class="field-type-select" @change="handleFieldTypeChange('technical', fieldIndex)">
                                            <el-option :label="t('game.game.Field type text')" value="text" />
                                            <el-option :label="t('game.game.Field type textarea')" value="textarea" />
                                            <el-option :label="t('game.game.Field type select')" value="select" />
                                            <el-option :label="t('game.game.Field type image')" value="image" />
                                        </el-select>
                                        <FormItem v-model="field.required" type="switch" :input-attr="{ activeText: t('game.game.Required'), inactiveText: t('game.game.Optional') }" class="field-required-switch" />
                                        <el-button type="danger" size="small" @click="removeFormField('technical', fieldIndex)"><Icon name="el-icon-Delete" />{{ t('game.game.Delete') }}</el-button>
                                    </div>
                                    <div v-if="field.type === 'select'" class="field-options-section">
                                        <div class="field-options-label"><Icon name="el-icon-List" /><span>{{ t('game.game.Field options') }}</span></div>
                                        <div class="field-options-container">
                                            <el-tag v-for="(option, optionIndex) in field.options" :key="optionIndex" closable @close="removeFieldOption('technical', fieldIndex, optionIndex)" class="option-tag" effect="plain">{{ option }}</el-tag>
                                            <el-button type="primary" size="small" text @click="addFieldOption('technical', fieldIndex)" class="add-option-btn"><Icon name="el-icon-Plus" />{{ t('game.game.Add option') }}</el-button>
                                        </div>
                                    </div>
                                </el-card>
                            </div>
                            <div class="level-section">
                                <div class="level-section-title">{{ t('game.game.Level price range') }}</div>
                                <el-table :data="technicalLevels" border size="small">
                                    <el-table-column prop="level_name" :label="t('game.game.level_name')" width="120" />
                                    <el-table-column :label="t('game.game.min_price_per_level')" width="140">
                                        <template #default="{ row }"><el-input-number v-model="row.min_price" :min="0" :precision="2" size="small" /></template>
                                    </el-table-column>
                                    <el-table-column :label="t('game.game.max_price_per_level')" width="140">
                                        <template #default="{ row }"><el-input-number v-model="row.max_price" :min="0" :precision="2" size="small" /></template>
                                    </el-table-column>
                                </el-table>
                            </div>
                        </el-card>
                    </el-form-item>
                    <el-form-item prop="weigh" :label="t('game.game.weigh')">
                        <el-input-number v-model="baTable.form.items!.weigh" :min="0" />
                    </el-form-item>
                    <FormItem
                        prop="status"
                        :label="t('game.game.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('game.game.Disable'), enable: t('game.game.Enable') },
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
import Icon from '/@/components/icon/index.vue'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'
import { ElMessageBox } from 'element-plus'

defineOptions({
    name: 'game/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()
const entertainmentFormFields = ref<any[]>([])
const technicalFormFields = ref<any[]>([])
const ENTERTAINMENT_LEVELS_DEFAULT = [
    { level_code: 'normal', level_name: '普通', min_price: 0, max_price: 0 },
    { level_code: 'star', level_name: '明星级', min_price: 0, max_price: 0 },
]
const TECHNICAL_LEVELS_DEFAULT = [
    { level_code: 'level1', level_name: '一级', min_price: 0, max_price: 0 },
    { level_code: 'level2', level_name: '二级', min_price: 0, max_price: 0 },
    { level_code: 'level3', level_name: '三级', min_price: 0, max_price: 0 },
    { level_code: 'star', level_name: '明星级', min_price: 0, max_price: 0 },
]
const entertainmentLevels = ref<{ level_code: string; level_name: string; min_price: number; max_price: number }[]>([])
const technicalLevels = ref<{ level_code: string; level_name: string; min_price: number; max_price: number }[]>([])
let isInitializing = false

function parseFormConfig(config: any): any[] {
    if (!config || !Array.isArray(config) || config.length === 0) return []
    return config.map((item: any) => ({
        name: item.name || '',
        type: item.type || 'text',
        required: item.required !== undefined ? item.required : false,
        options: item.options && Array.isArray(item.options) ? [...item.options] : [],
    }))
}

function loadAccompanyTypesFromRow() {
    const row = baTable.form.items as any
    if (!row) return
    // 后端返回关联可能是驼峰 gameAccompanyTypes 或下划线 game_accompany_types
    const types = row.gameAccompanyTypes ?? row.game_accompany_types
    if (types && Array.isArray(types)) {
        for (const t of types) {
            if (t.type_kind === 'entertainment') {
                isInitializing = true
                entertainmentFormFields.value = parseFormConfig(t.form_config)
                entertainmentLevels.value = (t.levels || []).length
                    ? (t.levels as any[]).map((l: any) => ({
                          level_code: l.level_code,
                          level_name: l.level_name,
                          min_price: Number(l.min_price) || 0,
                          max_price: Number(l.max_price) || 0,
                      }))
                    : ENTERTAINMENT_LEVELS_DEFAULT.map((l) => ({ ...l }))
            } else if (t.type_kind === 'technical') {
                isInitializing = true
                technicalFormFields.value = parseFormConfig(t.form_config)
                technicalLevels.value = (t.levels || []).length
                    ? (t.levels as any[]).map((l: any) => ({
                          level_code: l.level_code,
                          level_name: l.level_name,
                          min_price: Number(l.min_price) || 0,
                          max_price: Number(l.max_price) || 0,
                      }))
                    : TECHNICAL_LEVELS_DEFAULT.map((l) => ({ ...l }))
            }
        }
        setTimeout(() => { isInitializing = false }, 100)
    }
    if (entertainmentLevels.value.length === 0) entertainmentLevels.value = ENTERTAINMENT_LEVELS_DEFAULT.map((l) => ({ ...l }))
    if (technicalLevels.value.length === 0) technicalLevels.value = TECHNICAL_LEVELS_DEFAULT.map((l) => ({ ...l }))
}

watch(
    () => baTable.form.operate,
    (val) => {
        if (val === 'Add') {
            entertainmentFormFields.value = []
            technicalFormFields.value = []
            entertainmentLevels.value = ENTERTAINMENT_LEVELS_DEFAULT.map((l) => ({ ...l }))
            technicalLevels.value = TECHNICAL_LEVELS_DEFAULT.map((l) => ({ ...l }))
        } else if (val === 'Edit') {
            // 编辑时先清空，等 getEditData 回调或 watch form.items 再回填
            entertainmentFormFields.value = []
            technicalFormFields.value = []
            entertainmentLevels.value = ENTERTAINMENT_LEVELS_DEFAULT.map((l) => ({ ...l }))
            technicalLevels.value = TECHNICAL_LEVELS_DEFAULT.map((l) => ({ ...l }))
        }
    },
    { immediate: true }
)
baTable.after.getEditData = () => {
    loadAccompanyTypesFromRow()
}
// 编辑时 form.items 异步赋值后再次回填（确保关联数据能回显）
watch(
    () => [baTable.form.operate, (baTable.form.items as any)?.id, (baTable.form.items as any)?.gameAccompanyTypes, (baTable.form.items as any)?.game_accompany_types],
    () => {
        if (baTable.form.operate === 'Edit' && (baTable.form.items as any)?.id) {
            loadAccompanyTypesFromRow()
        }
    },
    { deep: true }
)

function addFormField(kind: 'entertainment' | 'technical') {
    const list = kind === 'entertainment' ? entertainmentFormFields : technicalFormFields
    list.value.push({ name: '', type: 'text', required: false, options: [] })
}

function removeFormField(kind: 'entertainment' | 'technical', index: number) {
    const list = kind === 'entertainment' ? entertainmentFormFields : technicalFormFields
    list.value.splice(index, 1)
}

function handleFieldTypeChange(kind: 'entertainment' | 'technical', index: number) {
    const list = kind === 'entertainment' ? entertainmentFormFields.value : technicalFormFields.value
    const field = list[index]
    if (field) {
        if (field.type !== 'select') field.options = []
        else if (!field.options || field.options.length === 0) field.options = []
    }
}

function addFieldOption(kind: 'entertainment' | 'technical', fieldIndex: number) {
    ElMessageBox.prompt(t('game.game.Please input option value'), t('game.game.Add option'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        inputPattern: /.+/,
        inputErrorMessage: t('game.game.Option value cannot be empty'),
    })
        .then(({ value }) => {
            if (value && value.trim()) {
                const list = kind === 'entertainment' ? entertainmentFormFields.value : technicalFormFields.value
                const field = list[fieldIndex]
                if (field) {
                    if (!field.options) field.options = []
                    field.options.push(value.trim())
                }
            }
        })
        .catch(() => {})
}

function removeFieldOption(kind: 'entertainment' | 'technical', fieldIndex: number, optionIndex: number) {
    const list = kind === 'entertainment' ? entertainmentFormFields : technicalFormFields
    if (list.value[fieldIndex]?.options) list.value[fieldIndex].options.splice(optionIndex, 1)
}

function buildFormConfig(fields: any[]): any[] {
    return fields
        .filter((f) => f.name && String(f.name).trim() !== '')
        .map((f) => {
            const cfg: any = { name: String(f.name).trim(), type: f.type, required: !!f.required }
            if (f.type === 'select' && f.options?.length) cfg.options = f.options.filter((o: string) => o && String(o).trim())
            return cfg
        })
}

// 提交前把娱乐陪/技术陪配置写入 form.items（钩子名必须为 onSubmit，与 baTable.runBefore('onSubmit') 一致）
// 游戏表已无 min_price/max_price，等级价格以表单中填写的为准，未填则用 0
baTable.before.onSubmit = (ctx: anyObj) => {
    const items = ctx.items ?? baTable.form.items
    if (!items) return
    const fallback = (l: { min_price?: number; max_price?: number }) => ({
        min_price: l.min_price != null && Number(l.min_price) >= 0 ? Number(l.min_price) : 0,
        max_price: l.max_price != null && Number(l.max_price) >= 0 ? Number(l.max_price) : 0,
    })
    const entLevels = entertainmentLevels.value.map((l) => ({ level_code: l.level_code, level_name: l.level_name, ...fallback(l) }))
    const tecLevels = technicalLevels.value.map((l) => ({ level_code: l.level_code, level_name: l.level_name, ...fallback(l) }))
    items.accompany_types = [
        { type_kind: 'entertainment', form_config: buildFormConfig(entertainmentFormFields.value), levels: entLevels },
        { type_kind: 'technical', form_config: buildFormConfig(technicalFormFields.value), levels: tecLevels },
    ]
}

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    name: [
        buildValidatorData({ name: 'required', title: t('game.game.name') }),
        { max: 50, message: t('game.game.name') + '长度不能超过50个字符', trigger: 'blur' },
    ],
    icon: [buildValidatorData({ name: 'required', title: t('game.game.icon') })],
    category_id: [
        {
            validator: (rule: any, val: string | number | null | undefined, callback: Function) => {
                if (!val || val === '' || val === null || val === undefined) {
                    return callback()
                }
                if (isNaN(Number(val)) || parseInt(String(val)) <= 0) {
                    return callback(new Error(t('game.game.Please select field', { field: t('game.game.category') })))
                }
                return callback()
            },
            trigger: 'blur',
        },
    ],
    price_unit: [buildValidatorData({ name: 'required', title: t('game.game.price_unit') })],
    is_hot: [buildValidatorData({ name: 'required', title: t('game.game.is_hot') })],
    weigh: [buildValidatorData({ name: 'integer', title: t('game.game.weigh') })],
    status: [buildValidatorData({ name: 'required', title: t('game.game.status') })],
})
</script>

<style scoped lang="scss">
.form-config-card {
    margin-top: 10px;
    border: 1px solid #e4e7ed;
    border-radius: 4px;
}

.form-config-header {
    display: flex;
    align-items: center;
    gap: 10px;

    .header-btn {
        margin-left: auto;
    }
}

.empty-state {
    padding: 20px 0;
}

.form-field-item {
    margin-bottom: 15px;

    &:last-child {
        margin-bottom: 0;
    }
}

.field-item-card {
    border: 1px solid #e4e7ed;
    border-radius: 4px;
}

.field-item-header {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;

    .field-name-input {
        flex: 1;
        min-width: 200px;
    }

    .field-type-select {
        width: 150px;
    }

    .field-required-switch {
        flex-shrink: 0;
    }
}

.field-options-section {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px dashed #e4e7ed;
}

.field-options-label {
    display: flex;
    align-items: center;
    gap: 5px;
    margin-bottom: 10px;
    font-size: 14px;
    color: #606266;
    font-weight: 500;
}

.field-options-container {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
}

.option-tag {
    margin: 0;
}

.add-option-btn {
    margin: 0;
}

.level-section {
    margin-top: 16px;
    padding-top: 16px;
    border-top: 1px dashed #e4e7ed;
}
.level-section-title {
    margin-bottom: 8px;
    font-size: 14px;
    color: #606266;
    font-weight: 500;
}
</style>
