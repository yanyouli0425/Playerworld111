// 小程序微信支付、App 微信/支付宝、App iOS 苹果内购（StoreKit 2 JWS → asnV2）

import { toast } from './common.js'
import api from '@/api/api.js'
import {
	getAppleProductIdFromPayRes,
	extractApplePaymentVerifyData,
	extractAppleSignedPayload,
	extractAppleTransactionFromPaymentResult,
	prepareAppleStoreKit2Payment,
	requestAppleIapPayment,
	buildAppleIapOrderInfo,
	finishAppleIapTransaction,
	getAppleIapChannel,
	isApplePaymentUserCancelled,
	isAppleOrderAlreadyPaidError,
	isAppleIapProductNotFoundError,
	getAppleIapFailToastMessage,
	hasApplePaymentCredential,
	restoreAppleIapTransactions,
	pickAppleTransactionForOrder,
	iapPayLog
} from './iap.js'

/**
 * 仅 StoreKit2 JWS → /api/appleNotify/asnV2（后端 asnV2）
 */
const verifyApplePaymentJws = async (payRes, paymentResult) => {
	const verify = extractApplePaymentVerifyData(paymentResult)
	const jws = verify.signedPayload
	const orderId = payRes?.order_id ?? payRes?.id ?? payRes?.recharge_order_id
	const orderNo = payRes?.order_no ?? payRes?.orderNo
	const productid = verify.productId || getAppleProductIdFromPayRes(payRes)

	iapPayLog('verify.jws.start', {
		orderId,
		orderNo,
		productid,
		jwsLen: jws?.length || 0,
		hasReceiptOnly: !jws && !!verify.transactionReceipt,
		transactionId: verify.transactionId
	})

	if (!jws) {
		if (verify.transactionReceipt) {
			const err = new Error(
				'当前仅返回 StoreKit1 收据(transactionReceipt)，未获取 JWS。请用 HBuilder 3.5.1+ 重新打含 Apple IAP 的自定义基座，并确保支付前 requestOrder 成功'
			)
			err.code = 'SK1_RECEIPT_ONLY'
			throw err
		}
		throw new Error('未获取到苹果 JWS 凭证')
	}

	const body = {
		signedPayload: jws,
		signed_payload: jws,
		signedTransactionInfo: jws,
		order_id: orderId,
		order_no: orderNo,
		productid,
		transaction_id: verify.transactionId,
		transactionIdentifier: verify.transactionId
	}

	try {
		iapPayLog('verify.asnV2.request', { orderId, orderNo, productid, jwsLen: jws.length })
		const res = await api.appleNotifyAsnV2(body)
		iapPayLog('verify.asnV2.ok', res)
		return res
	} catch (e) {
		iapPayLog('verify.asnV2.fail', {
			message: e?.message,
			bizCode: e?.bizCode,
			bizMsg: e?.bizMsg,
			bizResponse: e?.bizResponse
		})
		if (isAppleOrderAlreadyPaidError(e)) {
			return { code: 1, msg: '已支付' }
		}
		throw e
	}
}

async function completeAppleIapFlow(payRes, paymentEvent, orderInfo, channel) {
	iapPayLog('complete.start', {
		orderNo: payRes?.order_no,
		productid: orderInfo?.productid
	})

	const verify = extractApplePaymentVerifyData(paymentEvent)
	iapPayLog('complete.credentials', {
		isStoreKit2: verify.isStoreKit2,
		jwsLen: verify.signedPayload?.length || 0,
		hasReceipt: !!verify.transactionReceipt,
		transactionId: verify.transactionId
	})

	let serverRes
	try {
		serverRes = await verifyApplePaymentJws(payRes, paymentEvent)
	} catch (e) {
		if (isAppleOrderAlreadyPaidError(e)) {
			serverRes = { code: 1, msg: '已支付' }
		} else {
			throw e
		}
	}

	if (orderInfo.manualFinishTransaction !== false) {
		const tx = extractAppleTransactionFromPaymentResult(paymentEvent)
		if (tx) {
			try {
				const ch = channel || (await getAppleIapChannel())
				await finishAppleIapTransaction(ch, tx)
				iapPayLog('complete.finish.ok')
			} catch (fe) {
				iapPayLog('complete.finish.warn', fe)
			}
		}
	}

	return paymentEvent
}

