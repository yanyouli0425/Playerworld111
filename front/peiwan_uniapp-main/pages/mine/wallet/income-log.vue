<template>
  <view class="h-full bg-fff">
    <z-paging ref="paging" v-model="dataList" @query="queryList" :fixed="false">
      <template #top>
        <custom-navbar title="收益记录" bg-color="#fff"></custom-navbar>
        <view class="border-b">
          <up-tabs
            :list="tabList"
            :current="currentTab"
            @change="onTabChange"
            :activeStyle="{ color: '#333', fontWeight: 'bold' }"
            :scrollable="false"
            :inactiveStyle="{ color: '#999' }"
            lineColor="#3c9cff"></up-tabs>
        </view>
      </template>
      <view class="py-20">
        <view v-for="(item, index) in dataList" :key="index" class="bg-fff p-30 flex-col border-b">
          <view class="flex justify-between items-center gap-20 mb-20">
            <view class="text-30 color-333 mb-10">{{ item.memo || (item.type === "withdraw" ? "提现" : "收入") }}</view>
            <view class="text-32 font-bold" :class="Number(item.amount) > 0 ? 'color-red' : 'color-333'">{{ item.amount > 0 ? "+" : "" }}{{ item.amount }}</view>
          </view>
          <view class="flex justify-between items-center gap-20">
            <view class="text-24 color-999">{{ time_format(item.create_time) }}</view>
            <view class="text-24 color-999">余额：{{ item.before }}</view>
          </view>
        </view>
      </view>
      <up-safe-bottom />
    </z-paging>
  </view>
</template>

<script setup>
import { ref } from "vue";
import { time_format } from "@/utils/mixins";

const paging = ref(null);
const dataList = ref([]);

// Tab配置
const tabList = ref([
  { name: "全部", value: "" },
  { name: "收入", value: "income" },
  { name: "提现", value: "withdraw" },
]);
const currentTab = ref(0);

const onTabChange = (e) => {
  currentTab.value = e.index;
  paging.value.reload();
};

const queryList = (pageNo, pageSize) => {
  const params = {
    page: pageNo,
    limit: pageSize,
    type: tabList.value[currentTab.value].value,
  };

  uni.$api
    .getIncomeLogList(params)
    .then((res) => {
      const list = res.data.list || [];
      paging.value.complete(list);
    })
    .catch(() => {
      paging.value.complete(false);
    });
};
</script>

<style lang="scss" scoped></style>
