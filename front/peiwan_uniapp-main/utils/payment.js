// 小程序微信支付、App 微信/支付宝、App iOS 苹果内购



import { toast } from './common.js'

import api from '@/api/api.js'

import {

	getAppleProductIdFromPayRes,

	extractApplePaymentVerifyData,

	extractAppleTransactionFromPaymentResult,

	requestAppleStoreProducts,

	buildAppleIapOrderInfo,

	buildAppleIapVerifyPayload,

	hasApplePaymentCredential,

	hasAppleIapVerifyPayload,

	finishAppleIapTransaction,

	getAppleIapChannel,

	isApplePaymentUserCancelled,

	isAppleOrderAlreadyPaidError,

	isAppleIapProductNotFoundError,

	getAppleIapFailToastMessage,

	restoreAppleIapTransactions,

	pickAppleTransactionForOrder,

	iapPayLog

} from './iap.js'



/**

 * 将苹果支付凭证提交 /api/income/iapVerify 校验并发货

 */

const verifyApplePayment = async (payRes, paymentResult) => {

	const verify = extractApplePaymentVerifyData(paymentResult)

	const body = buildAppleIapVerifyPayload(payRes, paymentResult)



	iapPayLog('verify.start', {

		order_no: body.order_no,

		hasReceipt: !!body.transaction_receipt,

		receiptLen: body.transaction_receipt?.length || 0,

		hasSignedTransaction: !!body.signed_transaction,

		jwsLen: body.signed_transaction?.length || 0,

		transaction_id: body.transaction_id || verify.transactionId,

		environment: body.environment || '(auto)'

	})



	if (!body.order_no) {

		throw new Error('缺少充值订单号 order_no，请确认下单接口已返回 order_no')

	}



	if (!hasAppleIapVerifyPayload(body)) {

		const err = new Error(

			'未获取到苹果支付凭证：需要 transaction_receipt（StoreKit1）或 signed_transaction（StoreKit2 JWS）'

		)

		err.code = 'NO_IAP_CREDENTIAL'

		throw err

	}



	try {

		iapPayLog('verify.iapVerify.request', {

			order_no: body.order_no,

			transaction_id: body.transaction_id,

			hasReceipt: !!body.transaction_receipt,

			hasJws: !!body.signed_transaction

		})

		const res = await api.iapVerify(body)

		iapPayLog('verify.iapVerify.ok', res)

		return res

	} catch (e) {

		iapPayLog('verify.iapVerify.fail', {

			message: e?.message,

			bizCode: e?.bizCode,

			bizMsg: e?.bizMsg,

			bizResponse: e?.bizResponse

		})

		if (isAppleOrderAlreadyPaidError(e)) {

			return { code: 1, msg: '已支付' }

		}

		const tip =

			e?.bizMsg ||

			e?.message ||

			'苹果支付校验失败，请把控制台 [iap-pay] 日志发给后端排查'

		const err = new Error(tip)

		err.bizCode = e?.bizCode

		err.bizResponse = e?.bizResponse

		throw err

	}

}



/** 服务端校验 + finishTransaction */

async function completeAppleIapFlow(payRes, paymentEvent, orderInfo) {

	iapPayLog('complete.start', {

		orderNo: payRes?.order_no,

		productid: orderInfo?.productid,

		username: orderInfo?.username

	})



	const verify = extractApplePaymentVerifyData(paymentEvent)

	iapPayLog('complete.credentials', {

		receiptLen: verify.transactionReceipt ? verify.transactionReceipt.length : 0,

		jwsLen: verify.signedPayload ? verify.signedPayload.length : 0,

		transactionId: verify.transactionId,

		productId: verify.productId

	})



	if (!hasApplePaymentCredential(paymentEvent)) {

		throw new Error('无支付凭证（transaction_receipt 或 signed_transaction）')

	}



	let serverRes

	try {

		serverRes = await verifyApplePayment(payRes, paymentEvent)

	} catch (e) {

		if (isAppleOrderAlreadyPaidError(e)) {

			serverRes = { code: 1, msg: '已支付' }

		} else {

			throw e

		}

	}



	// 消耗型内购：服务端发货后必须 finishTransaction，否则会卡在队列重复弹窗

	const shouldFinish =

		orderInfo.manualFinishTransaction !== false ||

		(serverRes &&

			typeof serverRes === 'object' &&

			serverRes.data &&

			(serverRes.data.need_finish_transaction === true ||

				serverRes.data.need_finish === true ||

				serverRes.data.needFinishTransaction === true))



	iapPayLog('complete.finish?', { shouldFinish, manualFinishTransaction: orderInfo.manualFinishTransaction })



	if (shouldFinish) {

		const tx = extractAppleTransactionFromPaymentResult(paymentEvent)

		if (tx) {

			try {

				const ch = await getAppleIapChannel()

				await finishAppleIapTransaction(ch, tx)

				iapPayLog('complete.finish.ok')

			} catch (fe) {

				iapPayLog('complete.finish.warn', fe)

			}

		} else {

			iapPayLog('complete.finish.skip', 'no transaction object')

		}

	}



	return paymentEvent

}