async function tryRecoverApplePaymentAfterFail(payRes, failEvent, orderInfo, productid, channel) {
	iapPayLog('recover.start')

	if (hasApplePaymentCredential(failEvent)) {
		try {
			await completeAppleIapFlow(payRes, failEvent, orderInfo, channel)
			return failEvent
		} catch (e) {
			iapPayLog('recover.fromFailPayload.error', e)
		}
	}

	try {
		const txs = await restoreAppleIapTransactions({
			manualFinishTransaction: orderInfo.manualFinishTransaction
		})
		const matched = pickAppleTransactionForOrder(txs, {
			productid,
			username: orderInfo.username
		})
		if (matched && extractAppleSignedPayload(matched)) {
			await completeAppleIapFlow(payRes, matched, orderInfo, channel)
			return matched
		}
	} catch (e) {
		iapPayLog('recover.error', e)
	}

	return null
}

const paymentAppleIap = (res) => {
	return new Promise((resolve, reject) => {
		let isApp = false
		// #ifdef APP-PLUS
		isApp = true
		// #endif
		if (!isApp) {
			toast('苹果内购仅支持 App')
			reject(new Error('苹果内购仅支持 App'))
			return
		}

		const productid = getAppleProductIdFromPayRes(res)
		iapPayLog('iap.begin', { productid, order_id: res?.order_id, order_no: res?.order_no })

		if (!productid) {
			toast('缺少苹果商品ID')
			reject(new Error('缺少苹果商品ID'))
			return
		}

		const orderInfo = buildAppleIapOrderInfo(res, productid)
		iapPayLog('iap.orderInfo', orderInfo)

		prepareAppleStoreKit2Payment([productid])
			.then(({ channel }) => {
				iapPayLog('iap.prepared')
				return requestAppleIapPayment(channel, orderInfo).then((event) => ({ event, channel }))
			})
			.then(async ({ event, channel }) => {
				iapPayLog('iap.success', event)
				await completeAppleIapFlow(res, event, orderInfo, channel)
				resolve(event)
			})
			.catch(async (e) => {
				iapPayLog('iap.error', e)

				if (isApplePaymentUserCancelled(e)) {
					toast('已取消支付')
					reject(e)
					return
				}

				const event = e?.paymentResult || e
				if (event && typeof event === 'object' && hasApplePaymentCredential(event)) {
					try {
						const channel = await getAppleIapChannel()
						await completeAppleIapFlow(res, event, orderInfo, channel)
						resolve(event)
						return
					} catch (inner) {
						iapPayLog('iap.error.recoverInline.fail', inner)
					}
				}

				try {
					const channel = await getAppleIapChannel()
					const recovered = await tryRecoverApplePaymentAfterFail(
						res,
						e,
						orderInfo,
						productid,
						channel
					)
					if (recovered) {
						resolve(recovered)
						return
					}
				} catch (re) {
					iapPayLog('iap.error.recover.fail', re)
				}

				if (isAppleIapProductNotFoundError(e)) {
					toast('苹果商品未在 App Store 注册，请检查 apple_product_id')
				} else {
					toast(e?.message || getAppleIapFailToastMessage(e))
				}
				reject(e)
			})
	})
}

const payment = (res) => {
	if (!res) return Promise.reject(new Error('无支付参数'))
	if (res.pay_type === 'appleiap' || res.pay_type === 'apple') {
		return paymentAppleIap(res)
	}
	return new Promise((resolve, reject) => {
		let orderInfo = res.pay_params
		if (res.pay_type == 'wechat' && typeof res.pay_params === 'string') {
			try {
				orderInfo = JSON.parse(res.pay_params)
			} catch {
				toast('支付参数异常')
				reject(new Error('pay_params 解析失败'))
				return
			}
		}
		uni.requestPayment({
			provider: res.pay_type == 'wechat' ? 'wxpay' : res.pay_type,
			orderInfo,
			success: (event) => resolve(event),
			fail: (event) => {
				toast('支付失败')
				reject(event)
			}
		})
	})
}

export { payment, verifyApplePaymentJws, paymentAppleIap }
