<template>
  <div class="min-h-screen bg-gradient-to-b from-sky-50 via-white to-white px-4 py-10">
    <div class="mx-auto max-w-md rounded-2xl border border-sky-100 bg-white p-7 text-center shadow-md">
      <div class="mx-auto mb-5 flex size-[72px] items-center justify-center rounded-full text-4xl font-bold text-white" :class="iconClass">
        {{ iconText }}
      </div>
      <h1 class="text-xl font-bold" :class="titleClass">{{ title }}</h1>
      <p class="mt-3 text-left text-sm leading-relaxed text-slate-600">{{ subText }}</p>

      <div v-if="summaryRows.length" class="mt-5 rounded-xl border border-slate-100 bg-slate-50 p-4 text-left">
        <div v-for="row in summaryRows" :key="row[0]" class="flex justify-between gap-3 border-b border-dashed border-slate-200 py-2 text-sm last:border-0">
          <span class="shrink-0 text-slate-400">{{ row[0] }}</span>
          <span class="break-all text-right font-medium text-slate-800">{{ row[1] }}</span>
        </div>
      </div>

      <button type="button" class="mt-6 h-11 w-full max-w-xs rounded-full text-base font-semibold text-white" :class="btnClass" @click="onDone">
        {{ btnText }}
      </button>
      <p class="mt-4 text-xs leading-relaxed text-slate-400">{{ hintText }}</p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";
import { useRoute, useRouter } from "vue-router";

const route = useRoute();
const router = useRouter();

const pick = (key: string) => {
  const v = route.query[key];
  const s = Array.isArray(v) ? v[0] : v;
  return s != null && String(s).trim() !== "" ? String(s).trim() : "";
};

const tradeStatus = computed(() => pick("trade_status"));
const outTradeNo = computed(() => pick("out_trade_no"));
const tradeNo = computed(() => pick("trade_no"));
const totalAmount = computed(() => pick("total_amount"));
const subCode = computed(() => pick("sub_code") || pick("subCode"));
const code = computed(() => pick("code"));
const msg = computed(() => pick("msg") || pick("message") || pick("sub_msg"));

const outcome = computed(() => {
  const hasAlipayShape = !!(pick("sign") || pick("sign_type") || outTradeNo.value || tradeNo.value);
  const ts = tradeStatus.value;
  if (ts === "TRADE_SUCCESS" || ts === "TRADE_FINISHED") return { kind: "success" as const, reason: ts };
  if (ts === "TRADE_CLOSED" || ts === "WAIT_BUYER_PAY") return { kind: "fail" as const, reason: ts };
  if (subCode.value || (code.value && code.value !== "10000")) return { kind: "fail" as const, reason: "error" };
  if (ts) return { kind: "unknown" as const, reason: ts };
  if (!hasAlipayShape && Object.keys(route.query).length === 0) return { kind: "unknown" as const, reason: "empty" };
  if (!ts && hasAlipayShape) return { kind: "unknown" as const, reason: "no_status" };
  return { kind: "unknown" as const, reason: "other" };
});

const title = computed(() => {
  if (outcome.value.kind === "success") return "支付成功";
  if (outcome.value.kind === "fail") return "支付失败";
  return "无法确认支付结果";
});

const subText = computed(() => {
  if (outcome.value.kind === "success") {
    return "支付宝已确认收款。钻石到账可能存在短暂延迟，请返回查看余额；若长时间未到账，请凭商户订单号联系客服。";
  }
  if (outcome.value.kind === "fail") {
    const extra = msg.value ? `（${msg.value}）` : "";
    if (outcome.value.reason === "WAIT_BUYER_PAY") {
      return `支付宝状态：等待买家付款，订单尚未支付成功。您可返回重新发起充值。${extra}`;
    }
    return `本次支付未成功。请核对订单或重新发起充值。${extra}`;
  }
  return "未识别到明确的支付成功或失败状态。请以账户钻石余额为准；如有疑问请凭商户订单号联系客服。";
});

const iconText = computed(() => (outcome.value.kind === "success" ? "✓" : outcome.value.kind === "fail" ? "×" : "?"));
const iconClass = computed(() =>
  outcome.value.kind === "success"
    ? "bg-gradient-to-br from-green-500 to-green-700 shadow-lg shadow-green-500/30"
    : outcome.value.kind === "fail"
      ? "bg-gradient-to-br from-red-400 to-red-600 shadow-lg shadow-red-500/25"
      : "bg-gradient-to-br from-amber-400 to-amber-600 shadow-lg shadow-amber-500/30",
);
const titleClass = computed(() => (outcome.value.kind === "success" ? "text-green-700" : outcome.value.kind === "fail" ? "text-red-700" : "text-amber-700"));
const btnClass = computed(() => (outcome.value.kind === "success" ? "bg-gradient-to-b from-green-500 to-green-700" : "bg-gradient-to-b from-[#59a3ff] to-[#3c9cff]"));
const btnText = computed(() => (outcome.value.kind === "success" ? "完成" : outcome.value.kind === "fail" ? "返回充值" : "我知道了"));
const hintText = computed(() => (outcome.value.kind === "success" ? "您可关闭本页或返回充值页查看余额。" : "若已扣款但显示失败，请稍后刷新余额，勿重复支付。"));

const summaryRows = computed(() => {
  const rows: [string, string][] = [];
  if (outTradeNo.value) rows.push(["商户订单号", outTradeNo.value]);
  if (tradeNo.value) rows.push(["支付宝交易号", tradeNo.value]);
  if (totalAmount.value) rows.push(["支付金额", `¥${totalAmount.value}`]);
  if (tradeStatus.value) rows.push(["交易状态", tradeStatus.value]);
  return rows;
});

const onDone = () => {
  router.push({ path: "/recharge" });
};
</script>
