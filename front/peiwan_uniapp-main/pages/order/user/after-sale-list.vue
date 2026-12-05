<template>
<view class="h-full bg-page flex-col">
  <custom-navbar title="售后记录" bg-color="#ffffff"></custom-navbar>
  <view class="bg-fff">
    <up-tabs :list="tabs" :current="current" @change="onTabChange"
      :activeStyle="{ fontSize: '28rpx', color: '#333', fontWeight: 'bold' }"
      :inactiveStyle="{ fontSize: '28rpx', color: '#333' }" lineWidth="16rpx" lineHeight="8rpx" lineColor="#59A3FF"
      :scrollable="false"></up-tabs>
  </view>

  <swiper class="flex-1 h-0 w-full" :current="current" @change="onSwiperChange">
    <swiper-item v-for="(tab, index) in tabs" :key="index">
      <z-paging ref="paging" v-model="dataList[index]" @query="(p, s) => queryList(p, s, index)" :fixed="false"
        height="100%" :auto="index === current">
        <view v-for="(item, itemIndex) in dataList[index]" :key="itemIndex" class="bg-fff p-30 mb-20">
          <!-- Header -->
          <view class="flex items-center justify-between mb-30">
            <text class="text-28 color-999">{{ time_format(item.create_time, "yyyy-mm-dd hh:MM:ss") }}</text>
            <text class="text-32 font-bold" :style="{ color: getStatusColor(item.status) }">
              {{ getStatusText(item.status) }}
            </text>
          </view>

          <!-- Body -->
          <view class="flex-col gap-20 mb-30 px-30 py-40 bg-page round-30" @click="goDetail(item)">
            <!-- Check order_type to display correct info -->
            <template v-if="item.order_type === 'accompany'">
              <view class="text-28 color-333" v-if="item.appointment_time">预约时间：{{ time_format(item.appointment_time,
                "yyyy-mm-dd hh:MM:ss") }}</view>
              <view class="flex gap-20 mt-20" v-for="(ele, pIndex) in getAccompanyParticipants(item)"
                :key="ele.id || ele.accompany_user_id || pIndex" :class="{ 'mt-20': pIndex > 0 }">
                <custom-avatar :src="ele.accompany_avatar" size="100"></custom-avatar>
                <view class="flex-1 w-0 flex-col justify-between">
                  <view class="flex items-center justify-between gap-20">
                    <text class="text-30 color-333 font-bold flex-1 up-line-1">{{ ele.accompany_nickname }}</text>
                    <text class="text-28 color-333 font-bold">{{ ele.unit_price }}*{{ ele.duration }}{{ ele.price_unit
                      == "hour" ? "小时" : "局" }}</text>
                  </view>
                  <view class="flex items-center justify-between gap-20">
                    <text class="text-28 color-999">{{ getOrderGameName(item) }}</text>
                    <text class="text-28 font-bold color-red">
                      {{ ele.total_amount ?? ele.pay_amount }} 钻石
                    </text>
                  </view>
                </view>
              </view>
            </template>
            <template v-else-if="item.order_type === 'game_zone'">
              <view class="flex gap-20">
                <custom-avatar :src="item.order_info?.game_icon" size="100"></custom-avatar>
                <view class="flex-1 flex-col justify-between">
                  <view class="flex items-center justify-between gap-20">
                    <text class="text-30 color-333 font-bold flex-1 up-line-1">{{ item.order_info?.zone_title }}</text>
                    <text class="text-28 color-333 font-bold">{{ item.order_info?.unit_price }}*{{
                      item.order_info?.duration }}{{ item.order_info?.price_unit == "hour" ? "小时" : "局" }}</text>
                  </view>
                  <view class="flex items-center justify-between gap-20">
                    <text class="text-28 color-999">{{ item.order_info?.game_name }}</text>
                    <text class="text-28 font-bold color-red">
                      {{ item.order_info?.pay_amount }} 钻石
                    </text>
                  </view>
                </view>
              </view>
            </template>
          </view>
          <view class="flex justify-end items-center gap-20 flex-wrap">
            <template v-if="item.handler_type == 'club' && item.status !== 'cancelled'">
              <view>
                <custom-button text="售后上诉" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="goAppeal(item)"></custom-button>
              </view>
            </template>
            <template v-if="item.status === 'processing'">
              <view>
                <custom-button text="取消售后" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('cancel_after_sale', item)"></custom-button>
              </view>
            </template>
            <template v-if="item.status === 'processed' || item.status === 'cancelled'">
              <view>
                <custom-button text="删除售后" size="26" height="60rpx" color="#f7f8fa" fontColor="#333"
                  @click.stop="handleAction('delete_after_sale', item)"></custom-button>
              </view>
            </template>
          </view>
        </view>
      </z-paging>
    </swiper-item>
  </swiper>
  <custom-modal v-model:show="showModal" :title="modalTitle" :content="modalContent" @confirm="onModalConfirm"
    @cancel="showModal = false"></custom-modal>
