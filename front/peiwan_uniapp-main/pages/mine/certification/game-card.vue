<template><z-paging-swiper>
  <template #top>
    <custom-navbar title="游戏名片" />
    <view class="bg-fff">
      <up-tabs :list="tabs" :current="current" @change="onTabChange" lineColor="#3c9cff" activeColor="#333333"
        inactiveColor="#999999" :itemStyle="{ width: '50%', height: '88rpx' }"></up-tabs>
    </view>
  </template>

  <swiper class="h-full" :current="current" @change="onSwiperChange">
    <!-- 游戏名片 -->
    <swiper-item>
      <z-paging ref="paging1" v-model="cardList" @query="queryCardList" :auto="true">
        <view class="p-30 flex-col gap-20">
          <view class="bg-fff round-30 p-30 flex items-center" v-for="(item, index) in cardList" :key="index"
            @click="onEdit(item)">
            <image :src="getImage(item.game_icon)" class="round-20 mr-20" style="width: 200rpx; height: 200rpx"
              mode="aspectFill"></image>
            <view class="flex-1 flex-col justify-between" style="height: 160rpx">
              <view class="flex items-center justify-between">
                <text class="text-32 text-bold color-333">{{ item.game_name }}</text>
              </view>
              <text class="text-26 color-666">{{ item.rank_tag || "暂无段位" }}</text>
              <view class="flex items-center justify-between">
                <text class="text-28 color-red text-bold"
                  v-if="(item.price_audit_status === 'pass' || item.price_audit_status === 'none') && item.price > 0">
                  {{ item.price }}
                  钻石
                  /{{ item.price_unit == "hour" ? "小时" : "局" }}
                </text>
                <text class="text-28 color-999" v-else :class="getStatusClass(item.price_audit_status)">{{
                  getStatusText(item.price_audit_status) }}</text>
              </view>
            </view>
          </view>
        </view>
      </z-paging>
    </swiper-item>

    <!-- 游戏认证 -->
    <swiper-item>
      <z-paging ref="paging2" v-model="authList" @query="queryAuthList" :auto="false">
        <view class="p-30 flex-col gap-20">
          <view class="bg-fff round-30 p-30 flex items-center" v-for="(item, index) in authList" :key="index"
            @click="onAuthClick(item)">
            <image :src="getImage(item.game_icon)" class="round-20 mr-20 size-200" mode="aspectFill"></image>
            <view class="flex-1 flex-col justify-between" style="height: 160rpx">
              <text class="text-32 text-bold color-333">{{ item.game_name }}</text>
              <text class="text-28" :class="getStatusClass(item.audit_status)">{{ getStatusText(item.audit_status)
              }}</text>
            </view>
          </view>
        </view>
      </z-paging>
    </swiper-item>
  </swiper>
</z-paging-swiper></template>

<script setup>
import { ref, watch } from "vue";
import { onShow } from "@dcloudio/uni-app";
import { is_null } from "@/utils/mixins.js";

const tabs = ref([{ name: "游戏名片" }, { name: "游戏认证" }]);
const current = ref(0);
const hasLoaded = ref([true, false]); // Index 0 is auto loaded

const paging1 = ref(null);
const paging2 = ref(null);

const cardList = ref([]);
const authList = ref([]);

watch(current, (newVal) => {
  if (newVal === 1 && !hasLoaded.value[1]) {
    hasLoaded.value[1] = true;
    setTimeout(() => {
      paging2.value?.reload();
    }, 100);
  }
});
onShow(() => {
  if (current.value === 0) paging1.value?.reload();
  if (current.value === 1) paging2.value?.reload();
});
const onTabChange = (e) => {
  current.value = e.index;
};

const onSwiperChange = (e) => {
  current.value = e.detail.current;
};

// 获取游戏名片列表
const queryCardList = (pageNo, pageSize) => {
  uni.$api
    .getMyGameCardList({ page: pageNo, limit: pageSize })
    .then((res) => {
      paging1.value.complete(res.data.list || res.data || []);
    })
    .catch(() => {
      paging1.value.complete(false);
    });
};

// 获取游戏认证列表
const queryAuthList = (pageNo, pageSize) => {
  uni.$api
    .getMyGameAuthList({ page: pageNo, limit: pageSize })
    .then((res) => {
      paging2.value.complete(res.data.list || res.data || []);
    })
    .catch(() => {
      paging2.value.complete(false);
    });
};

const getImage = (url) => {
  if (!url) return "";
  if (url.startsWith("http")) return url;
  return uni.$imageURL + url;
};

const getStatusText = (status) => {
  const map = {
    none: "待完善",
    pending: "待审核",
    pass: "已通过",
    reject: "已拒绝",
  };
  return map[status] || "";
};

const getStatusClass = (status) => {
  const map = {
    none: "color-666",
    pending: "color-orange",
    pass: "color-blue",
    reject: "color-red",
  };
  return map[status] || "color-999";
};

const onEdit = (item) => {
  let data = {};
  if (item.price_audit_status === "pending") {
    data = {
      status: 0,
      mainTitle: "您的升级考核申请已提交",
      type: "back",
      subText: "返回上一页",
      params: { id: item.id },
    };
  } else if (item.price_audit_status === "reject") {
    data = {
      status: 2,
      mainTitle: "您的升级考核申请已被拒绝",
      subTitle: item.price_audit_remark,
      type: "back",
      url: `/pages/mine/certification/skill-edit`,
      mainText: "重新认证",
      subText: "返回上一页",
      params: { id: item.id, game_name: item.game_name, game_id: item.game_id },
    };
  }
  const params = !is_null(data) ? { details: data } : { id: item.id, game_name: item.game_name, game_id: item.game_id };
  console.log(params);
  uni.navigateTo({
    url: !is_null(data) ? `/pages/mine/certification/result` : `/pages/mine/certification/skill-edit`,
    params: params,
  });
};

const onAuthClick = (item) => {
  let data = {};
  if (item.audit_status === "pending") {
    data = {
      status: 0,
      mainTitle: "您的游戏认证申请已提交",
      type: "back",
      subText: "返回上一页",
      params: { id: item.id },
    };
  } else if (item.audit_status === "reject") {
    data = {
      status: 2,
      mainTitle: "您的游戏认证申请已被拒绝",
      subTitle: item.audit_remark,
      type: "back",
      url: `/pages/mine/certification/skill-form`,
      mainText: "重新认证",
      subText: "返回上一页",
      params: { id: item.id, game_name: item.game_name, game_id: item.game_id },
    };
  } else if (item.audit_status === "pass") {
    data = {
      status: 1,
      mainTitle: "恭喜您，已通过认证",
      type: "back",
      mainText: "返回上一页",
      subText: "",
      params: { isAuth: 1 },
    };
  }

  if (data.status !== undefined) {
    uni.navigateTo({
      url: "/pages/mine/certification/result",
      params: {
        details: data,
      },
    });
  }
};
</script>

<style lang="scss" scoped>
.h-full {
  height: 100%;
}

.h-120 {
  height: 120rpx;
}

.gap-20 {
  gap: 20rpx;
}

.text-warning {
  color: #ff9900;
}

.text-success {
  color: #19be6b;
}

.text-error {
  color: #fa3534;
}
</style>
