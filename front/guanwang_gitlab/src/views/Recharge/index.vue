<template>
  <div class="min-h-screen bg-gradient-to-b from-sky-50 via-white to-white">
    <SiteHeader mode="default" active-key="recharge" />

    <main class="mx-auto w-full max-w-6xl px-4 pb-12 pt-20 sm:px-6">
      <div v-if="pageLoading" class="py-20 text-center text-sm text-slate-500">加载中…</div>

      <template v-else>
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <h1 class="text-xl font-bold text-slate-900 sm:text-2xl">充值中心</h1>
          <button v-if="loginStore.isLogin" class="self-start text-sm text-slate-500 underline-offset-2 hover:text-sky-600 hover:underline" type="button" @click="onLogout">退出登录</button>
        </div>

        <div class="grid gap-6 lg:grid-cols-[320px_1fr]">
          <!-- 用户信息 -->
          <section class="rounded-2xl border border-sky-100 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-sm font-semibold text-slate-800">账户信息</h2>
            <div class="flex items-center gap-4">
              <img :src="avatarSrc" class="size-16 shrink-0 rounded-full bg-sky-50 object-cover ring-2 ring-sky-100" alt="" />
              <div class="min-w-0">
                <div class="truncate text-base font-semibold text-slate-900">{{ userStore.displayName }}</div>
                <div class="mt-1 text-sm text-slate-500">{{ maskedMobile }}</div>
              </div>
            </div>

            <div class="mt-5 rounded-xl bg-gradient-to-r from-sky-500 to-[#3c9cff] px-4 py-4 text-white">
              <div v-if="showDepositTab" class="mb-3 flex gap-2 rounded-lg bg-white/15 p-1">
                <button
                  type="button"
                  class="flex-1 rounded-md py-2 text-xs font-medium transition"
                  :class="activeTab === 'diamond' ? 'bg-white text-[#3c9cff] shadow-sm' : 'text-white/90 hover:text-white'"
                  @click="activeTab = 'diamond'"
                >
                  钻石充值
                </button>
                <button
                  type="button"
                  class="flex-1 rounded-md py-2 text-xs font-medium transition"
                  :class="activeTab === 'deposit' ? 'bg-white text-[#3c9cff] shadow-sm' : 'text-white/90 hover:text-white'"
                  @click="activeTab = 'deposit'"
                >
                  保证金充值
                </button>
              </div>

              <template v-if="activeTab === 'diamond'">
                <div class="text-xs text-white/80">当前钻石余额</div>
                <div class="mt-1 text-2xl font-bold tabular-nums">{{ userStore.diamondBalance }}</div>
              </template>
              <template v-else>
                <div class="text-xs text-white/80">当前保证金</div>
                <div class="mt-1 text-2xl font-bold tabular-nums">¥{{ depositInfo.deposit || "0.00" }}</div>
                <p class="mt-2 text-xs leading-relaxed text-white/85">
                  {{ depositInfo.is_sufficient ? "保证金充足，可正常接单" : `需达 ¥${depositInfo.required_amount || 500} 才能正常接单` }}
                </p>
              </template>
            </div>
          </section>

          <!-- 充值区 -->
          <section class="space-y-5">
            <!-- 钻石充值 -->
            <template v-if="activeTab === 'diamond'">
              <div class="rounded-2xl border border-sky-100 bg-white p-5 shadow-sm">
                <h2 class="mb-4 text-sm font-semibold text-slate-800">请选择充值金额</h2>
                <div class="grid gap-3" :class="layoutMobile ? 'grid-cols-3' : 'grid-cols-3 sm:grid-cols-4'">
                  <button
                    v-for="item in packages"
                    :key="String(item.id)"
                    type="button"
                    class="relative rounded-xl border-2 px-2 py-3 text-center transition"
                    :class="String(selectedId) === String(item.id) ? 'border-[#3c9cff] bg-sky-50' : 'border-slate-200 hover:border-sky-200'"
                    @click="selectedId = item.id"
                  >
                    <span v-if="Number(item.bonus_diamond) > 0" class="absolute right-0 top-0 rounded-bl-lg rounded-tr-lg bg-[#3c9cff] px-2 py-0.5 text-[10px] text-white">
                      赠{{ item.bonus_diamond }}
                    </span>
                    <div class="text-base font-bold" :class="String(selectedId) === String(item.id) ? 'text-[#3c9cff]' : 'text-slate-800'">{{ item.diamond_amount }} 钻石</div>
                    <div class="mt-1 text-sm" :class="String(selectedId) === String(item.id) ? 'text-[#3c9cff]' : 'text-slate-400'">¥{{ item.pay_amount }}</div>
                  </button>
                </div>
              </div>
            </template>

            <!-- 保证金充值（仅陪玩） -->
            <template v-else>
              <div class="rounded-2xl border border-sky-100 bg-white p-5 shadow-sm">
                <h2 class="mb-4 text-sm font-semibold text-slate-800">充值保证金</h2>
                <p class="mb-4 text-sm text-slate-500">保证金用于保障交易安全。达到 ¥{{ depositInfo.required_amount || 500 }} 即可解锁全部接单功能，可随时提现。</p>
                <div class="rounded-xl border border-slate-100 bg-slate-50 px-4 py-5 text-center">
                  <div class="text-sm text-slate-500">本次充值金额（元）</div>
                  <div class="mt-2 flex items-end justify-center gap-1">
                    <span class="pb-1 text-xl font-bold text-red-500">¥</span>
                    <input v-model="depositAmount" type="number" min="0" step="0.01" class="w-40 border-0 bg-transparent text-center text-4xl font-bold text-red-500 outline-none" placeholder="0.00" />
                  </div>
                  <button
                    v-if="suggestedDepositAmount > 0"
                    type="button"
                    class="mt-3 text-xs text-[#3c9cff] underline-offset-2 hover:underline"
                    @click="depositAmount = suggestedDepositAmount.toFixed(2)"
                  >
                    一键填入差额 ¥{{ suggestedDepositAmount.toFixed(2) }}
                  </button>
                </div>
              </div>
            </template>

            <div class="rounded-2xl border border-sky-100 bg-white p-5 shadow-sm">
              <h2 class="mb-3 text-sm font-semibold text-slate-800">选择支付方式</h2>
              <button v-if="showWechatPay" type="button" class="flex w-full items-center justify-between border-b border-slate-100 py-3.5" @click="payType = 'wechat'">
                <span class="text-sm text-slate-800">微信支付</span>
                <span class="size-5 rounded-full border-2" :class="payType === 'wechat' ? 'border-[#3c9cff] bg-[#3c9cff] shadow-[inset_0_0_0_3px_#fff]' : 'border-slate-300'" />
              </button>
              <button type="button" class="flex w-full items-center justify-between py-3.5" @click="payType = 'alipay'">
                <span class="text-sm text-slate-800">支付宝支付</span>
                <span class="size-5 rounded-full border-2" :class="payType === 'alipay' ? 'border-[#3c9cff] bg-[#3c9cff] shadow-[inset_0_0_0_3px_#fff]' : 'border-slate-300'" />
              </button>
              <p v-if="!showWechatPay" class="pt-2 text-xs text-slate-400">手机端网站暂仅支持支付宝</p>
            </div>

            <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
              <input v-model="agreed" type="checkbox" />
              <span>{{ activeTab === "diamond" ? "请阅读并同意充值协议" : "请阅读并同意保证金充值说明" }}</span>
            </label>

            <button
              type="button"
              class="h-12 w-full rounded-full bg-gradient-to-b from-[#59a3ff] to-[#3c9cff] text-base font-semibold text-white transition disabled:opacity-50"
              :disabled="submitting || (activeTab === 'diamond' && !packages.length)"
              @click="onSubmit"
            >
              {{ activeTab === "diamond" ? "立即充值" : "确认充值保证金" }}
            </button>
            <p v-if="errMsg" class="text-center text-sm text-red-500">{{ errMsg }}</p>
          </section>
        </div>
      </template>
    </main>

    <WechatBrowserTip v-model="showWeChatTip" />
    <RealnameRequiredDialog v-model="showRealnameTip" />
    <RechargeQrPayDialog v-model="qrPayVisible" :qr-src="qrPaySrc" :order-no="qrPayOrderNo" :pay-type="qrPayType" :biz-type="qrPayBizType" @success="onQrPaySuccess" />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import SiteHeader from "@/components/SiteHeader.vue";
