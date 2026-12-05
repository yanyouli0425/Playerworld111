/**
 * App 苹果内购（IAP）— 优先 StoreKit 2 / JWS（App Store Server API）
 * 流程：requestProduct → requestOrder（SK2 必需）→ plus.payment.request → asnV2(signedPayload)
 * @see https://uniapp.dcloud.io/tutorial/app-payment-aip.html
 */

export const IapTransactionState = {
  purchasing: '0',
  purchased: '1',
  failed: '2',
  restored: '3',
  deferred: '4'
}

/** 沙盒联调：控制台过滤 [iap-pay] */
export const IAP_PAY_DEBUG = true

const __iapDebug =
  typeof process !== 'undefined' &&
  process.env &&
  process.env.NODE_ENV === 'development'

function iapLog(...args) {
  if (__iapDebug) console.log('[iap]', ...args)
}

export function iapPayLog(step, ...args) {
  if (!IAP_PAY_DEBUG) return
  try {
    console.log(`[iap-pay][${step}]`, ...args)
  } catch (e) {
    console.log('[iap-pay][log-error]', step, e)
  }
}

/** 是否为 JWS 形态（eyJ 开头的三段式） */
export function isAppleJwsString(value) {
  if (typeof value !== 'string') return false
  const s = value.trim()
  if (!s.startsWith('eyJ')) return false
  const parts = s.split('.')
  return parts.length >= 3 && parts.every((p) => p.length > 0)
}

export function parsePayParams(payParams) {
  if (!payParams) return {}
  if (typeof payParams === 'object') return payParams
  try {
    return JSON.parse(payParams)
  } catch {
    return {}
  }
}

export function getAppleProductIdFromPayRes(res) {
  if (!res || typeof res !== 'object') return ''
  if (res.productid) return String(res.productid)
  if (res.apple_product_id) return String(res.apple_product_id)
  const extra = parsePayParams(res.pay_params)
  return String(extra.productid || extra.apple_product_id || extra.product_id || extra.productId || '')
}

function unwrapApplePaymentResult(result) {
  if (!result) return null
  if (typeof result === 'string') {
    return isAppleJwsString(result) ? { signedPayload: result } : { raw: result }
  }
  let r = result
  let depth = 0
  while (r && typeof r === 'object' && r.detail && typeof r.detail === 'object' && depth < 4) {
    r = r.detail
    depth += 1
  }
  return r
}

const JWS_FIELD_KEYS = [
  'signedPayload',
  'signedTransactionInfo',
  'signedRenewalInfo',
  'jwRepresentation',
  'transactionJWS',
  'transactionJws',
  'jwsRepresentation',
  'appStoreReceiptJws',
  'receiptDataJws'
]

function pickJwsFromObject(obj, depth = 0) {
  if (!obj || depth > 8) return ''
  if (typeof obj === 'string') {
    return isAppleJwsString(obj) ? obj.trim() : ''
  }
  if (typeof obj !== 'object') return ''

  for (const key of JWS_FIELD_KEYS) {
    const v = obj[key]
    if (typeof v === 'string' && isAppleJwsString(v)) return v.trim()
  }

  for (const key of Object.keys(obj)) {
    const lower = key.toLowerCase()
    if (lower.includes('signed') || lower.includes('jws') || lower.includes('jwrepresentation')) {
      const v = obj[key]
      if (typeof v === 'string' && isAppleJwsString(v)) return v.trim()
    }
  }

  for (const key of Object.keys(obj)) {
    const nested = pickJwsFromObject(obj[key], depth + 1)
    if (nested) return nested
  }
  return ''
}

/**
 * 提取 StoreKit 2 交易 JWS（signedPayload / signedTransactionInfo 等）
 */
export function extractAppleSignedPayload(result) {
  const r = unwrapApplePaymentResult(result)
  if (!r) return ''
  if (typeof r === 'string') return isAppleJwsString(r) ? r.trim() : ''
  return pickJwsFromObject(r)
}

