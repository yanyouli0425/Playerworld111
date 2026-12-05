<template>
  <view class="h-full bg-fff flex-col">
    <up-navbar :autoBack="true" placeholder>
      <template #center>
        <view class="flex items-center gap-40">
          <view class="relative flex-col items-center" v-for="(tab, index) in tabs" :key="index" @tap="onTabClick(index)">
            <text class="text-32" :class="current === index ? 'color-333 font-bold' : 'color-999'">{{ tab.name }}</text>
            <view v-if="current === index" class="bg-blue absolute" style="width: 68rpx; height: 6rpx; bottom: -4rpx"></view>
          </view>
        </view>
      </template>
    </up-navbar>
    <custom-login-modal />
    <view class="flex-1 h-0">
      <swiper class="h-full w-full" :current="current" @change="onSwiperChange">
        <swiper-item>
          <scroll-view scroll-y class="h-full">
            <view class="grid grid-cols-2 gap-30 p-30">
              <view class="bg-page round-30 flex-col gap-20 p-40 pb-80">
                <view class="text-28 color-333">当前收益（元）</view>
                <view class="color-333">
                  <text class="text-24">￥</text>
                  <text class="text-40 font-bold">{{ money(statistics.current_income) }}</text>
                </view>
              </view>
              <view class="bg-page round-30 flex-col gap-20 p-40 pb-80">
                <view class="text-28 color-333">总收益（元）</view>
                <view class="color-333">
                  <text class="text-24">￥</text>
                  <text class="text-40 font-bold">{{ money(statistics.total_income) }}</text>
                </view>
              </view>
              <view class="bg-page round-30 flex-col gap-20 p-40 pb-80">
                <view class="text-28 color-333">今日订单数</view>
                <view class="text-40 color-333 font-bold">{{ num(statistics.today_order_count) }}</view>
              </view>
              <view class="bg-page round-30 flex-col gap-20 p-40 pb-80">
                <view class="text-28 color-333">总订单数</view>
                <view class="text-40 color-333 font-bold">{{ num(statistics.total_order_count) }}</view>
              </view>
              <view class="bg-page round-30 flex-col gap-20 p-40 pb-80">
                <view class="text-28 color-333">已提现金额</view>
                <view class="color-333">
                  <text class="text-24">￥</text>
                  <text class="text-40 font-bold">{{ money(statistics.withdrawn_amount) }}</text>
                </view>
              </view>
              <view class="bg-page round-30 flex-col gap-20 p-40 pb-80">
                <view class="text-28 color-333">提现中金额</view>
                <view class="color-333">
                  <text class="text-24">￥</text>
                  <text class="text-40 font-bold">{{ money(statistics.withdrawing_amount) }}</text>
                </view>
              </view>
              <view class="bg-page round-30 flex-col gap-20 p-40 pb-80">
                <view class="text-28 color-333">陪玩师总数</view>
                <view class="text-40 color-333 font-bold">{{ num(statistics.companion_total) }}</view>
              </view>
              <view class="bg-page round-30 flex-col gap-20 p-40 pb-80">
                <view class="text-28 color-333">当前陪玩在线总数</view>
                <view class="text-40 color-333 font-bold">{{ num(statistics.companion_online_total) }}</view>
              </view>
              <view class="bg-page round-30 flex-col gap-20 p-40 pb-80">
                <view class="text-28 color-333">当前客户投诉数量</view>
                <view class="text-40 color-333 font-bold">{{ num(statistics.complaint_count) }}</view>
              </view>
              <view class="bg-page round-30 flex-col gap-20 p-40 pb-80">
                <view class="text-28 color-333">当前异常订单数量</view>
                <view class="text-40 color-333 font-bold">{{ num(statistics.abnormal_order_count) }}</view>
              </view>
            </view>
          </scroll-view>
        </swiper-item>
        <swiper-item class="bg-page">
          <z-paging ref="orderPaging" v-model="orderList" :fixed="false" height="100%" :auto="false" @query="queryOrderList">
            <view class="p-30">
              <view v-for="(item, index) in orderList" :key="item.id || index" class="bg-fff round-30 p-30 mb-30">
                <view class="flex items-start gap-16">
                  <view class="size-14 round-full bg-blue mt-14"></view>
                  <view class="flex-1 w-0">
                    <view class="text-32 font-bold color-333 mb-20">{{ item.title }}</view>
                    <view class="text-26 color-666 mb-10 up-line-1">下单用户：{{ item.user_nickname || "-" }}</view>
                    <view class="text-26 color-666 mb-10 up-line-1" v-if="item.accompany_nickname">陪玩：{{ item.accompany_nickname }}</view>
                  </view>
                </view>

                <view class="border-t">
                  <view class="flex justify-between pt-30">
                    <text class="text-28 color-333">订单号</text>
                    <text class="text-28 color-333">{{ item.order_no || "-" }}</text>
                  </view>
                  <view class="flex justify-between pt-30">
                    <text class="text-28 color-333">订单类型</text>
                    <text class="text-28 color-333">{{ item.order_type_text }}</text>
                  </view>
                  <view class="flex justify-between pt-30">
                    <text class="text-28 color-333">单价</text>
                    <text class="text-28 color-333">{{ item.unit_price_text }}</text>
                  </view>
                  <view class="flex justify-between pt-30">
                    <text class="text-28 color-333">时长</text>
                    <text class="text-28 color-333">{{ item.duration_text }}</text>
                  </view>
                  <view class="flex justify-between pt-30">
                    <text class="text-28 color-333">订单总额</text>
                    <text class="text-28 color-red">{{ item.total_amount_text }}</text>
                  </view>
                  <view class="flex justify-between pt-30">
                    <text class="text-28 color-333">实付金额</text>
                    <text class="text-28 color-red">{{ item.pay_amount_text }}</text>
                  </view>
                  <view class="flex justify-between pt-30">
                    <text class="text-28 color-333">商家收益</text>
                    <text class="text-28 color-333">{{ item.merchant_income_text }}</text>
                  </view>
                  <view class="flex justify-between pt-30">
                    <text class="text-28 color-333">支付状态</text>
                    <text class="text-28 color-333">{{ item.pay_status_text || "-" }}</text>
                  </view>
                  <view class="flex justify-between pt-30">
                    <text class="text-28 color-333">订单状态</text>
                    <text class="text-28 color-333">{{ item.order_status_text || "-" }}</text>
                  </view>
                  <view class="flex justify-between pt-30">
                    <text class="text-28 color-333">创建时间</text>
                    <text class="text-28 color-333">{{ item.create_time || "-" }}</text>
                  </view>
                  <view class="flex justify-between pt-30" v-if="item.pay_time_text">
                    <text class="text-28 color-333">支付时间</text>
                    <text class="text-28 color-333">{{ item.pay_time_text }}</text>
                  </view>
                </view>
              </view>
            </view>
          </z-paging>
        </swiper-item>
      </swiper>
    </view>
  </view>
