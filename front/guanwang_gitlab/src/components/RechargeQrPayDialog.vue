<template>
  <Teleport to="body">
    <div v-if="modelValue" class="fixed inset-0 z-[95] flex items-center justify-center bg-black/55 px-4 py-8 sm:px-6" role="dialog" aria-modal="true" @click.self="onCancel">
      <div class="flex w-full max-w-md flex-col rounded-2xl bg-white p-5 shadow-2xl sm:max-w-lg sm:p-6">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h3 class="text-lg font-bold text-slate-900">扫码支付</h3>
            <p class="mt-1 text-sm text-slate-500">请使用{{ payLabelText }}扫描下方二维码</p>
          </div>
          <button type="button" class="shrink-0 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="关闭" @click="onCancel">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
            </svg>
          </button>
        </div>

        <div class="mx-auto mt-5 flex size-[min(72vw,280px)] items-center justify-center rounded-xl border border-slate-100 bg-slate-50 p-3 sm:size-[280px]">
          <img v-if="qrSrc" :src="qrSrc" class="max-h-full max-w-full object-contain" alt="支付二维码" />
        </div>

        <p v-if="orderNo" class="mt-3 text-center text-xs text-slate-400">订单号：{{ orderNo }}</p>

        <div class="mt-4 flex items-center justify-center gap-2 text-sm text-slate-600">
          <span v-if="polling" class="inline-block size-4 animate-spin rounded-full border-2 border-sky-200 border-t-sky-500" />
          <span>{{ statusText }}</span>
        </div>

        <button type="button" class="mt-5 h-11 w-full rounded-full border border-slate-200 text-sm font-medium text-slate-600 transition hover:bg-slate-50" @click="onCancel">取消支付</button>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { computed, ref, watch, onUnmounted } from "vue";
import { syncPayStatus } from "@/api/pay";
import { isSyncPayStatusSuccess } from "@/utils/rechargePay";

const props = defineProps<{
  modelValue: boolean;
  qrSrc: string;
  orderNo: string;
  payType: string;
  bizType: string;
  payLabel?: string;
}>();

const emit = defineEmits<{
  "update:modelValue": [value: boolean];
  success: [];
}>();

const polling = ref(false);
const statusText = ref("等待扫码支付…");

const POLL_MS = 2500;
const MAX_POLL_MS = 5 * 60 * 1000;

let timer: ReturnType<typeof setInterval> | null = null;
let startedAt = 0;

const payLabelText = computed(() => props.payLabel || (props.payType === "alipay" ? "支付宝" : "微信"));

const stopPoll = () => {
  if (timer) {
    clearInterval(timer);
    timer = null;
  }
  polling.value = false;
};

const checkOnce = async () => {
  if (!props.orderNo) return;
  if (Date.now() - startedAt > MAX_POLL_MS) {
    statusText.value = "支付超时，请关闭后重新下单";
    stopPoll();
    return;
  }
  try {
    const res = await syncPayStatus({
      biz_type: props.bizType,
      order_no: props.orderNo,
      pay_type: props.payType,
    });
    if (isSyncPayStatusSuccess(res)) {
      stopPoll();
      statusText.value = "支付成功";
      emit("success");
      emit("update:modelValue", false);
    } else {
      statusText.value = "等待扫码支付…";
    }
  } catch {
    statusText.value = "等待扫码支付…";
  }
};

const startPoll = () => {
  stopPoll();
  startedAt = Date.now();
  polling.value = true;
  statusText.value = "等待扫码支付…";
  void checkOnce();
  timer = setInterval(() => void checkOnce(), POLL_MS);
};

const onCancel = () => {
  stopPoll();
  emit("update:modelValue", false);
};

watch(
  () => props.modelValue,
  (open) => {
    if (open && props.orderNo) startPoll();
    else stopPoll();
  },
);

onUnmounted(stopPoll);
</script>
