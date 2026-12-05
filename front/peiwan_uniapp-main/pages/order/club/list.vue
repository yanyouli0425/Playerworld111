<template>
<view class="h-full bg-page flex-col">
  <custom-navbar title="我的订单" />
  <!-- Tabs -->
  <view class="bg-fff">
    <up-tabs :list="tabs" :current="currentTab" @change="onTabChange" :scrollable="true"
      :activeStyle="{ fontSize: '28rpx', color: '#333', fontWeight: 'bold' }"
      :inactiveStyle="{ fontSize: '28rpx', color: '#333' }" lineWidth="16rpx" lineHeight="8rpx" lineColor="#59A3FF" />
  </view>

  <swiper class="flex-1 h-0 w-full" :current="currentTab" @change="onSwiperChange">
    <swiper-item v-for="(tab, index) in tabs" :key="index">
      <z-paging ref="paging" v-model="dataList[index]" @query="(p, s) => queryList(p, s, index)" :fixed="false"
        height="100%" :auto-show-back-to-top="true" :auto="index === currentTab">
        <view v-for="(item, itemIndex) in dataList[index]" :key="itemIndex" class="bg-fff p-30 mb-20">
          <!-- Header: Time + Status -->
          <view class="flex justify-between items-center mb-30">
            <text class="text-28 color-999">{{ time_format(item.create_time, "yyyy-mm-dd hh:MM:ss") }}</text>
            <text class="text-32 font-bold" :style="{ color: getStatusColor(item.order_status) }">
              {{ getStatusText(item.order_status) }}
            </text>
          </view>

          <!-- Content -->
          <view class="flex-col gap-20 mb-30 bg-page px-30 py-40 round-30" @click="goDetail(item)">
            <view class="text-28 color-333" v-if="item.appointment_time">预约时间：{{ time_format(item.appointment_time,
              "yyyy-mm-dd hh:MM:ss") }}</view>
            <view class="flex gap-20">
              <custom-avatar :src="item.user.avatar" size="100" />
              <view class="ml-20 flex-1 flex-col h-100 justify-between">
                <view class="flex justify-between items-center gap-20">
                  <text class="text-32 font-bold color-333 up-line-1">{{ item.user.nickname }}</text>
                  <text class="text-28 color-333 font-bold">{{ item.unit_price }}*{{ item.duration }}{{ item.price_unit
                    === "hour" ? "小时" : "局" }}</text>
                </view>
                <view class="flex justify-between items-center gap-20">
                  <text class="text-28 color-999 mr-10">{{ item.game.name }}</text>
                  <text class="text-28 font-bold color-red">
                    {{ item.pay_amount }} 钻石
                  </text>
                </view>
              </view>
            </view>
          </view>
        </view>
      </z-paging>
    </swiper-item>
  </swiper>
</view>
</template>

<script setup>
import { ref } from "vue";
import { onLoad } from "@dcloudio/uni-app";
import { time_format } from "@/utils/mixins.js";

const paging = ref(null);
const currentTab = ref(0);

const tabs = [
  { name: "全部", value: "" },
  { name: "待接单", value: "pending" },
  { name: "待服务", value: "accepted" },
  { name: "服务中", value: "playing" },
  { name: "待确认", value: "waiting_confirmation" },
  { name: "已完成", value: "completed" },
];

const dataList = ref(tabs.map(() => []));

onLoad((options) => {
  if (options && options.order_status) {
    const index = tabs.findIndex((item) => item.value === decodeURIComponent(options.order_status));
    if (index !== -1) {
      currentTab.value = index;
    }
  }
});

const onTabChange = (item) => {
  currentTab.value = item.index;
  paging.value[item.index].reload();
};

const onSwiperChange = (e) => {
  currentTab.value = e.detail.current;
  if (e.detail.source === "touch") {
    paging.value[e.detail.current]?.reload();
  }
};

const queryList = (pageNo, pageSize, tabIndex) => {
  const params = {
    page: pageNo,
    limit: pageSize,
    user_type: "accompany",
    order_status: tabs[tabIndex].value,
  };
  uni.$api
    .getOrderList(params)
    .then((res) => {
      if (paging.value && paging.value[tabIndex]) {
        paging.value[tabIndex].complete(res.data.list);
      }
    })
    .catch((err) => {
      if (paging.value && paging.value[tabIndex]) {
        paging.value[tabIndex].complete(false);
      }
    });
};

const getStatusText = (status) => {
  const map = {
    pending: "待接单",
    accepted: "待服务",
    playing: "服务中",
    waiting_confirmation: "待确认",
    completed: "已完成",
    cancelled: "已取消",
  };
  return map[status] || status;
};

const getStatusColor = (status) => {
  const map = {
    pending: "#EA0018",
    accepted: "#59A3FF",
    playing: "#FF8D28",
    waiting_confirmation: "#FF8D28",
    completed: "#999999",
    cancelled: "#999999",
  };
  return map[status] || "#333";
};

const goDetail = (item) => {
  // Assuming there is a detail page
  uni.navigateTo({
    url: "/pages/order/club/detail",
    params: { order_id: item.id },
  });
};
</script>

<style lang="scss" scoped></style>
