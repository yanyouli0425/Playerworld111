import { ref } from 'vue'
import { ElMessage } from 'element-plus'
import {
  extractPayOrderNo,
  extractQrImageSrc,
  handlePayResponse,
  redirectPay,
  resolvePayBizType
} from '@/utils/rechargePay'

export type OrderPayBizType = 'score_mall' | 'team' | 'game_zone'

export function useDesktopOrderPay() {
  const qrVisible = ref(false)
  const qrSrc = ref('')
  const qrOrderNo = ref('')
  const qrPayType = ref('')
  const qrBizType = ref('')

  let onSuccessCallback: (() => void | Promise<void>) | null = null

  const openQrPay = (
    data: Record<string, unknown>,
    bizType: OrderPayBizType,
    payType: string,
    fallbackOrderId?: string | number
  ) => {
    const src = extractQrImageSrc(data)
    const orderNo = extractPayOrderNo(data, fallbackOrderId)
    const pt = String(data.pay_type ?? data.payType ?? payType)
    const bt = resolvePayBizType(data, bizType)
    if (!src || !orderNo) {
      ElMessage.error('未识别支付参数，请稍后重试')
      return false
    }
    qrSrc.value = src
    qrOrderNo.value = orderNo
    qrPayType.value = pt
    qrBizType.value = bt
    qrVisible.value = true
    return true
  }

  /**
   * 处理微信/支付宝 PC 支付响应：二维码弹窗轮询，或跳转支付宝表单
   * @returns true 已进入支付流程；false 需提示错误
   */
  const processThirdPartyPay = (
    payRes: Record<string, unknown>,
    options: {
      bizType: OrderPayBizType
      payType: string
      orderId?: string | number
      onSuccess: () => void | Promise<void>
    }
  ): boolean => {
    onSuccessCallback = options.onSuccess
    const result = handlePayResponse(payRes)
    if (result === 'qr') {
      return openQrPay(payRes, options.bizType, options.payType, options.orderId)
    }
    if (result === 'redirect') {
      redirectPay(payRes)
      const orderNo = extractPayOrderNo(payRes, options.orderId)
      if (orderNo) {
        qrOrderNo.value = orderNo
        qrPayType.value = options.payType
        qrBizType.value = resolvePayBizType(payRes, options.bizType)
        qrVisible.value = true
        qrSrc.value = ''
        return true
      }
      ElMessage.info('已打开支付页面，请完成支付后返回')
      return true
    }
    ElMessage.error('未识别支付参数，请稍后重试')
    return false
  }

  const onQrPaySuccess = async () => {
    if (onSuccessCallback) await onSuccessCallback()
  }

  return {
    qrVisible,
    qrSrc,
    qrOrderNo,
    qrPayType,
    qrBizType,
    processThirdPartyPay,
    onQrPaySuccess
  }
}
