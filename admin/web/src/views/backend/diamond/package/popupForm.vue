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
                    <el-form-item prop="name" :label="t('diamond.package.name')">
                        <el-input
                            v-model="baTable.form.items!.name"
                            type="string"
                            :placeholder="t('diamond.package.Please input field', { field: t('diamond.package.name') })"
                        ></el-input>
                    </el-form-item>
                    <el-form-item prop="apple_product_id" :label="t('diamond.package.appleProductId')">
                        <el-input
                            v-model="baTable.form.items!.apple_product_id"
                            maxlength="128"
                            show-word-limit
                            clearable
                            :placeholder="t('diamond.package.appleProductIdPlaceholder')"
                        />
                    </el-form-item>
                    <el-form-item prop="pay_amount" :label="t('diamond.package.pay_amount')">
                        <el-input-number v-model="baTable.form.items!.pay_amount" :min="0" :precision="2" :step="0.01" @change="onPayAmountChange" />
                    </el-form-item>
                    <el-form-item prop="diamond_amount" :label="t('diamond.package.diamond_amount')">
                        <el-input-number v-model="baTable.form.items!.diamond_amount" :min="0" :disabled="true" />
                        <el-text class="mx-1" type="info" size="small">{{ t('diamond.package.Auto calc by pay amount') }}</el-text>
                    </el-form-item>
                    <el-form-item prop="bonus_diamond" :label="t('diamond.package.bonus_diamond')">
                        <el-input-number v-model="baTable.form.items!.bonus_diamond" :min="0" />
                    </el-form-item>
                    <el-form-item prop="total_diamond" :label="t('diamond.package.total_diamond')">
                        <el-input-number v-model="baTable.form.items!.total_diamond" :min="0" :disabled="true" />
                        <el-text class="mx-1" type="info" size="small">(自动计算：钻石数量 + 赠送钻石)</el-text>
                    </el-form-item>
                    <el-form-item prop="weigh" :label="t('diamond.package.weigh')">
                        <el-input-number v-model="baTable.form.items!.weigh" :min="0" />
                    </el-form-item>
                    <FormItem
                        prop="status"
                        :label="t('diamond.package.status')"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{
                            border: true,
                            content: { disable: t('diamond.package.Disable'), enable: t('diamond.package.Enable') },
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
import { getCashRatio } from '/@/api/backend/diamond/package'

defineOptions({
    name: 'diamond/package/popupForm',
})

const { t } = useI18n()
const config = useConfig()
const baTable = inject('baTable') as baTableClass

const formRef = ref()
/** 现金-钻石转换比例：1元对应钻石数 */
const diamondCashRatio = ref(10)

// 打开表单时获取转换比例
watch(
    () => baTable.form.operate,
    (operate) => {
        if (operate === 'Add' || operate === 'Edit') {
            getCashRatio().then((res) => {
                diamondCashRatio.value = res?.data?.diamond_cash_ratio ?? 10
            })
        }
    },
    { immediate: true }
)

// 根据支付金额自动计算钻石数量
function onPayAmountChange() {
    if (!baTable.form.items) return
    const payAmount = Number(baTable.form.items.pay_amount)
    if (typeof payAmount === 'number' && !isNaN(payAmount) && payAmount >= 0) {
        baTable.form.items.diamond_amount = Math.floor(payAmount * diamondCashRatio.value)
    }
}

// 监听支付金额变化，自动计算钻石数量（仅用户修改时触发，编辑时不覆盖原有钻石数）
watch(() => baTable.form.items?.pay_amount, () => onPayAmountChange())

// 监听钻石数量和赠送钻石变化，自动计算总钻石数量
watch(
    () => [baTable.form.items?.diamond_amount, baTable.form.items?.bonus_diamond],
    ([diamondAmount, bonusDiamond]) => {
        if (baTable.form.items && typeof diamondAmount === 'number' && typeof bonusDiamond === 'number') {
            baTable.form.items.total_diamond = (diamondAmount || 0) + (bonusDiamond || 0)
        }
    },
    { immediate: true }
)

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    name: [
        buildValidatorData({ name: 'required', title: t('diamond.package.name') }),
        { max: 100, message: t('diamond.package.name') + '长度不能超过100个字符', trigger: 'blur' },
    ],
    apple_product_id: [
        { max: 128, message: t('diamond.package.appleProductIdMax'), trigger: 'blur' },
    ],
    pay_amount: [buildValidatorData({ name: 'required', title: t('diamond.package.pay_amount') })],
    diamond_amount: [buildValidatorData({ name: 'required', title: t('diamond.package.diamond_amount') })],
    bonus_diamond: [buildValidatorData({ name: 'integer', title: t('diamond.package.bonus_diamond') })],
    weigh: [buildValidatorData({ name: 'integer', title: t('diamond.package.weigh') })],
    status: [buildValidatorData({ name: 'required', title: t('diamond.package.status') })],
})
</script>

<style scoped lang="scss"></style>
