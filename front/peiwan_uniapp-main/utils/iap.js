/**
 * App 苹果内购（IAP）工具 — StoreKit 1 消耗型
 * 流程：requestProduct 注册商品 → uni.requestPayment(appleiap) → iapVerify 校验发货 → finishTransaction
 * @see https://uniapp.dcloud.net.cn/api/plugins/payment.html#requestpayment
 * @see https://ask.dcloud.net.cn/article/282
 */
import { appleIapProductIds } from '@/config.js'

/** 与部分基座返回的 transactionState 字符串一致，便于调试展示 */
export const IapTransactionState = {
  purchasing: '0',
  purchased: '1',
  failed: '2',
  restored: '3',
  deferred: '4'
}

const __iapDebug =
  typeof process !== 'undefined' &&
  process.env &&
  process.env.NODE_ENV === 'development'

/** 沙盒联调日志：真机控制台过滤 [iap-pay]；上线前可改为 false */
export const IAP_PAY_DEBUG = true

function iapLog(...args) {
  if (__iapDebug) console.log('[iap]', ...args)
}

/** 苹果支付联调日志（默认开启，便于沙盒有限次数排查） */
export function iapPayLog(step, ...args) {
  if (!IAP_PAY_DEBUG) return
  try {
    console.log(`[iap-pay][${step}]`, ...args)
  } catch (e) {
    console.log('[iap-pay][log-error]', step, e)
  }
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

/** 从套餐接口字段读取商品 ID，缺失时按钻石数量使用 App Store Connect 配置兜底。 */
export function getAppleProductIdFromPackage(item) {
  if (!item || typeof item !== 'object') return ''
  const configuredId =
    item.apple_product_id ||
    item.appleProductId ||
    item.productid ||
    item.product_id ||
    item.productId
  if (configuredId) return String(configuredId).trim()

  const diamondAmount = Number(
    item.diamond_amount ?? item.diamondAmount ?? item.diamonds
  )
  return String(appleIapProductIds[diamondAmount] || '').trim()
}

/**
 * 从业务 payOrder / 充值下单返回体解析苹果商品 ID（App Store Connect 配置的 Product ID）
 */
export function getAppleProductIdFromPayRes(res) {
  if (!res || typeof res !== 'object') return ''
  const directId = getAppleProductIdFromPackage(res)
  if (directId) return directId
  const extra = parsePayParams(res.pay_params)
  return getAppleProductIdFromPackage(extra)
}

function unwrapApplePaymentResult(result) {
  if (!result) return null
  if (typeof result === 'string') return { signedPayload: result }
  let r = result
  let depth = 0
  while (r && typeof r === 'object' && r.detail && typeof r.detail === 'object' && depth < 3) {
    r = r.detail
    depth += 1
  }
  return r
}

/** 从支付回调取出 StoreKit2 JWS（当前业务走 SK1，仅作兼容保留） */
export function extractAppleSignedPayload(result) {
  const r = unwrapApplePaymentResult(result)
  if (!r) return ''
  if (typeof r === 'string') return r
  const pay = r.payment && typeof r.payment === 'object' ? r.payment : null
  const tx = r.transaction || pay?.transaction || r.rawTransaction || pay?.rawTransaction
  return (
    r.signedPayload ||
    r.signedTransactionInfo ||
    r.jwRepresentation ||
    r.transactionJWS ||
    r.transactionJws ||
    r.signedRenewalInfo ||
    (tx &&
      (tx.signedPayload ||
        tx.signedTransactionInfo ||
        tx.jwRepresentation ||
        tx.transactionJWS ||
        tx.transactionJws)) ||
    (pay && (pay.signedPayload || pay.signedTransactionInfo || pay.transactionJWS)) ||
    ''
  )
}

/** 支付成功后的校验字段（优先 transactionReceipt，SK1） */
export function extractApplePaymentVerifyData(result) {
  const r = unwrapApplePaymentResult(result)
  if (!r || typeof r === 'string') {
    return {
      signedPayload: typeof r === 'string' ? r : '',
      transactionReceipt: '',
      transactionId: '',
      productId: ''
    }
  }
  const pay = r.payment && typeof r.payment === 'object' ? r.payment : null
  const tx = r.transaction || pay?.transaction || r.rawTransaction || pay?.rawTransaction

  const transactionReceipt = String(
    r.transactionReceipt ||
      r.receipt ||
      r.transaction_receipt ||
      (tx && (tx.transactionReceipt || tx.receipt || tx.transaction_receipt)) ||
      ''
  ).trim()

  const transactionId = String(
    r.transactionIdentifier ||
      r.transactionId ||
      r.transaction_id ||
      (tx && (tx.transactionIdentifier || tx.transactionId || tx.transaction_id)) ||
      ''
  ).trim()

  const productId = String(
    pay?.productid || pay?.productId || r.productid || r.productId || r.product_id || ''
  ).trim()

  return {
    signedPayload: extractAppleSignedPayload(result),
    transactionReceipt,
    transactionId,
    productId
  }
}

/** 从支付回调解析 environment（production | sandbox） */
export function extractAppleEnvironment(result) {
  const r = unwrapApplePaymentResult(result)
  if (!r || typeof r === 'string') return ''
  const pay = r.payment && typeof r.payment === 'object' ? r.payment : null
  const tx = r.transaction || pay?.transaction || r.rawTransaction || pay?.rawTransaction
  const raw = r.environment ?? tx?.environment ?? pay?.environment ?? ''
  const env = String(raw).trim().toLowerCase()
  if (env === 'production' || env === 'sandbox') return env
  return ''
}

/**
 * 组装 /api/income/iapVerify 请求体
 * @param {object} payRes 下单接口返回（需含 order_no）
 * @param {object} paymentResult uni.requestPayment 成功/恢复的交易对象
 * @param {object} [extra] 可覆盖 environment 等字段
 */
export function buildAppleIapVerifyPayload(payRes, paymentResult, extra = {}) {
  const verify = extractApplePaymentVerifyData(paymentResult)
  const orderNo = String(payRes?.order_no ?? payRes?.orderNo ?? extra.order_no ?? '').trim()

  const signed_transaction = String(
    extra.signed_transaction ?? verify.signedPayload ?? ''
  ).trim()
  const transaction_receipt = String(
    extra.transaction_receipt ?? verify.transactionReceipt ?? ''
  ).trim()
  const transaction_id = String(extra.transaction_id ?? verify.transactionId ?? '').trim()

  const envRaw = String(
    extra.environment ?? extractAppleEnvironment(paymentResult) ?? payRes?.environment ?? ''
  )
    .trim()
    .toLowerCase()

  const body = { order_no: orderNo }
  if (signed_transaction) body.signed_transaction = signed_transaction
  if (transaction_receipt) body.transaction_receipt = transaction_receipt
  if (transaction_id) body.transaction_id = transaction_id
  if (envRaw === 'production' || envRaw === 'sandbox') body.environment = envRaw

  return body
}

/** 是否具备可向 iapVerify 提交的凭证（SK1 收据或 SK2 JWS 至少其一） */
export function hasApplePaymentCredential(result) {
  try {
    const v = extractApplePaymentVerifyData(result)
    return !!(v.transactionReceipt || v.signedPayload)
  } catch (e) {
    iapPayLog('hasCredential.error', e)
    return false
  }
}

export function hasAppleIapVerifyPayload(body) {
  if (!body || !String(body.order_no || '').trim()) return false
  return !!(body.transaction_receipt || body.signed_transaction)
}

/** 仅匹配「商品 ID 在 App Store 不存在」类错误，勿用 Payment_appleiap 笼统匹配 */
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

/** fail 回调给用户看的文案 */
export function getAppleIapFailToastMessage(err) {
  if (isAppleIapProductNotFoundError(err)) {
    return '苹果商品未在 App Store 注册，请检查 apple_product_id 与后台套餐配置'
  }
  const raw = String(err?.errMsg || err?.message || err?.msg || '').trim()
  if (raw && !/^requestPayment:fail\b/i.test(raw)) {
    return raw.length > 80 ? `${raw.slice(0, 80)}…` : raw
  }
  return '支付未完成，请稍后查看钻石余额；若已扣款请联系客服'
}

/**
 * 恢复购买 / 拉取未完成消耗型订单凭证（支付 fail 或从 App Store 返回时）
 */
export function restoreAppleIapTransactions(options = {}) {
  const manualFinishTransaction = options.manualFinishTransaction !== false
  return new Promise((resolve, reject) => {
    // #ifdef APP-PLUS
    const onList = (results) => {
      const list = Array.isArray(results) ? results : results ? [results] : []
      iapPayLog('restore.raw', { count: list.length, results: list })
      resolve(list)
    }
    const onErr = (e) => {
      iapPayLog('restore.channelFail', e)
      reject(e)
    }
    const runRestore = (ch) => {
      if (!ch || typeof ch.restoreCompletedTransactions !== 'function') {
        iapPayLog('restore.skip', 'no restoreCompletedTransactions')
        resolve([])
        return
      }
      try {
        ch.restoreCompletedTransactions({ manualFinishTransaction }, onList, onErr)
      } catch (e) {
        iapPayLog('restore.throw', e)
        reject(e)
      }
    }
    if (typeof plus !== 'undefined' && plus.payment && typeof plus.payment.getChannels === 'function') {
      plus.payment.getChannels(
        (channels) => {
          const list = Array.isArray(channels) ? channels : []
          const ch = list.find((c) => c && c.id === 'appleiap')
          runRestore(ch)
        },
        onErr
      )
      return
    }
    getAppleIapChannel().then(runRestore).catch(onErr)
    // #endif
    // #ifndef APP-PLUS
    resolve([])
    // #endif
  })
}

/** 从恢复列表中匹配当前商品 / 订单号 */
export function pickAppleTransactionForOrder(transactions, { productid, username } = {}) {
  const list = Array.isArray(transactions) ? transactions : []
  const pid = productid ? String(productid) : ''
  const uname = username != null && String(username).trim() !== '' ? String(username).trim() : ''

  const candidates = list.filter((tx) => {
    if (!tx || typeof tx !== 'object') return false
    const state = String(tx.transactionState ?? tx.state ?? IapTransactionState.purchased)
    if (state === IapTransactionState.failed || state === '2') return false
    const pay = tx.payment && typeof tx.payment === 'object' ? tx.payment : null
    const txPid = String(pay?.productid || pay?.productId || tx.productid || tx.productId || '')
    if (pid && txPid && txPid !== pid) return false
    if (uname) {
      const txUser = String(pay?.username || tx.username || '').trim()
      if (txUser && txUser !== uname) return false
    }
    return hasApplePaymentCredential(tx)
  })

  iapPayLog('pickTransaction', { total: list.length, matched: candidates.length, productid: pid, username: uname })
  return candidates.length ? candidates[candidates.length - 1] : null
}

/** 服务端返回「已支付/重复校验」时视为成功 */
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

/**
 * 用于 manualFinishTransaction：从支付成功回调中取出 transaction 对象交给 channel.finishTransaction
 */
export function extractAppleTransactionFromPaymentResult(result) {
  const r = unwrapApplePaymentResult(result)
  if (!r || typeof r === 'string') return null
  const pay = r.payment && typeof r.payment === 'object' ? r.payment : null
  const tx = r.transaction || r.rawTransaction || (pay && (pay.transaction || pay.rawTransaction))
  if (tx) return tx
  if (r.transactionIdentifier || r.transactionReceipt) return r
  return null
}

/**
 * 用户主动取消支付（不应走「支付失败」结果页时可据此判断）
 */
export function isApplePaymentUserCancelled(err) {
  if (!err) return false
  const code = err.code != null ? Number(err.code) : NaN
  const errCode = err.errCode != null ? Number(err.errCode) : NaN
  const msg = String(err.errMsg || err.message || err.msg || JSON.stringify(err)).toLowerCase()
  if (code === -100 || errCode === -100) return true
  if (msg.includes('cancel') || msg.includes('取消') || msg.includes('user cancel')) return true
  return false
}

/** 获取 appleiap 渠道（与 Iap 类内部逻辑一致，供 payment 与类共用） */
export function getAppleIapChannel() {
  return new Promise((resolve, reject) => {
    // #ifdef APP-PLUS
    uni.getProvider({
      service: 'payment',
      success: (res) => {
        const list = res.providers || []
        const ch = list.find((p) => p && p.id === 'appleiap')
        if (ch) resolve(ch)
        else reject({ errMsg: 'paymentContext:fail iap service not found' })
      },
      fail: reject
    })
    // #endif
    // #ifndef APP-PLUS
    reject(new Error('iap only in App'))
    // #endif
  })
}

/**
 * 支付前必须向 App Store 拉取并注册商品（requestProduct），否则会报「订单的ID不存在」
 * @see https://ask.dcloud.net.cn/article/282
 */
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
          reject(new Error('当前基座不支持 requestProduct'))
          return
        }
        ch.requestProduct(
          ids,
          (res) => {
            iapLog('requestProduct ok', ids, res)
            resolve(res)
          },
          (e) => {
            iapLog('requestProduct fail', e)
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
 * 组装 uni.requestPayment(appleiap) 的 orderInfo
 */
export function buildAppleIapOrderInfo(res, productid) {
  const extra = parsePayParams(res?.pay_params)
  const rawQty = Number(res?.quantity ?? extra.quantity ?? 1)
  const quantity = Math.min(10, Math.max(1, Number.isFinite(rawQty) && rawQty > 0 ? Math.floor(rawQty) : 1))

  const orderInfo = {
    productid: String(productid),
    quantity,
    manualFinishTransaction: true,
    optimize: true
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
 * StoreKit 1 支付前：仅向 App Store 注册商品（必须，否则报「订单的ID不存在」）
 */
export async function prepareAppleIapProducts(productIds) {
  const ids = (Array.isArray(productIds) ? productIds : [])
    .map((id) => String(id || '').trim())
    .filter(Boolean)
  if (!ids.length) return
  await requestAppleStoreProducts(ids)
  iapPayLog('prepare.sk1.ok', ids)
}

/**
 * StoreKit2 requestOrder（当前业务不使用，保留供后续升级）
 */
export function requestAppleStoreOrders(productIds) {
  return new Promise((resolve, reject) => {
    // #ifdef APP-PLUS
    if (!Array.isArray(productIds) || !productIds.length) {
      resolve()
      return
    }
    if (typeof plus !== 'undefined' && plus.payment && typeof plus.payment.getChannels === 'function') {
      plus.payment.getChannels(
        (channels) => {
          const list = Array.isArray(channels) ? channels : []
          const iap = list.find((c) => c && c.id === 'appleiap')
          if (!iap || typeof iap.requestOrder !== 'function') {
            resolve()
            return
          }
          iap.requestOrder(
            productIds,
            () => resolve(),
            (e) => {
              iapLog('requestOrder fail', e)
              reject(e)
            }
          )
        },
        (e) => reject(e)
      )
      return
    }
    getAppleIapChannel()
      .then((ch) => {
        if (typeof ch.requestOrder === 'function') {
          ch.requestOrder(
            productIds,
            () => resolve(),
            (e) => {
              iapLog('requestOrder fail', e)
              reject(e)
            }
          )
        } else resolve()
      })
      .catch(() => resolve())
    // #endif
    // #ifndef APP-PLUS
    resolve()
    // #endif
  })
}

/**
 * 服务端校验发货成功后，结束本地交易（避免同一笔交易重复投递）
 */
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

/**
 * 封装类：适合页面内多次调用「查价 → 支付 → 恢复购买」流程
 */
export class Iap {
  _channel = null
  _channelError = null
  _productIds = []

  constructor({ products = [] } = {}) {
    this._productIds = products
    this._ready = false
  }

  init() {
    return new Promise((resolve, reject) => {
      this.getChannels(
        (channel) => {
          this._ready = true
          resolve(channel)
        },
        (err) => reject(err)
      )
    })
  }

  /** 拉取 App Store 商品信息（价格本地化等），支付前建议调用 */
  getProduct(productIds) {
    const ids = (productIds || this._productIds || [])
      .map((id) => String(id || '').trim())
      .filter(Boolean)
    return requestAppleStoreProducts(ids)
  }

  /**
   * 发起苹果内购
   * @param {object} orderInfo { productid, quantity?, username?, manualFinishTransaction? }
   */
  requestPayment(orderInfo) {
    return new Promise((resolve, reject) => {
      try {
        uni.setStorageSync('iapRestoreFlag', true)
      } catch (_) {}
      uni.requestPayment({
        provider: 'appleiap',
        orderInfo,
        success: (res) => {
          try {
            uni.removeStorageSync('iapRestoreFlag')
          } catch (_) {}
          resolve(res)
        },
        fail: (err) => {
          try {
            uni.removeStorageSync('iapRestoreFlag')
          } catch (_) {}
          iapLog('requestPayment fail', err)
          reject(err)
        }
      })
    })
  }

  /** 恢复已购（非消耗型 / 订阅），需在合适的业务场景调用 */
  restoreCompletedTransactions(username) {
    return new Promise((resolve, reject) => {
      this.getChannels(
        (ch) => {
          ch.restoreCompletedTransactions(
            { manualFinishTransaction: true, username },
            (res) => resolve(res),
            (err) => reject(err)
          )
        },
        reject
      )
    })
  }

  finishTransaction(transaction) {
    return new Promise((resolve, reject) => {
      this.getChannels(
        (ch) => {
          finishAppleIapTransaction(ch, transaction).then(resolve).catch(reject)
        },
        reject
      )
    })
  }

  getChannels(success, fail) {
    if (this._channel !== null) {
      success(this._channel)
      return
    }
    if (this._channelError !== null) {
      fail(this._channelError)
      return
    }
    uni.getProvider({
      service: 'payment',
      success: (res) => {
        this._channel = (res.providers || []).find((channel) => channel && channel.id === 'appleiap')
        if (this._channel) success(this._channel)
        else {
          this._channelError = { errMsg: 'paymentContext:fail iap service not found' }
          fail(this._channelError)
        }
      },
      fail: (e) => {
        this._channelError = e
        fail(e)
      }
    })
  }

  get channel() {
    return this._channel
  }
}