</template>
<script setup>
import { ref } from "vue";
import { onShow } from "@dcloudio/uni-app";

const tabs = ref([
  { name: "俱乐部统计", value: "pending" },
  { name: "当前订单", value: "accepted" },
]);

const current = ref(0);
const orderPaging = ref(null);
const orderList = ref([]);
const statistics = ref({
  current_income: 0,
  total_income: 0,
  today_order_count: 0,
  total_order_count: 0,
  withdrawn_amount: 0,
  withdrawing_amount: 0,
  companion_total: 0,
  companion_online_total: 0,
  complaint_count: 0,
  abnormal_order_count: 0,
});

const onSwiperChange = (e) => {
  current.value = e.detail.current;
  if (current.value === 0) {
    fetchStatistics();
  } else if (current.value === 1) {
    orderPaging.value?.reload();
  }
};

const onTabClick = (index) => {
  current.value = index;
  if (current.value === 0) {
    fetchStatistics();
  } else if (current.value === 1) {
    orderPaging.value?.reload();
  }
};

const num = (v) => {
  const n = Number(v);
  return Number.isFinite(n) ? n : 0;
};

const money = (v) => {
  const n = Number(v);
  return Number.isFinite(n) ? n.toFixed(2) : "0.00";
};

const priceUnitText = (unit) => {
  const map = { hour: "小时", round: "局数" };
  return map[unit] || unit || "-";
};

const formatPayTime = (ts) => {
  const n = Number(ts);
  if (!Number.isFinite(n) || !n) return "";
  const ms = n > 1e12 ? n : n * 1000;
  const d = new Date(ms);
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, "0");
  const day = String(d.getDate()).padStart(2, "0");
  const hh = String(d.getHours()).padStart(2, "0");
  const mm = String(d.getMinutes()).padStart(2, "0");
  const ss = String(d.getSeconds()).padStart(2, "0");
  return `${y}-${m}-${day} ${hh}:${mm}:${ss}`;
};

const orderTypeText = (t) => {
  const map = { accompany: "陪玩订单", game_zone: "玩法专区订单" };
  return map[t] || t || "-";
};

const orderStatusText = (s) => {
  const map = {
    pending: "待接单",
    accepted: "待服务",
    playing: "服务中",
    waiting_confirmation: "待确认",
    completed: "已完成",
    cancelled: "已取消",
  };
  return map[s] || s || "-";
};

const payStatusText = (s) => {
  const map = {
    unpaid: "未支付",
    paid: "已支付",
    cancelled: "已取消",
    refunded: "已退款",
  };
  return map[s] || s || "-";
};

const fetchStatistics = async () => {
  try {
    const res = await uni.$api.getClubStatistics();
    if (res?.code === 1) {
      statistics.value = { ...statistics.value, ...(res.data || {}) };
    }
  } catch (e) {}
};

const queryOrderList = (pageNo, pageSize) => {
  uni.$api
    .getClubOrderList({
      page: pageNo,
      limit: pageSize,
    })
    .then((res) => {
      if (res?.code === 1) {
        const list = (res.data?.list || []).map((o) => ({
          ...o,
          title: `${orderTypeText(o.order_type)}订单${o.game_name ? ` [${o.game_name}]` : ""}`,
          order_type_text: orderTypeText(o.order_type),
          order_status_text: orderStatusText(o.order_status),
          pay_status_text: payStatusText(o.pay_status),
          unit_price_text: `¥${money(o.unit_price)}/${priceUnitText(o.price_unit)}`,
          duration_text: `${num(o.duration)}${priceUnitText(o.price_unit)}`,
          total_amount_text: `¥${money(o.total_amount)}`,
          pay_amount_text: `¥${money(o.pay_amount)}`,
          merchant_income_text: `¥${money(o.merchant_income)}`,
          pay_time_text: formatPayTime(o.pay_time),
        }));
        orderPaging.value?.complete(list);
      } else {
        orderPaging.value?.complete(false);
      }
    })
    .catch(() => {
      orderPaging.value?.complete(false);
    });
};

onShow(() => {
  if (current.value === 0) {
    fetchStatistics();
  } else if (current.value === 1) {
    orderPaging.value?.reload();
  }
});
</script>