import { getDiamondPackageList, createRechargeOrder, type DiamondPackage } from "@/api/recharge";
import { getMyDeposit, type DepositInfo } from "@/api/deposit";
import { useLoginStore } from "@/store/login";
import { useAuthUserStore } from "@/store/user";
import { getAlipayReturnUrl, handlePayResponse, extractQrImageSrc } from "@/utils/rechargePay";
import { getPayClient, isMobileSite } from "@/utils/device";
import { isWeChatInApp } from "@/utils/wechat";
import WechatBrowserTip from "@/components/WechatBrowserTip.vue";
import RealnameRequiredDialog from "@/components/RealnameRequiredDialog.vue";
import RechargeQrPayDialog from "@/components/RechargeQrPayDialog.vue";
import { ElMessage } from "element-plus";
import logoSrc from "@/assets/logo.png";

const imageUrl = import.meta.env.VITE_API_IMAGE_URL || "";
const router = useRouter();
const route = useRoute();
const loginStore = useLoginStore();
const userStore = useAuthUserStore();

const pageLoading = ref(true);
const packages = ref<DiamondPackage[]>([]);
const selectedId = ref<string | number | null>(null);
const payType = ref<"wechat" | "alipay">("alipay");
const agreed = ref(false);
const submitting = ref(false);
const errMsg = ref("");