</view>
</template>

<script setup>
import { ref } from "vue";
import { onShow } from "@dcloudio/uni-app";
import { toast } from "@/utils/common";
import { time_format } from "@/utils/mixins.js";
import { useOrderStore } from "@/store/order";
import { getAccompanyParticipants, getOrderGameName } from "@/utils/orderParticipants.js";

const orderStore = useOrderStore();
const paging = ref(null);
const current = ref(0);

const showModal = ref(false);
const modalTitle = ref("提示");
const modalContent = ref("");
const currentAction = ref("");
const currentItem = ref(null);

const tabs = [
  { name: "全部", value: "" },
  { name: "处理中", value: "processing" },
  { name: "已处理", value: "processed" },
  { name: "已取消", value: "cancelled" },
];

const dataList = ref(tabs.map(() => []));

onShow(() => {
  if (orderStore.updatedOrder) {
    updateLocalList(orderStore.updatedOrder);
    orderStore.clearUpdatedOrder();
  }
});

const onTabChange = (item) => {
  current.value = item.index;
  paging.value[item.index].reload();
};

const onSwiperChange = (e) => {
  current.value = e.detail.current;
  if (e.detail.source === "touch") {
    paging.value[e.detail.current]?.reload();
  }
};

const queryList = async (pageNo, pageSize, tabIndex) => {
  try {
    const tab = tabs[tabIndex];
    const res = await uni.$api.getMyAfterSaleList({
      page: pageNo,
      limit: pageSize,
      user_type: "user",
      status: tab.value,
    });
    if (paging.value && paging.value[tabIndex]) {
      paging.value[tabIndex].complete(res.data.list || []);
    }
  } catch (e) {
    if (paging.value && paging.value[tabIndex]) {
      paging.value[tabIndex].complete(false);
    }
  }
};

const getStatusColor = (status) => {
  const map = {
    processing: "#FF8D28",
    processed: "#59A3FF",
    cancelled: "#999999",
  };
  return map[status] || "#333";
};

const getStatusText = (status) => {
  const map = {
    processing: "处理中",
    processed: "已处理",
    cancelled: "已取消",
  };
  return map[status] || status;
};

const goDetail = (item) => {
  uni.navigateTo({
    url: `/pages/order/user/after-sale-detail`,
    params: {
      after_sale_id: item.id,
      user_type: "user",
    },
  });
};

const goAppeal = (item) => {
  uni.navigateTo({
    url: `/pages/order/user/after-sale-appeal`,
    params: {
      after_sale_id: item.id,
      process_remark: item.process_remark || "",
    },
  });
};

const handleAction = (action, item) => {
  currentItem.value = item;
  currentAction.value = action;
  if (action === "cancel_after_sale") {
    modalTitle.value = "取消售后";
    modalContent.value = "确定要取消售后申请吗？";
    showModal.value = true;
  } else if (action === "delete_after_sale") {
    modalTitle.value = "删除售后";
    modalContent.value = "确定要删除该售后记录吗？";
    showModal.value = true;
  }
};

const onModalConfirm = async () => {
  try {
    const item = currentItem.value;
    if (currentAction.value === "cancel_after_sale") {
      await uni.$api.cancelAfterSale({ after_sale_id: item.id });
      toast("售后已取消");
      updateLocalList({ id: item.id, status: "cancelled" });
      orderStore.setUpdatedOrder({ id: item.id, status: "cancelled" }, "after_sale");
    } else if (currentAction.value === "delete_after_sale") {
      await uni.$api.deleteAfterSale({ after_sale_id: item.id });
      toast("售后已删除");
      updateLocalList({ id: item.id, _delete: true });
      orderStore.setUpdatedOrder({ id: item.id, _delete: true }, "after_sale");
    }
    showModal.value = false;
  } catch (e) {
    console.error(e);
  }
};

const updateLocalList = (updated) => {
  if (updated.orderType !== "after_sale") return;
  const targetId = updated.id || updated.order_id;
  dataList.value.forEach((list, tabIndex) => {
    const idx = list.findIndex((item) => item.id == targetId);
    if (idx !== -1) {
      if (updated._delete) {
        list.splice(idx, 1);
      } else {
        const item = list[idx];
        Object.assign(item, updated);
        if (tabIndex !== 0) {
          // Not "All" tab
          const tabValue = tabs[tabIndex].value;
          if (tabValue && updated.status && tabValue !== updated.status) {
            list.splice(idx, 1);
          }
        }
      }
    }
  });
};
</script>

<style lang="scss" scoped></style>
