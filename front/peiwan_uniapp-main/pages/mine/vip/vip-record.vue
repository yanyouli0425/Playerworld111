<template>
  <view class="h-full bg-page flex-col">
    <custom-navbar title="开通记录" />

    <z-paging ref="paging" v-model="dataList" :fixed="false" @query="queryList" :default-page-size="10">
      <view class="px-30 py-30">
        <view v-for="(item, index) in dataList" :key="index" class="bg-fff round-20 px-30 py-40 mb-30">
          <view class="flex items-center justify-between border-b pb-20 mb-20">
            <view class="flex items-center">
              <text class="text-32 font-bold color-blue">{{ item.vip_name || "会员" }}</text>
              <text class="text-32 font-bold color-333">会员</text>
            </view>
          </view>

          <view class="flex-col gap-20">
            <view class="flex items-center">
              <text class="text-28 color-333">会员到期时间：</text>
              <text class="text-28 color-666">{{ time_format(item.expire_time, "yyyy-mm-dd") }}</text>
            </view>
            <view class="flex items-center">
              <text class="text-28 color-333">会员开通时间：</text>
              <text class="text-28 color-666">{{ time_format(item.create_time, "yyyy-mm-dd hh:MM:ss") }}</text>
            </view>
            <view class="flex items-center">
              <text class="text-28 color-333">支付方式：</text>
              <text class="text-28 color-666">{{ getPayTypeText(item.pay_type) }}</text>
            </view>
            <view class="flex items-center">
              <text class="text-28 color-333">支付金额：</text>
              <text class="text-28 color-666">¥ {{ item.price }}</text>
            </view>
          </view>
        </view>
      </view>
    </z-paging>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { time_format } from "@/utils/mixins";

const paging = ref(null);
const dataList = ref([]);

const queryList = async (pageNo, pageSize) => {
  try {
    const res = await uni.$api.getVipRecordList({
      page: pageNo,
      limit: pageSize,
    });
    paging.value.complete(res.data.list || []);
  } catch (e) {
    paging.value.complete(false);
  }
};

const getPayTypeText = (type) => {
  const map = {
    wechat: "微信",
    alipay: "支付宝",
    balance: "钻石",
  };
  return map[type] || type;
};
</script>

<style lang="scss" scoped>
.w-200 {
  width: 200rpx;
}
</style>