/**

 * fail 回调：可能已付款（optimize / 从 App Store 返回），尝试凭证补单 + restore

 */

async function tryRecoverApplePaymentAfterFail(payRes, failEvent, orderInfo, productid) {

	iapPayLog('recover.start', failEvent)



	if (hasApplePaymentCredential(failEvent)) {

		iapPayLog('recover.fromFailPayload')

		try {

			await completeAppleIapFlow(payRes, failEvent, orderInfo)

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

		if (matched) {

			iapPayLog('recover.fromRestore')

			await completeAppleIapFlow(payRes, matched, orderInfo)

			return matched

		}

		iapPayLog('recover.noMatch')

	} catch (e) {

		iapPayLog('recover.restore.error', e)

	}



	return null

}



/**

 * App iOS 苹果内购

 */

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

		iapPayLog('iap.begin', { productid, payRes: res })



		if (!productid) {

			toast('缺少苹果商品ID')

			reject(new Error('缺少苹果商品ID'))

			return

		}



		const orderInfo = buildAppleIapOrderInfo(res, productid)

		iapPayLog('iap.orderInfo', orderInfo)



		const runPay = () => {

			iapPayLog('iap.requestPayment')

			uni.requestPayment({

				provider: 'appleiap',

				orderInfo,

				success: async (event) => {

					try {

						iapPayLog('iap.success', event)

						await completeAppleIapFlow(res, event, orderInfo)

						resolve(event)

					} catch (e) {

						iapPayLog('iap.success.complete.error', e)

						if (isAppleOrderAlreadyPaidError(e)) {

							resolve(event)

							return

						}

						toast(e?.message || '苹果票据校验失败')

						reject(e)

					}

				},

				fail: async (event) => {

					try {

						iapPayLog('iap.fail', event)

						const errMsg = event?.errMsg || event?.message || ''

						iapPayLog('iap.fail.errMsg', errMsg)



						if (isApplePaymentUserCancelled(event)) {

							iapPayLog('iap.fail.cancelled')

							toast('已取消支付')

							reject(event)

							return

						}



						const recovered = await tryRecoverApplePaymentAfterFail(

							res,

							event,

							orderInfo,

							productid

						)

						if (recovered) {

							iapPayLog('iap.fail.recovered')

							resolve(recovered)

							return

						}



						const tip = getAppleIapFailToastMessage(event)

						iapPayLog('iap.fail.final', { tip, isProductNotFound: isAppleIapProductNotFoundError(event) })

						toast(tip)

						reject(event)

					} catch (outer) {

						iapPayLog('iap.fail.outer', outer)

						toast(outer?.message || '支付处理异常')

						reject(outer)

					}

				}

			})

		}



		iapPayLog('iap.prepareProducts.sk1', [productid])

		requestAppleStoreProducts([productid])

			.then(() => {

				iapPayLog('iap.productsReady')

				runPay()

			})

			.catch((e) => {

				iapPayLog('iap.prepare.error', e, productid)

				if (isAppleIapProductNotFoundError(e)) {

					toast('苹果商品未在 App Store 注册，请检查 apple_product_id')

				} else {

					toast(e?.message || e?.errMsg || '苹果商品拉取失败')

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



export { payment, verifyApplePayment, paymentAppleIap }


