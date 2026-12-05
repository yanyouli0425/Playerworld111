<template>
    <!-- 对话框表单 -->
    <el-dialog
        class="ba-operate-dialog goods-form-dialog"
        :close-on-click-modal="false"
        :destroy-on-close="true"
        :model-value="['Add', 'Edit'].includes(baTable.form.operate!)"
        @close="baTable.toggleForm"
        width="95%"
    >
        <template #header>
            <div class="title" v-drag="['.ba-operate-dialog', '.el-dialog__header']" v-zoom="'.ba-operate-dialog'">
                {{ baTable.form.operate ? t(baTable.form.operate) : '' }}
            </div>
        </template>
        <el-scrollbar v-loading="baTable.form.loading" class="ba-table-form-scrollbar">
            <div class="goods-form-container" v-if="!baTable.form.loading">
                <el-form
                    ref="formRef"
                    :model="baTable.form.items"
                    :label-position="'left'"
                    :label-width="'120px'"
                    :rules="rules"
                >
                    <el-tabs v-model="activeTab" class="goods-tabs">
                        <!-- 基础信息 -->
                        <el-tab-pane :label="t('scoreMall.goods.Basic info')" name="basic">
                            <div class="tab-content basic-info-content">
                                <el-row :gutter="32">
                                    <!-- 左侧列：主要信息 -->
                                    <el-col :span="14">
                                        <el-card class="info-card" shadow="never">
                                            <template #header>
                                                <div class="info-card-header">
                                                    <Icon name="el-icon-InfoFilled" />
                                                    <span>基本信息</span>
                                                </div>
                                            </template>
                                            <div class="form-section">
                                                <el-form-item prop="category_id" :label="t('scoreMall.goods.category_id')" class="required-label">
                                                    <el-select
                                                        v-model="baTable.form.items!.category_id"
                                                        :placeholder="t('scoreMall.goods.Please select field', { field: t('scoreMall.goods.category_id') })"
                                                        filterable
                                                        style="width: 100%"
                                                        size="large"
                                                    >
                                                        <el-option v-for="item in categoryList" :key="item.id" :label="item.name" :value="item.id" />
                                                    </el-select>
                                                </el-form-item>

                                                <el-form-item prop="name" :label="t('scoreMall.goods.name')" class="required-label">
                                                    <el-input
                                                        v-model="baTable.form.items!.name"
                                                        :placeholder="t('scoreMall.goods.Please input field', { field: t('scoreMall.goods.name') })"
                                                        maxlength="100"
                                                        show-word-limit
                                                        size="large"
                                                    />
                                                </el-form-item>

                                                <el-form-item prop="image" :label="t('scoreMall.goods.image')" class="required-label">
                                                    <FormItem type="image" v-model="baTable.form.items!.image" />
                                                </el-form-item>

                                                <el-form-item prop="images" :label="t('scoreMall.goods.images')" class="required-label">
                                                    <FormItem type="images" v-model="baTable.form.items!.images" />
                                                </el-form-item>
                                            </div>
                                        </el-card>
                                    </el-col>

                                    <!-- 右侧列：辅助信息 -->
                                    <el-col :span="10">
                                        <el-card class="info-card" shadow="never">
                                            <template #header>
                                                <div class="info-card-header">
                                                    <Icon name="el-icon-Setting" />
                                                    <span>其他设置</span>
                                                </div>
                                            </template>
                                            <div class="form-section">
                                                <el-form-item prop="freight" :label="t('scoreMall.goods.freight')">
                                                    <el-input-number v-model="baTable.form.items!.freight" :min="0" :precision="2" style="width: 100%" size="large" />
                                                </el-form-item>

                                                <el-form-item prop="weigh" :label="t('scoreMall.goods.weigh')">
                                                    <el-input-number v-model="baTable.form.items!.weigh" :min="0" style="width: 100%" size="large" />
                                                </el-form-item>
                                            </div>
                                        </el-card>
                                    </el-col>
                                </el-row>
                            </div>
                        </el-tab-pane>

                        <!-- 商品详情 -->
                        <el-tab-pane :label="t('scoreMall.goods.Product details')" name="details">
                            <div class="tab-content details-content">
                                <el-card class="info-card" shadow="never">
                                    <template #header>
                                        <div class="info-card-header">
                                            <Icon name="el-icon-Document" />
                                            <span>{{ t('scoreMall.goods.description') }}</span>
                                        </div>
                                    </template>
                                    <div class="form-section">
                                        <el-form-item prop="description" :label="t('scoreMall.goods.description')">
                                            <FormItem type="editor" v-model="baTable.form.items!.description" />
                                        </el-form-item>
                                    </div>
                                </el-card>
                            </div>
                        </el-tab-pane>

                        <!-- 规格库存 -->
                        <el-tab-pane :label="t('scoreMall.goods.Specification inventory')" name="spec">
                            <div class="tab-content">
                                <!-- 规格属性 -->
                                <el-card class="form-card" shadow="never">
                                    <template #header>
                                        <div class="card-header">
                                            <Icon name="el-icon-Operation" />
                                            <span>{{ t('scoreMall.goods.Specification attributes') }}</span>
                                            <el-button type="primary" size="small" @click="addSpec" class="header-btn">
                                                <Icon name="el-icon-Plus" />
                                                {{ t('scoreMall.goods.Add specification attribute') }}
                                            </el-button>
                                        </div>
                                    </template>

                                    <div v-if="specList.length === 0" class="empty-state">
                                        <el-empty :description="t('scoreMall.goods.No specification attributes')" :image-size="80" />
                                    </div>

                                    <div v-for="(spec, specIndex) in specList" :key="specIndex" class="spec-item-card">
                                        <div class="spec-item-header">
                                            <el-input
                                                v-model="spec.name"
                                                :placeholder="t('scoreMall.goods.Specification name')"
                                                class="spec-name-input"
                                                @blur="updateSpecLabel(specIndex)"
                                            >
                                                <template #prefix>
                                                    <Icon name="el-icon-CollectionTag" />
                                                </template>
                                            </el-input>
                                            <el-button type="danger" size="small" @click="removeSpec(specIndex)">
                                                <Icon name="el-icon-Delete" />
                                                {{ t('scoreMall.goods.Delete') }}
                                            </el-button>
                                        </div>
                                        <div class="spec-values-section">
                                            <div class="spec-values-label">
                                                <Icon name="el-icon-List" />
                                                <span>{{ t('scoreMall.goods.Specification value') }}</span>
                                            </div>
                                            <div class="spec-values-container">
                                                <el-tag
                                                    v-for="(value, valueIndex) in spec.values"
                                                    :key="valueIndex"
                                                    closable
                                                    @close="removeSpecValue(specIndex, Number(valueIndex))"
                                                    class="spec-value-tag"
                                                    effect="plain"
                                                >
                                                    {{ value.name }}
                                                </el-tag>
                                                <el-button type="primary" size="small" text @click="addSpecValue(specIndex)" class="add-value-btn">
                                                    <Icon name="el-icon-Plus" />
                                                    {{ t('scoreMall.goods.Add') }}
                                                </el-button>
                                            </div>
                                        </div>
                                    </div>

                                    <el-alert
                                        v-if="specList.length > 0"
                                        :title="t('scoreMall.goods.Specification tip')"
                                        type="info"
                                        :closable="false"
                                        show-icon
                                        style="margin-top: 15px"
                                    />
                                </el-card>

                                <!-- SKU管理 -->
                                <el-card class="form-card sku-card" shadow="never" style="margin-top: 20px">
                                    <template #header>
                                        <div class="card-header">
                                            <Icon name="el-icon-Goods" />
                                            <span>{{ t('scoreMall.goods.Specification SKU') }}</span>
                                            <el-button type="primary" @click="generateSku" :disabled="specList.length === 0" class="header-btn">
                                                <Icon name="el-icon-MagicStick" />
                                                {{ t('scoreMall.goods.Generate specification SKU') }}
                                            </el-button>
                                        </div>
                                    </template>

                                    <div v-if="skuList.length === 0" class="empty-state">
                                        <el-empty :description="t('scoreMall.goods.No SKU data')" :image-size="80" />
                                    </div>

                                    <div v-else>
                                        <!-- 批量设置 -->
                                        <el-card class="batch-set-card" shadow="never">
                                            <div class="batch-set-header">
                                                <Icon name="el-icon-Setting" />
                                                <span>{{ t('scoreMall.goods.Batch set SKU') }}</span>
                                            </div>
                                            <div class="batch-set-content">
                                                <el-form-item :label="t('scoreMall.goods.Price')" style="margin-bottom: 0">
                                                    <el-input-number v-model="batchData.price" :min="0" :precision="2" style="width: 150px" />
                                                </el-form-item>
                                                <el-form-item :label="t('scoreMall.goods.Stock')" style="margin-bottom: 0">
                                                    <el-input-number v-model="batchData.stock" :min="0" style="width: 150px" />
                                                </el-form-item>
                                                <el-button type="primary" @click="batchSetSku">
                                                    <Icon name="el-icon-Check" />
                                                    {{ t('scoreMall.goods.Batch set') }}
                                                </el-button>
                                            </div>
                                        </el-card>

                                        <!-- SKU表格 -->
                                        <div class="sku-table-wrapper">
                                            <el-table :data="skuList" border stripe max-height="450" style="margin-top: 15px">
                                                <el-table-column :label="t('scoreMall.goods.Specification')" min-width="220" fixed="left">
                                                    <template #default="{ row }">
                                                        <div class="spec-display">
                                                            <el-tag
                                                                v-for="(spec, index) in row.spec_values"
                                                                :key="index"
                                                                size="small"
                                                                effect="plain"
                                                                class="spec-display-tag"
                                                            >
                                                                {{ spec.spec_name }}:{{ spec.value_name }}
                                                            </el-tag>
                                                        </div>
                                                    </template>
                                                </el-table-column>
                                                <el-table-column :label="t('scoreMall.goods.Price')" width="150" align="center">
                                                    <template #default="{ row }">
                                                        <el-input-number v-model="row.price" :min="0" :precision="2" size="small" style="width: 100%" />
                                                    </template>
                                                </el-table-column>
                                                <el-table-column :label="t('scoreMall.goods.Stock')" width="150" align="center">
                                                    <template #default="{ row }">
                                                        <el-input-number v-model="row.stock" :min="0" size="small" style="width: 100%" />
                                                    </template>
                                                </el-table-column>
                                            </el-table>
                                        </div>
                                    </div>
                                </el-card>
                            </div>
                        </el-tab-pane>
                    </el-tabs>
                </el-form>
            </div>
        </el-scrollbar>
        <template #footer>
            <div class="dialog-footer">
                <el-button @click="baTable.toggleForm('')">{{ t('Cancel') }}</el-button>
                <el-button v-blur :loading="baTable.form.submitLoading" @click="onSubmit" type="primary">
                    <Icon name="el-icon-Check" />
                    {{ t('Save') }}
                </el-button>
            </div>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { inject, reactive, ref, onMounted, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import FormItem from '/@/components/formItem/index.vue'
import Icon from '/@/components/icon/index.vue'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'
import { baTableApi } from '/@/api/common'
import { url as categoryUrl } from '/@/api/backend/scoreMall/category'
import { ElMessage, ElMessageBox } from 'element-plus'

defineOptions({
    name: 'scoreMall/goods/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()
const activeTab = ref('basic')
const categoryList = ref<any[]>([])
const specList = ref<any[]>([])
const skuList = ref<any[]>([])
const batchData = ref({
    price: 0,
    stock: 0,
})

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    category_id: [buildValidatorData({ name: 'required', title: t('scoreMall.goods.category_id') })],
    name: [
        buildValidatorData({ name: 'required', title: t('scoreMall.goods.name') }),
        { max: 100, message: t('scoreMall.goods.name') + '长度不能超过100个字符', trigger: 'blur' },
    ],
    image: [buildValidatorData({ name: 'required', title: t('scoreMall.goods.image') })],
    images: [buildValidatorData({ name: 'required', title: t('scoreMall.goods.images') })],
})

// 添加规格属性
const addSpec = () => {
    specList.value.push({
        name: '',
        label: '',
        values: [],
    })
}

// 删除规格属性
const removeSpec = (index: number) => {
    specList.value.splice(index, 1)
    skuList.value = []
}

// 更新规格标签（与名称一致）
const updateSpecLabel = (index: number) => {
    specList.value[index].label = specList.value[index].name
}

// 添加规格值
const addSpecValue = (specIndex: number) => {
    ElMessageBox.prompt(t('scoreMall.goods.Please input specification value'), t('scoreMall.goods.Add specification value'), {
        confirmButtonText: t('Confirm'),
        cancelButtonText: t('Cancel'),
        inputPattern: /.+/,
        inputErrorMessage: t('scoreMall.goods.Specification value cannot be empty'),
    })
        .then(({ value }) => {
            if (value && value.trim()) {
                specList.value[specIndex].values.push({ name: value.trim() })
            }
        })
        .catch(() => {})
}

// 删除规格值
const removeSpecValue = (specIndex: number, valueIndex: number) => {
    specList.value[specIndex].values.splice(valueIndex, 1)
    skuList.value = []
}

// 生成SKU（笛卡尔积）
const generateSku = () => {
    // 验证规格属性
    for (let i = 0; i < specList.value.length; i++) {
        const spec = specList.value[i]
        if (!spec.name || !spec.name.trim()) {
            ElMessage.warning(t('scoreMall.goods.Please input specification name'))
            return
        }
        if (!spec.values || spec.values.length === 0) {
            ElMessage.warning(t('scoreMall.goods.Please add specification value'))
            return
        }
    }

    // 生成笛卡尔积
    const combinations: any[][] = []
    const generateCombinations = (index: number, current: any[]) => {
        if (index === specList.value.length) {
            combinations.push([...current])
            return
        }

        const spec = specList.value[index]
        for (const value of spec.values) {
            current.push({
                spec_id: spec.id || 0,
                spec_name: spec.name,
                value_id: value.id || 0,
                value_name: value.name,
            })
            generateCombinations(index + 1, current)
            current.pop()
        }
    }

    generateCombinations(0, [])

    // 保存现有SKU数据（用于合并）
    const existingSkus = [...skuList.value]

    // 生成SKU列表
    skuList.value = combinations.map((combo) => {
        // 检查是否已存在相同的SKU（通过规格值匹配）
        const existingSku = existingSkus.find((sku) => {
            if (!sku.spec_values || sku.spec_values.length !== combo.length) return false
            const skuSpecs = sku.spec_values.map((sv: any) => `${sv.spec_name}:${sv.value_name}`).sort().join(',')
            const comboSpecs = combo.map((item) => `${item.spec_name}:${item.value_name}`).sort().join(',')
            return skuSpecs === comboSpecs
        })

        if (existingSku) {
            // 保留现有SKU的数据，但更新规格值引用
            return {
                ...existingSku,
                spec_values: combo,
            }
        }

        return {
            spec_values: combo,
            price: baTable.form.items!.price || 0,
            stock: 0,
        }
    })

    ElMessage.success(t('scoreMall.goods.SKU generated successfully'))
}

// 批量设置SKU
const batchSetSku = () => {
    if (skuList.value.length === 0) {
        ElMessage.warning(t('scoreMall.goods.Please generate SKU first'))
        return
    }

    skuList.value.forEach((sku) => {
        if (batchData.value.price > 0) {
            sku.price = batchData.value.price
        }
        if (batchData.value.stock > 0) {
            sku.stock = batchData.value.stock
        }
    })

    ElMessage.success(t('scoreMall.goods.Batch set successfully'))
}

// 提交表单
const onSubmit = async () => {
    if (!formRef.value) return

    await formRef.value.validate(async (valid: boolean) => {
        if (valid) {
            // 如果有规格属性，必须有SKU
            if (specList.value.length > 0 && skuList.value.length === 0) {
                ElMessage.warning(t('scoreMall.goods.Please generate SKU first'))
                return
            }

            // 计算总库存
            const totalStock = skuList.value.reduce((sum, sku) => sum + (sku.stock || 0), 0)
            baTable.form.items!.stock = totalStock

            // 如果没有规格，使用基础价格
            if (skuList.value.length === 0) {
                baTable.form.items!.price = baTable.form.items!.price || 0
            } else {
                // 使用最低SKU价格作为基础价格
                const minPrice = Math.min(...skuList.value.map((sku) => sku.price || 0))
                baTable.form.items!.price = minPrice
            }

            // 将规格和SKU数据附加到表单数据
            const formData = {
                ...baTable.form.items,
                specs: specList.value,
                skus: skuList.value,
            }

            // 更新表单数据
            Object.assign(baTable.form.items!, formData)

            // 使用 baTable 的 API 提交数据
            baTable.form.submitLoading = true
            const operate = baTable.form.operate!.replace(baTable.form.operate![0], baTable.form.operate![0].toLowerCase())
            baTable.api
                .postData(operate, baTable.form.items!)
                .then((res) => {
                    baTable.onTableHeaderAction('refresh', {})
                    baTable.form.operateIds?.shift()
                    if (baTable.form.operateIds!.length > 0) {
                        baTable.toggleForm('Edit', baTable.form.operateIds)
                    } else {
                        baTable.toggleForm('')
                    }
                })
                .catch((error) => {
                    console.error(error)
                })
                .finally(() => {
                    baTable.form.submitLoading = false
                })
        }
    })
}

// 加载商品分类列表
const loadCategoryList = async () => {
    const categoryApi = new baTableApi(categoryUrl())
    const res = await categoryApi.index({ limit: 1000 })
    if (res.data && res.data.list) {
        categoryList.value = res.data.list
    }
}

// 监听表单打开，重置数据并刷新分类列表
watch(
    () => baTable.form.operate,
    async (val) => {
        if (val === 'Add' || val === 'Edit') {
            // 重新加载分类列表，确保数据是最新的
            await loadCategoryList()
            
            if (val === 'Add') {
                specList.value = []
                skuList.value = []
                batchData.value = { price: 0, stock: 0 }
                activeTab.value = 'basic'
            }
        }
    },
    { immediate: true }
)

// 编辑数据加载完成后，设置规格和SKU数据
baTable.after.getEditData = () => {
    if (baTable.form.items && baTable.form.items.specs) {
        specList.value = baTable.form.items.specs || []
    }
    if (baTable.form.items && baTable.form.items.skus) {
        skuList.value = (baTable.form.items.skus || []).map((sku: any) => {
            return {
                ...sku,
                spec_values: typeof sku.spec_values === 'string' ? JSON.parse(sku.spec_values) : sku.spec_values,
            }
        })
    }
}

onMounted(async () => {
    // 初始加载商品分类列表
    await loadCategoryList()
})
</script>

<style scoped lang="scss">
.goods-form-dialog {
    :deep(.el-dialog__body) {
        padding: 24px 32px;
    }
}

.goods-form-container {
    padding: 0;
    background: #fff;
}

.goods-tabs {
    :deep(.el-tabs__header) {
        margin: 0 0 32px 0;
        background: #fff;
        border-bottom: 1px solid #e4e7ed;
    }

    :deep(.el-tabs__nav-wrap) {
        &::after {
            display: none;
        }
    }

    :deep(.el-tabs__item) {
        height: 52px;
        line-height: 52px;
        font-size: 15px;
        font-weight: 500;
        color: #606266;
        padding: 0 32px;
        border-bottom: 2px solid transparent;
        transition: all 0.3s;
        margin-right: 12px;

        &:hover {
            color: #409eff;
        }

        &.is-active {
            color: #409eff;
            border-bottom-color: #409eff;
            font-weight: 600;
        }
    }

    :deep(.el-tabs__content) {
        padding: 0;
    }
}

.tab-content {
    padding: 0;
    min-height: 450px;
}

.basic-info-content {
    padding: 12px 0;
}

.details-content {
    padding: 0;
    
    .info-card {
        :deep(.el-card__body) {
            padding: 24px 20px;
        }
    }
    
    :deep(.el-form-item) {
        margin-bottom: 0;
    }
    
    :deep(.el-form-item__label) {
        align-items: flex-start;
        padding-top: 8px;
    }
    
    :deep(.el-form-item__content) {
        min-height: 400px;
    }
}

.form-section {
    display: flex;
    flex-direction: column;
    gap: 28px;
    height: 100%;
}

.form-section-left {
    padding-right: 16px;
}

.form-section-right {
    padding-left: 16px;
}

.info-card {
    border: 1px solid #e4e7ed;
    border-radius: 8px;
    background: #fafbfc;
    height: 100%;

    :deep(.el-card__header) {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-bottom: 1px solid #e4e7ed;
        padding: 16px 20px;
    }

    :deep(.el-card__body) {
        padding: 24px 20px;
    }
}

.info-card-header {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    font-size: 14px;
    color: #303133;
}

.details-content {
    padding: 0;
    
    .info-card {
        :deep(.el-card__body) {
            padding: 24px 20px;
        }
    }
    
    :deep(.el-form-item) {
        margin-bottom: 0;
    }
}

:deep(.el-form-item) {
    margin-bottom: 24px;
}

:deep(.el-form-item__label) {
    font-weight: 500;
    color: #303133;
    font-size: 14px;
    line-height: 1.6;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    padding-right: 12px;
}

:deep(.required-label .el-form-item__label) {
    &::before {
        content: '*';
        color: #f56c6c;
        margin-right: 4px;
        font-weight: 600;
    }
}

:deep(.el-input__wrapper) {
    border-radius: 6px;
    transition: all 0.3s;
    box-shadow: 0 0 0 1px #dcdfe6 inset;
    padding: 8px 12px;

    &:hover {
        box-shadow: 0 0 0 1px #c0c4cc inset;
    }

    &.is-focus {
        box-shadow: 0 0 0 1px #409eff inset;
    }
}

:deep(.el-select) {
    .el-input__wrapper {
        cursor: pointer;
    }
}

:deep(.el-input-number) {
    width: 100%;

    .el-input__wrapper {
        width: 100%;
    }
}

:deep(.el-textarea__inner) {
    border-radius: 6px;
    transition: all 0.3s;
    padding: 8px 12px;

    &:hover {
        border-color: #c0c4cc;
    }

    &:focus {
        border-color: #409eff;
    }
}

.form-card {
    border: 1px solid #e4e7ed;
    border-radius: 8px;
    margin-bottom: 0;

    :deep(.el-card__header) {
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        border-bottom: 1px solid #e4e7ed;
        padding: 15px 20px;
    }

    :deep(.el-card__body) {
        padding: 20px;
    }
}

.card-header {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    font-size: 15px;
    color: #303133;

    .header-btn {
        margin-left: auto;
    }
}

.spec-item-card {
    border: 1px solid #e4e7ed;
    border-radius: 6px;
    padding: 16px;
    margin-bottom: 15px;
    background: #fafbfc;
    transition: all 0.3s;

    &:hover {
        border-color: #409eff;
        box-shadow: 0 2px 8px rgba(64, 158, 255, 0.1);
    }

    &:last-child {
        margin-bottom: 0;
    }
}

.spec-item-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;

    .spec-name-input {
        flex: 1;
    }
}

