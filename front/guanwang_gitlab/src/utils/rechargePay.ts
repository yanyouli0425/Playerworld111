/** 处理 H5 充值下单后的支付跳转（与 peiwan recharge-diamond.html 一致） */
export function redirectPay(body: Record<string, unknown>) {
  const payTypeRes = (body.pay_type || body.payType) as string | undefined;
  let paramsPay: unknown = body.pay_params != null ? body.pay_params : body.payParams;
  if (payTypeRes === "wechat" || payTypeRes === "wxpay") {
    if (typeof paramsPay === "string") {
      try {
        paramsPay = JSON.parse(paramsPay);
      } catch {
        /* ignore */
      }
    }
    const p = paramsPay as Record<string, string> | null;
    const mweb = (p && (p.mweb_url || p.h5_url)) || (body.mweb_url as string) || (body.h5_url as string);
    if (mweb) {
      window.location.href = mweb;
      return true;
    }
  }
  if (payTypeRes === "alipay") {
    if (typeof paramsPay === "string" && paramsPay.indexOf("<form") !== -1) {
      const div = document.createElement("div");
      div.style.display = "none";
      div.innerHTML = paramsPay;
      document.body.appendChild(div);
      const form = div.querySelector("form");
      if (form) {
        form.submit();
        return true;
      }
    }
    const u =
      (body.pay_url as string) ||
      (typeof paramsPay === "string" && paramsPay.indexOf("http") === 0 ? paramsPay : "");
    if (u) {
      window.location.href = u;
      return true;
    }
  }
  return false;
}

export function getAlipayReturnUrl() {
  const base = `${window.location.origin}${window.location.pathname}`;
  return `${base}#/recharge/return`;
}

function normalizeDataUrl(src: string): string {
  const s = src.trim();
  if (s.startsWith("data:image")) return s;
  if (/^https?:\/\//i.test(s)) return s;
  const b64 = s.replace(/\s/g, "");
  if (b64.length > 80 && /^[A-Za-z0-9+/=]+$/.test(b64)) {
    return `data:image/png;base64,${b64}`;
  }
  return s;
}

/** 从下单返回中解析扫码支付二维码图片 */
export function extractQrImageSrc(body: Record<string, unknown>): string | null {
  let params: unknown = body.pay_params != null ? body.pay_params : body.payParams;
  if (params == null) return null;

  if (typeof params === "object" && params !== null) {
    const o = params as Record<string, unknown>;
    const img = o.qrcode || o.qr_code || o.qrCode || o.code_url_img || o.image;
    if (typeof img === "string" && img.trim()) return normalizeDataUrl(img);
    return null;
  }

  if (typeof params !== "string") return null;
  const s = params.trim();
  if (!s) return null;
  if (s.startsWith("data:image") || /^https?:\/\//i.test(s)) return normalizeDataUrl(s);
  if (s.startsWith("<") || s.includes("mweb_url") || s.includes("<form")) return null;
  return normalizeDataUrl(s);
}

export type PayHandleResult = "redirect" | "qr" | "fail";

/** 优先页面跳转支付，否则展示二维码扫码 */
export function handlePayResponse(body: Record<string, unknown>): PayHandleResult {
  if (extractQrImageSrc(body)) return "qr";
  if (redirectPay(body)) return "redirect";
  return "fail";
}

/** 轮询接口是否表示已支付成功（pay_status=paid 即成功） */
export function isSyncPayStatusSuccess(res: unknown): boolean {
  const r = res as Record<string, unknown> | null;
  if (!r) return false;

  const topStatus = String(r.pay_status ?? "").toLowerCase();
  if (topStatus === "paid") return true;

  if (r.code !== 1) return false;

  const d = (r.data as Record<string, unknown>) || {};
  if (d.paid === true || d.is_paid === 1 || d.pay_success === true) return true;
  const status = String(d.pay_status ?? d.status ?? d.order_status ?? "").toLowerCase();
  return status === "paid" || status === "success" || status === "1";
}