export function extractApplePaymentVerifyData(result) {
  const r = unwrapApplePaymentResult(result)
  const signedPayload = extractAppleSignedPayload(result)

  if (!r || typeof r === 'string') {
    return {
      signedPayload,
      transactionReceipt: '',
      transactionId: '',
      productId: '',
      isStoreKit2: !!signedPayload
    }
  }

  const pay = r.payment && typeof r.payment === 'object' ? r.payment : null
  const tx = r.transaction || pay?.transaction || r.rawTransaction || pay?.rawTransaction

  const transactionReceipt = String(
    r.transactionReceipt ||
      r.receipt ||
      r.transaction_receipt ||
      (tx && (tx.transactionReceipt || tx.receipt)) ||
      ''
  ).trim()

  const transactionId = String(
    r.transactionIdentifier ||
      r.transactionId ||
      r.transaction_id ||
      (tx && (tx.transactionIdentifier || tx.transactionId)) ||
      ''
  ).trim()

  const productId = String(
    pay?.productid || pay?.productId || r.productid || r.productId || ''
  ).trim()

  return {
    signedPayload,
    transactionReceipt,
    transactionId,
    productId,
    isStoreKit2: !!signedPayload
  }
}

export function hasApplePaymentCredential(result) {
  return !!extractAppleSignedPayload(result)
}

export function isAppleIapProductNotFoundError(err) {
  if (!err) return false
  const msg = String(err.errMsg || err.message || err.msg || '').toLowerCase()
  return (
    msg.includes('订单的id不存在') ||
    msg.includes('订单不存在') ||
    msg.includes('invalid product') ||
    msg.includes('product not found') ||
    msg.includes('cannot find product') ||
    msg.includes('skerrordomain error 0')
  )
}

export function isAppleStoreKit2UnavailableError(err) {
  if (!err) return false
  const msg = String(err.errMsg || err.message || err.msg || '').toLowerCase()
  return (
    msg.includes('requestorder') ||
    msg.includes('storekit2') ||
    msg.includes('signedpayload') ||
    msg.includes('jws') ||
    msg.includes('无 jws') ||
    msg.includes('无支付凭证')
  )
}

export function getAppleIapFailToastMessage(err) {
  if (isAppleIapProductNotFoundError(err)) {
    return '苹果商品未在 App Store 注册，请检查 apple_product_id'
  }
  if (isAppleStoreKit2UnavailableError(err)) {
    return '当前包体未返回 StoreKit2 JWS，请使用最新 HBuilder 打自定义基座（含 Apple IAP）'
  }
  const raw = String(err?.errMsg || err?.message || err?.msg || '').trim()
  if (raw && !/^requestPayment:fail\b/i.test(raw)) {
    return raw.length > 80 ? `${raw.slice(0, 80)}…` : raw
  }
  return '支付未完成，请稍后查看钻石余额'
}

export function isAppleOrderAlreadyPaidError(err) {
  if (!err) return false
  const msg = String(err.message || err.msg || err.errMsg || '').toLowerCase()
  return (
    msg.includes('已支付') ||
    msg.includes('已处理') ||
    msg.includes('已完成') ||
    msg.includes('重复') ||
    msg.includes('already') ||
    msg.includes('paid') ||
    msg.includes('duplicate')
  )
}

export function isApplePaymentUserCancelled(err) {
  if (!err) return false
  const code = err.code != null ? Number(err.code) : NaN
  const errCode = err.errCode != null ? Number(err.errCode) : NaN
  const msg = String(err.errMsg || err.message || err.msg || '').toLowerCase()
  if (code === -100 || errCode === -100) return true
  if (msg.includes('cancel') || msg.includes('取消') || msg.includes('user cancel')) return true
  return false
}

export function getAppleIapChannel() {
  return new Promise((resolve, reject) => {
    // #ifdef APP-PLUS
    const pick = (channels) => {
      const list = Array.isArray(channels) ? channels : []
      const ch = list.find((p) => p && p.id === 'appleiap')
      if (ch) resolve(ch)
      else reject({ errMsg: 'paymentContext:fail iap service not found' })
    }
    if (typeof plus !== 'undefined' && plus.payment && typeof plus.payment.getChannels === 'function') {
      plus.payment.getChannels(pick, reject)
      return
    }
    uni.getProvider({
      service: 'payment',
      success: (res) => pick(res.providers || []),
      fail: reject
    })
    // #endif
    // #ifndef APP-PLUS
    reject(new Error('iap only in App'))
    // #endif
  })
}