.spec-values-section {
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px dashed #dcdfe6;
}

.spec-values-label {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 10px;
    font-size: 13px;
    color: #606266;
    font-weight: 500;
}

.spec-values-container {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
}

.spec-value-tag {
    margin: 0;
    border-radius: 4px;
    padding: 4px 10px;
}

.add-value-btn {
    border: 1px dashed #dcdfe6;
    border-radius: 4px;
    padding: 4px 12px;
    height: auto;
    line-height: 1.5;
}

.empty-state {
    padding: 40px 0;
    text-align: center;
}

.sku-card {
    :deep(.el-card__header) {
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    }
}

.batch-set-card {
    background: #f8f9fa;
    border: 1px dashed #d3d4d6;
    margin-bottom: 15px;

    :deep(.el-card__body) {
        padding: 15px;
    }
}

.batch-set-header {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    font-size: 14px;
    color: #606266;
    margin-bottom: 12px;
}

.batch-set-content {
    display: flex;
    align-items: flex-end;
    gap: 15px;
    flex-wrap: wrap;
}

.sku-table-wrapper {
    margin-top: 15px;
}

.spec-display {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.spec-display-tag {
    margin: 0;
    border-radius: 4px;
}

.dialog-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

// 响应式布局
@media (max-width: 1400px) {
    .goods-form-dialog {
        :deep(.el-dialog) {
            width: 98% !important;
        }
    }
}
</style>