const activeTab = ref<"diamond" | "deposit">("diamond");
const depositInfo = ref<DepositInfo>({
  deposit: "0.00",
  required_amount: 500,
  is_sufficient: false,
});
const depositAmount = ref("0.00");

const showWeChatTip = ref(false);
const showRealnameTip = ref(false);
const qrPayVisible = ref(false);
const qrPaySrc = ref("");
const qrPayOrderNo = ref("");
const qrPayType = ref("");
const qrPayBizType = ref("recharge");

const layoutMobile = ref(isMobileSite());
const showWechatPay = computed(() => !isMobileSite());

const showDepositTab = computed(() => userStore.isAccompany);

const suggestedDepositAmount = computed(() => {
  const required = parseFloat(String(depositInfo.value.required_amount ?? 500)) || 500;
  const current = parseFloat(String(depositInfo.value.deposit ?? 0)) || 0;
  const diff = required - current;
  return diff > 0 ? diff : 0;
});

const syncLayout = () => {
  layoutMobile.value = window.innerWidth < 640;
  if (!showWechatPay.value && payType.value === "wechat") {
    payType.value = "alipay";
  }
};

const loadDepositInfo = async () => {
  if (!userStore.isAccompany) return;
  try {
    const res: any = await getMyDeposit();
    if (res?.code === 1 && res.data) {
      depositInfo.value = res.data;
      if (suggestedDepositAmount.value > 0) {
        depositAmount.value = suggestedDepositAmount.value.toFixed(2);
      }
    }
  } catch {
    /* ignore */
  }
};

onMounted(async () => {
  syncLayout();
  window.addEventListener("resize", syncLayout);
  if (!loginStore.isLogin) {
    router.replace({ path: "/login", query: { redirect: route.fullPath } });
    return;
  }
  try {
    await userStore.fetchUser(true);
    if (!showWechatPay.value) payType.value = "alipay";

    const res: any = await getDiamondPackageList();
    const list = (res?.data?.list || res?.list || []) as DiamondPackage[];
    packages.value = Array.isArray(list) ? list : [];
    if (packages.value.length) selectedId.value = packages.value[0].id;

    await loadDepositInfo();

    const tab = String(route.query.tab || "");
    if (tab === "deposit" && showDepositTab.value) activeTab.value = "deposit";
  } catch (e: any) {
    errMsg.value = e?.message || "加载失败";
  } finally {
    pageLoading.value = false;
  }
});

