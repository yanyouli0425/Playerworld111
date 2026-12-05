<template>
  <view class="h-full flex-col">
    <custom-navbar title="我的推广码" color="#fff" bg-color="transparent" />
    <view class="h-full w-full absolute top-0 left-0">
      <image :src="`${uni.$imageURL}/static/images/bg_promo_1.png`" mode="scaleToFill" class="w-full h-full absolute top-0 left-0" @click="generatePoster" />
      <view class="absolute top-0 left-0 w-full h-full px-66 z-2 box-sizing-border" style="padding: 300rpx 66rpx">
        <image :src="`${uni.$imageURL}/static/images/bg_promo_2.png`" mode="widthFix" class="w-full h-full" />
      </view>
      <view class="absolute top-0 left-0 w-full h-full px-66 z-2 flex-col items-center box-sizing-border" style="padding: 220rpx 66rpx">
        <view class="bg-fff round-full flex justify-center items-center mb-20" style="width: 168rpx; height: 168rpx; overflow: hidden">
          <custom-avatar :src="userinfo.avatar" size="160" />
        </view>
        <view class="text-28 text-333 font-bold mb-20">{{ userinfo.nickname }}</view>
        <view class="text-28 text-333 pb-40">{{ posterConfig.views[4].text }}</view>
        <image :src="appurl" mode="scaleToFill" style="width: 500rpx; height: 500rpx" />
        <view class="text-32 text-333 pt-100">我的邀请码</view>
        <view class="flex-row justify-center items-center w-full pt-100">
          <custom-button text="保存到本地相册" weight="bold" size="30" font-color="#333333" color="#FFFFFF" @click="generatePoster" />
        </view>
      </view>
    </view>
    <up-poster ref="poster" :json="posterConfig"></up-poster>
  </view>
</template>
<script setup>
import { ref, computed, watch } from "vue";
import { useUserStore } from "@/store/user";
import { onLoad } from "@dcloudio/uni-app";
import { getTextWidth, toast } from "@/utils/common";
const userStore = useUserStore();
const userinfo = computed(() => userStore.userinfo);
const poster = ref(null);
const posterConfig = ref();
watch(
  userinfo,
  () => {
    posterConfig.value = {
      css: {
        width: "750rpx",
        height: "1500rpx",
        background: `${uni.$imageURL}/static/images/bg_promo_1.png`,
      },
      views: [
        {
          type: "image",
          src: `${uni.$imageURL}/static/images/bg_promo_2.png`,
          css: {
            position: "absolute",
            left: "65rpx",
            top: "276rpx",
            width: "620rpx",
            height: "922rpx",
          },
        },
        {
          type: "image",
          src: `${uni.$imageURL}${userinfo.value.avatar}`,
          css: {
            position: "absolute",
            width: "160rpx",
            height: "160rpx",
            radius: "80rpx",
            left: "295rpx",
            top: "200rpx",
          },
        },
        {
          type: "qrcode",
          text: ``,
          css: {
            position: "absolute",
            width: "500rpx",
            height: "500rpx",
            left: "125rpx",
            top: "520rpx",
          },
        },
        {
          type: "text",
          text: `${userinfo.value.nickname}`,
          css: {
            position: "absolute",
            fontSize: "28rpx",
            color: "#333333",
            fontWeight: "700",
            left: `${375 - getTextWidth(userinfo.value.nickname, 28) / 2}rpx`,
            top: "400rpx",
          },
        },
        {
          type: "text",
          text: `邀请码：${userinfo.value.nickname}`,
          css: {
            position: "absolute",
            fontSize: "28rpx",
            color: "#333333",
            left: `${375 - getTextWidth("邀请码：" + userinfo.value.nickname, 28) / 2}rpx`,
            top: "450rpx",
          },
        },
        {
          type: "text",
          text: "我的邀请码",
          css: {
            position: "absolute",
            color: "#1C1C1C",
            left: "305rpx",
            top: "1140rpx",
            fontSize: "32rpx",
            fontWeight: "700",
          },
        },
      ],
    };
  },
  { deep: true, immediate: true },
);
const appurl = ref("");

const getUserinvite = async () => {
  try {
    const result = await uni.$api.getGenerateQrCode();
    posterConfig.value.views[2].text = result.data.qr_code_invite_url;
    posterConfig.value.views[4].text = `邀请码：${result.data.invite_code || "无"}`;
    appurl.value = result.data.qr_code_base64;
  } catch (error) {
    toast("获取邀请码失败");
  }
};
onLoad(() => {
  getUserinvite();
});
const posterImage = ref("");
const generatePoster = async () => {
  try {
    uni.showLoading({
      title: "保存图片中...",
      mask: true,
    });
    const result = await poster.value.exportImage();

    uni.saveImageToPhotosAlbum({
      filePath: result.path,
      success: function () {
        uni.hideLoading();
        toast("保存图片成功");
      },
      fail: function () {
        uni.hideLoading();
        toast("保存图片失败");
      },
    });
  } catch (error) {
    uni.hideLoading();
    toast("保存图片失败");
  }
};
</script>