export function requestAppleStoreProducts(productIds) {
  return new Promise((resolve, reject) => {
    // #ifdef APP-PLUS
    const ids = (Array.isArray(productIds) ? productIds : [])
      .map((id) => String(id || '').trim())
      .filter(Boolean)
    if (!ids.length) {
      resolve()
      return
    }
    getAppleIapChannel()
      .then((ch) => {
        if (typeof ch.requestProduct !== 'function') {
          reject(new Error('当前基座不支持 requestProduct，请升级自定义基座'))
          return
        }
        ch.requestProduct(
          ids,
          (res) => {
            iapPayLog('requestProduct.ok', res)
            resolve(res)
          },
          (e) => {
            iapPayLog('requestProduct.fail', e)
            reject(e)
          }
        )
      })
      .catch(reject)
    // #endif
    // #ifndef APP-PLUS
    resolve()
    // #endif
  })
}

/**
 * StoreKit 2：requestOrder（获取订单签名，支付前必须成功）
 */
export function requestAppleStoreOrders(productIds) {
  return new Promise((resolve, reject) => {
    // #ifdef APP-PLUS
    const ids = (Array.isArray(productIds) ? productIds : [])
      .map((id) => String(id || '').trim())
      .filter(Boolean)
    if (!ids.length) {
      resolve(null)
      return
    }
    getAppleIapChannel()
      .then((ch) => {
        if (typeof ch.requestOrder !== 'function') {
          const err = new Error(
            '当前基座不支持 requestOrder（StoreKit2），请使用 HBuilder 3.5.1+ 重新打自定义基座'
          )
          iapPayLog('requestOrder.unsupported', err.message)
          reject(err)
          return
        }
        ch.requestOrder(
          ids,
          (orders) => {
            iapPayLog('requestOrder.ok', orders)
            resolve(orders)
          },
          (e) => {
            iapPayLog('requestOrder.fail', e)
            reject(e)
          }
        )
      })
      .catch(reject)
    // #endif
    // #ifndef APP-PLUS
    resolve(null)
    // #endif
  })
}

/**
 * SK2 支付前准备：商品注册 + 订单签名
 */
export async function prepareAppleStoreKit2Payment(productIds) {
  const ids = (Array.isArray(productIds) ? productIds : [])
    .map((id) => String(id || '').trim())
    .filter(Boolean)
  iapPayLog('prepare.start', ids)
  await requestAppleStoreProducts(ids)
  const orders = await requestAppleStoreOrders(ids)
  const channel = await getAppleIapChannel()
  iapPayLog('prepare.done', { hasOrders: !!orders, hasRequestOrder: typeof channel?.requestOrder === 'function' })
  return { channel, orders }
}

/**
 * 组装 orderInfo（消耗型 + SK2：manualFinishTransaction，不用 optimize 避免走旧版收据路径）
 */
export function buildAppleIapOrderInfo(res, productid) {
  const extra = parsePayParams(res?.pay_params)
  const rawQty = Number(res?.quantity ?? extra.quantity ?? 1)
  const quantity = Math.min(10, Math.max(1, Number.isFinite(rawQty) && rawQty > 0 ? Math.floor(rawQty) : 1))

  const orderInfo = {
    productid: String(productid),
    quantity,
    manualFinishTransaction: true
  }

  const username =
    res?.order_no ??
    res?.orderNo ??
    res?.username ??
    extra.order_no ??
    extra.orderNo ??
    extra.application_username ??
    extra.applicationUsername

  if (username != null && String(username).trim() !== '') {
    orderInfo.username = String(username).trim()
  }

  if (res?.manual_finish_transaction === false || res?.manualFinishTransaction === false) {
    orderInfo.manualFinishTransaction = false
  }

  return orderInfo
}

/**
 * 使用原生通道发起 IAP（推荐，与 5+ 文档一致，利于返回 SK2 字段）
 */
