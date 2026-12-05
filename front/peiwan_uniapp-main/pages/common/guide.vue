<template>
	<view class="w-full h-full bg-fff">
		<swiper class="w-full h-full" :indicator-dots="true" indicator-active-color="#3c9cff">
			<swiper-item v-for="(item, index) in guideList" :key="item.id || index">
				<view class="w-full h-full relative ">
					<image :src="`${uni.$imageURL}${item.image}`" mode="aspectFill" class="w-full h-full" />

					<!-- 最后一页显示立即体验按钮 -->
					<view v-if="index === guideList.length - 1" class="start-btn absolute flex-row justify-center">
						<custom-button text="立即体验" :width="320" :height="88" radius="44"
							@click="handleStart"></custom-button>
					</view>
				</view>
			</swiper-item>
		</swiper>
	</view>
</template>

<script setup>
	import {
		ref
	} from "vue";
	import {
		onLoad
	} from "@dcloudio/uni-app";
	import storage from "@/utils/storage.js";
	import userApi from "@/api/user";
	import {
		versionName
	} from "@/config.js"
	const guideList = ref([]);

	// 获取引导页列表
	const getGuideData = async () => {
		try {
			const res = await userApi.getGuideDetail({
				platform: versionName == 'ios' ? "ios" : 'android'
			});
			if (res.code === 1 && res.data && res.data.list) {
				guideList.value = res.data.list;
			} else {
				// 如果没有引导页数据，直接进入首页
				handleStart();
			}
		} catch (e) {
			handleStart();
		}
	};

	// 进入首页
	const handleStart = () => {
		// 标记已读引导页
		storage.set("is_guide_shown", true, 0); // 0 表示永久有效

		uni.switchTab({
			url: "/pages/home/index",
		});
	};

	onLoad(() => {
		getGuideData();
	});
</script>

<style lang="scss" scoped>
	.start-btn {
		width: 100%;
		bottom: 120rpx;
		left: 0;
		z-index: 10;
	}
</style>
