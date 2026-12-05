import { ref } from 'vue'
import { ElMessage } from 'element-plus'
import { create_recharge_order, type RechargeType } from '@/api/recharge'
import {
  buildPcPayPayload,
  handlePayResponse,
  extractQrImageSrc,
  rechargeBizType
} from '@/utils/rechargePay'

export function useDesktopRechargePay() {
  const qrVisible = ref(false)
  const qrSrc = ref('')
  const qrOrderNo = ref('')
  const qrPayType = ref('')
  const qrBizType = ref('recharge')
  const submitting = ref(false)

  const openQrPay = (data: Record<string, unknown>, rechargeType: RechargeType) => {
    const src = extractQrImageSrc(data)
    const orderNo = String(data.order_no ?? data.orderNo ?? '')
    const pt = String(data.pay_type ?? data.payType ?? 'wechat')
    if (!src || !orderNo) {
      ElMessage.error('未识别支付参数，请稍后重试')
      return false
    }
    qrSrc.value = src
    qrOrderNo.value = orderNo
    qrPayType.value = pt
    qrBizType.value = rechargeBizType(rechargeType)
    qrVisible.value = true
    return true
  }

  const submitRechargeOrder = async (payload: {
    recharge_type: RechargeType
    pay_type: 'wechat' | 'alipay'
    package_id?: number
    amount?: number
  }) => {
    submitting.value = true
    try {
      const data = (await create_recharge_order({
        recharge_type: payload.recharge_type,
        pay_type: payload.pay_type,
        ...buildPcPayPayload('#/profile/wallet'),
        ...(payload.package_id != null ? { package_id: Number(payload.package_id) } : {}),
        ...(payload.amount != null ? { amount: payload.amount } : {})
      })) as unknown as Record<string, unknown>

      const result = handlePayResponse(data)
      if (result === 'qr') {
        openQrPay(data, payload.recharge_type)
        return true
      }
      if (result === 'redirect') return true
      ElMessage.error('未识别支付参数，请稍后重试')
      return false
    } finally {
      submitting.value = false
    }
  }

  return {
    qrVisible,
    qrSrc,
    qrOrderNo,
    qrPayType,
    qrBizType,
    submitting,
    submitRechargeOrder,
    openQrPay
  }
}