export function requestAppleIapPayment(channel, orderInfo) {
  return new Promise((resolve, reject) => {
    // #ifdef APP-PLUS
    if (!channel) {
      reject(new Error('缺少 appleiap 支付通道'))
      return
    }
    iapPayLog('request.start', orderInfo)
    try {
      uni.setStorageSync('iapRestoreFlag', true)
    } catch (_) {}

    const onSuccess = (res) => {
      try {
        uni.removeStorageSync('iapRestoreFlag')
      } catch (_) {}
      iapPayLog('request.success', res)
      resolve(res)
    }
    const onFail = (err) => {
      try {
        uni.removeStorageSync('iapRestoreFlag')
      } catch (_) {}
      iapPayLog('request.fail', err)
      reject(err)
    }

    if (typeof plus !== 'undefined' && plus.payment && typeof plus.payment.request === 'function') {
      plus.payment.request(channel, orderInfo, onSuccess, onFail)
      return
    }

    uni.requestPayment({
      provider: 'appleiap',
      orderInfo,
      success: onSuccess,
      fail: onFail
    })
    // #endif
    // #ifndef APP-PLUS
    reject(new Error('iap only in App'))
    // #endif
  })
}

export function extractAppleTransactionFromPaymentResult(result) {
  const r = unwrapApplePaymentResult(result)
  if (!r || typeof r === 'string') return null
  const pay = r.payment && typeof r.payment === 'object' ? r.payment : null
  const tx = r.transaction || r.rawTransaction || (pay && (pay.transaction || pay.rawTransaction))
  if (tx) return tx
  if (r.transactionIdentifier || r.transactionReceipt || extractAppleSignedPayload(result)) return r
  return null
}

export function finishAppleIapTransaction(channel, transaction) {
  return new Promise((resolve, reject) => {
    if (!channel || !transaction) {
      resolve()
      return
    }
    if (typeof channel.finishTransaction !== 'function') {
      resolve()
      return
    }
    channel.finishTransaction(
      transaction,
      () => resolve(),
      (err) => {
        iapLog('finishTransaction fail', err)
        reject(err)
      }
    )
  })
}

export function restoreAppleIapTransactions(options = {}) {
  const manualFinishTransaction = options.manualFinishTransaction !== false
  return new Promise((resolve, reject) => {
    // #ifdef APP-PLUS
    getAppleIapChannel()
      .then((ch) => {
        if (!ch || typeof ch.restoreCompletedTransactions !== 'function') {
          resolve([])
          return
        }
        ch.restoreCompletedTransactions({ manualFinishTransaction }, resolve, reject)
      })
      .catch(reject)
    // #endif
    // #ifndef APP-PLUS
    resolve([])
    // #endif
  })
}

export function pickAppleTransactionForOrder(transactions, { productid, username } = {}) {
  const list = Array.isArray(transactions) ? transactions : []
  const pid = productid ? String(productid) : ''
  const uname = username != null && String(username).trim() !== '' ? String(username).trim() : ''

  const candidates = list.filter((tx) => {
    if (!tx || typeof tx !== 'object') return false
    const state = String(tx.transactionState ?? tx.state ?? IapTransactionState.purchased)
    if (state === IapTransactionState.failed || state === '2') return false
    const pay = tx.payment && typeof tx.payment === 'object' ? tx.payment : null
    const txPid = String(pay?.productid || pay?.productId || tx.productid || '')
    if (pid && txPid && txPid !== pid) return false
    if (uname) {
      const txUser = String(pay?.username || tx.username || '').trim()
      if (txUser && txUser !== uname) return false
    }
    return hasApplePaymentCredential(tx)
  })

  return candidates.length ? candidates[candidates.length - 1] : null
}

export class Iap {
  _channel = null
  _productIds = []

  constructor({ products = [] } = {}) {
    this._productIds = products
  }

  async init() {
    this._channel = await getAppleIapChannel()
    return this._channel
  }

  getProduct(productIds) {
    return requestAppleStoreProducts(productIds || this._productIds)
  }

  async requestPayment(orderInfo) {
    if (!this._channel) await this.init()
    const ids = [orderInfo?.productid].filter(Boolean)
    await requestAppleStoreOrders(ids)
    return requestAppleIapPayment(this._channel, orderInfo)
  }

  restoreCompletedTransactions(username) {
    return restoreAppleIapTransactions({ manualFinishTransaction: true, username })
  }

  finishTransaction(transaction) {
    return getAppleIapChannel().then((ch) => finishAppleIapTransaction(ch, transaction))
  }
}
