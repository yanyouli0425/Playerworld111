<template>
  <view class="h-full flex-col bg-page">
    <custom-navbar :title="title" />
    <view class="bg-fff">
      <up-tabs :list="tabs" :current="current" @change="onTabChange" lineColor="#3c9cff" activeColor="#3c9cff" inactiveColor="#333333" :scrollable="false"></up-tabs>
    </view>
    <view class="flex-1 h-0">
      <swiper class="h-full" :current="current" @change="onSwiperChange">
        <swiper-item>
          <z-paging ref="activityPaging" v-model="activityList" @query="queryActivityList">
            <view class="p-20 flex-col gap-20">
              <view v-for="(item, index) in activityList" :key="index" class="bg-fff round-16 p-20 flex-col gap-20" @click="toActivityDetail(item)">
                <image :src="item.cover ? uni.$imageURL + item.cover : ''" mode="aspectFill" class="w-full round-12" style="height: 300rpx; background-color: #f5f5f5" />
                <view class="flex-col gap-20">
                  <text class="text-32 font-bold color-333 up-line-1">{{ item.title }}</text>
                  <view class="flex-row justify-between items-center">
                    <text class="text-28 color-999">{{ time_format(item.start_time, "yyyy/mm/dd") }} - {{ time_format(item.end_time, "yyyy/mm/dd") }}</text>
                    <view class="flex-row items-center">
                      <text class="text-24 color-666 mr-10">查看详情</text>
                      <up-icon name="arrow-right" size="24rpx" color="#666"></up-icon>
                    </view>
                  </view>
                </view>
              </view>
            </view>
          </z-paging>
        </swiper-item>
        <swiper-item>
          <z-paging ref="announcementPaging" v-model="announcementList" @query="queryAnnouncementList">
            <view class="p-20 flex-col gap-20">
              <view v-for="(item, index) in announcementList" :key="index" class="bg-fff round-16 p-20 flex-col gap-20" @click="toAnnouncementDetail(item)">
                <image v-if="item.cover" :src="uni.$imageURL + item.cover" mode="aspectFill" class="w-full round-12" style="height: 300rpx; background-color: #f5f5f5" />
                <view class="flex-col gap-20">
                  <text class="text-32 font-bold color-333 up-line-1">{{ item.title }}</text>
                  <view class="flex-row justify-between items-center">
                    <text class="text-28 color-999">{{ time_format(item.publish_time_text, "yyyy/mm/dd") }}</text>
                    <view class="flex-row items-center">
                      <text class="text-24 color-666 mr-10">查看详情</text>
                      <up-icon name="arrow-right" size="24rpx" color="#666"></up-icon>
                    </view>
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
import { ref, computed } from "vue";
import { time_format } from "@/utils/mixins.js";

const current = ref(0);
const tabs = [{ name: "平台活动" }, { name: "平台公告" }];
const activityList = ref([]);
const announcementList = ref([]);
const activityPaging = ref(null);
const announcementPaging = ref(null);

const title = computed(() => tabs[current.value].name);

const onTabChange = (item) => {
  current.value = item.index;
};

const onSwiperChange = (e) => {
  current.value = e.detail.current;
};

const queryActivityList = (pageNo, pageSize) => {
  uni.$api
    .getActivityList({
      page: pageNo,
      limit: pageSize,
      scope: "platform",
    })
    .then((res) => {
      activityPaging.value.complete(res.data.list || []);
    })
    .catch(() => {
      activityPaging.value.complete(false);
    });
};

const queryAnnouncementList = (pageNo, pageSize) => {
  uni.$api
    .getAnnouncementList({
      page: pageNo,
      limit: pageSize,
    })
    .then((res) => {
      announcementPaging.value.complete(res.data.list || []);
    })
    .catch(() => {
      announcementPaging.value.complete(false);
    });
};

const toActivityDetail = (item) => {
  uni.navigateTo({
    url: `/pages/message/activityDetail?id=${item.id}`,
  });
};

const toAnnouncementDetail = (item) => {
  uni.navigateTo({
    url: `/pages/message/announcementDetail?id=${item.id}`,
  });
};
</script>

<style lang="scss" scoped></style>