onUnmounted(() => window.removeEventListener("resize", syncLayout));

watch(showWechatPay, (ok) => {
  if (!ok && payType.value === "wechat") payType.value = "alipay";
});

watch(
  () => userStore.isAccompany,
  (ok) => {
    if (!ok && activeTab.value === "deposit") activeTab.value = "diamond";
  },
);

const avatarSrc = computed(() => {
  const av = userStore.userinfo?.avatar;
  if (!av) return logoSrc;
  const s = String(av);
  if (/^https?:\/\//i.test(s)) return s;
  return `${imageUrl}${s}`;
});

const maskedMobile = computed(() => {
  const m = String(userStore.userinfo?.mobile || "");
  if (m.length >= 11) return `${m.slice(0, 3)}****${m.slice(-4)}`;
  return m || "—";
});

const onLogout = async () => {
  await loginStore.logout(true);
  router.replace({ path: "/login", query: { redirect: "/recharge" } });
};

const openQrPay = (data: Record<string, unknown>, bizType: string) => {
  const src = extractQrImageSrc(data);
  const orderNo = String(data.order_no ?? data.orderNo ?? "");
  const pt = String(data.pay_type ?? data.payType ?? payType.value);
  if (!src || !orderNo) {
    errMsg.value = "未识别支付参数，请稍后重试";
    return;
  }
  qrPaySrc.value = src;
  qrPayOrderNo.value = orderNo;
  qrPayType.value = pt;
  qrPayBizType.value = bizType;
  qrPayVisible.value = true;
};

const applyPayResult = (data: Record<string, unknown>, bizType: string) => {
  const result = handlePayResponse(data);
  if (result === "redirect") return;
  if (result === "qr") {
    openQrPay(data, bizType);
    return;
  }
  errMsg.value = "未识别支付参数，请稍后重试";
};

const onQrPaySuccess = async () => {
  ElMessage.success("支付成功");
  await userStore.fetchUser(true);
  if (activeTab.value === "deposit") await loadDepositInfo();
};

const onSubmit = async () => {
  errMsg.value = "";

  if (isWeChatInApp()) {
    showWeChatTip.value = true;
    return;
  }

  if (!userStore.isRealnameVerified) {
    showRealnameTip.value = true;
    return;
  }

  if (!agreed.value) {
    errMsg.value = activeTab.value === "diamond" ? "请先阅读并同意充值协议" : "请先阅读并同意保证金充值说明";
    return;
  }

  submitting.value = true;
  const payClient = getPayClient();
  const returnUrl = getAlipayReturnUrl();

  try {
    if (activeTab.value === "diamond") {
      if (!selectedId.value) {
        errMsg.value = "请选择充值套餐";
        submitting.value = false;
        return;
      }
      const res: any = await createRechargeOrder({
        recharge_type: "diamond",
        package_id: Number(selectedId.value),
        pay_type: payType.value,
        return_url: returnUrl,
        quit_url: returnUrl,
        pay_client: payClient,
      });
      const data = (res?.data ?? res?.info ?? res) as Record<string, unknown>;
      applyPayResult(data, "recharge");
      return;
    }

    const amount = parseFloat(depositAmount.value);
    if (!Number.isFinite(amount) || amount <= 0) {
      errMsg.value = depositInfo.value.is_sufficient ? "请输入充值金额" : "无需充值或金额无效";
      submitting.value = false;
      return;
    }

    const res: any = await createRechargeOrder({
      recharge_type: "deposit_accompany",
      amount,
      pay_type: payType.value,
      return_url: returnUrl,
      quit_url: returnUrl,
      pay_client: payClient,
    });
    const data = (res?.data ?? res?.info ?? res) as Record<string, unknown>;
    applyPayResult(data, "deposit");
  } catch (e: any) {
    errMsg.value = e?.message || "下单失败";
  } finally {
    submitting.value = false;
  }
};

watch(
  () => loginStore.isLogin,
  (ok) => {
    if (!ok) router.replace({ path: "/login", query: { redirect: "/recharge" } });
  },
);
</script>
