<template>
	<view class="h-full bg-fff" :style="{ backgroundImage: `url(${uni.$imageURL}/app-static/home/bg.png)` }"
		style="background-size: 100% auto; background-position: top center; background-repeat: no-repeat">
		<!-- z-paging 分页组件 -->
		<z-paging ref="paging" v-model="list" @query="queryList" :refresher-enabled="false" :default-page-size="10">
			<!-- 顶部自定义导航栏 -->
			<template #top>
				<up-status-bar></up-status-bar>
				<view class="flex items-center px-30 py-8">
					<!-- <image :src="`${uni.$imageURL}/app-static/home/home_text.png`" class="flex-none" style="width: 76rpx; max-height: 60rpx" mode="widthFix"></image> -->
					<text class="text-40 color-333" style="font-family: youshebiaoti; letter-spacing: 4rpx">首页</text>
					<view class="flex-1 bg-fff round-full pl-30 pr-6 flex items-center justify-between ml-20"
						style="height: 64rpx" @click="onSearch">
						<image :src="`${uni.$imageURL}/app-static/home/search.png`" class="size-32 flex-none"></image>
						<text class="flex-1 text-28 ml-20 color-999" placeholder="搜索"
							placeholder-class="color-999">搜索</text>
						<custom-button text="搜索" width="120rpx" size="28" weight="normal" height="52rpx"
							@click="onSearch"></custom-button>
					</view>
				</view>
				<custom-login-modal />
			</template>

			<!-- 页面内容 -->
			<view class="px-30 pt-20">
				<!-- Banner 轮播图 -->
				<view class="mb-40" v-if="bannerList.length">
					<up-swiper :list="bannerList" keyName="url" height="166rpx" radius="16" indicator
						indicatorMode="dot" @click="swiperClick"></up-swiper>
				</view>

				<!-- 功能菜单区 -->
				<view class="flex mb-40">
					<image src="/static/images/banner_1.png" class="transform-1" style="height: 288rpx" mode="heightFix"
						@click="navTo('home/quick-order')" />
					<view class="flex-col gap-14 transform-2">
						<image src="/static/images/banner_2.png" style="height: 130rpx" mode="heightFix"
							@click="navTo('home/game')" />
						<view class="flex justify-end">
							<image src="/static/images/banner_3.png" style="height: 144rpx" mode="heightFix"
								@click="navTo('home/club/list')" />
							<image src="/static/images/banner_4.png" style="height: 144rpx" mode="heightFix"
								@click="navTo('order/user/after-sale-list')" />
						</view>
					</view>
				</view>

				<!-- 首页推荐位 -->
				<view v-if="showFeaturedSection" class="mb-40">
					<!-- 新店开业 / 热门陪玩 -->
					<view class="featured-row flex  mb-30">
						<!-- 新店开业 -->
						<view v-if="newStores.length" class="featured-block flex-1 relative overflow-hidden">
							<image src="/static/images/home_bg_new_store.png" class="featured-block__bg"
								mode="scaleToFill"></image>
							<view class="featured-block__content absolute flex items-center"
								:class="newStores.length === 1 ? 'featured-block__content--single justify-start' : 'justify-between'"
								style="margin-top: 20rpx;">
								<view v-for="item in newStores" :key="item.id"
									class="featured-item flex-col overflow-hidden"
									:class="newStores.length === 1 ? 'featured-item--single' : 'featured-item--multi px-4'"
									@click="navToClubDetail(item)">
									<image :src="getImageUrl(item.logo, '/static/images/home_placeholder_logo.png')"
										class="featured-avatar round-20 bg-fff" mode="aspectFill"></image>
									<text class="featured-item-name up-line-1"
										style="text-align: center;">{{ item.club_name }}</text>
								</view>
							</view>
						</view>
						<!-- 热门陪玩 -->
						<view v-if="hotAccompanies.length" class="featured-block flex-1 relative overflow-hidden">
							<image src="/static/images/home_bg_hot_accompany.png" class="featured-block__bg"
								mode="scaleToFill"></image>
							<view class="featured-block__content absolute flex items-center"
								:class="hotAccompanies.length === 1 ? 'featured-block__content--hot-single justify-start' : 'justify-between'"
								style="margin-top: 20rpx;">
								<view v-for="item in hotAccompanies" :key="item.accompany_id"
									class="featured-item flex-col overflow-hidden"
									:class="hotAccompanies.length === 1 ? 'featured-item--single' : 'featured-item--multi px-4'"
									@click="navToAccompanyDetail(item)">
									<image :src="getImageUrl(item.avatar, '/static/images/home_placeholder_logo.png')"
										class="featured-avatar round-20 bg-fff" mode="aspectFill"></image>
									<text class="featured-item-name up-line-1"
										style="text-align: center;">{{ item.nickname }}</text>
								</view>
							</view>
						</view>
					</view>
					<!-- 首页俱乐部 -->
					<view v-if="homeClubs.length" class="flex flex-wrap gap-20">
						<view v-for="item in homeClubs" :key="item.id"
							class="featured-club-card bg-fff round-16 overflow-hidden shadow"
							@click="navToClubDetail(item)">
							<image :src="getImageUrl(item.logo, '/static/images/home_placeholder_logo.png')"
								class="featured-club-card__cover w-full" mode="aspectFill"></image>
							<view class="p-20">
								<text class="text-28 font-bold color-333 up-line-1">{{ item.club_name }}</text>
								<text class="text-24 color-999 up-line-2 mt-10 block">{{ item.intro || '暂无简介' }}</text>
							</view>
						</view>
					</view>
				</view>

				<!-- 帖子动态 Header -->
				<view class="flex items-end mb-20">
					<!-- <image :src="`${uni.$imageURL}/app-static/home/dynamic_text.png`" style="width: 152rpx; max-height: 60rpx" mode="widthFix"></image> -->
					<text class="text-40 color-333" style="font-family: youshebiaoti; letter-spacing: 4rpx">帖子</text>
					<text class="text-40 color-blue" style="font-family: youshebiaoti; letter-spacing: 4rpx">动态</text>
				</view>
			</view>

			<!-- 帖子列表 (自定义双列布局，解决数据同步问题) -->
			<view class="pb-100 pt-20 flex items-start px-20 bg-fff justify-between">
				<!-- 左列 -->
				<view class="flex-col gap-20" style="width: 345rpx">
					<view v-for="item in leftList" :key="item.id"
						class="bg-fff round-16 overflow-hidden shadow flex-col w-full" @click="navToDetail(item)">
						<template v-if="item.type == 'post'">
							<view class="relative w-full">
								<image :src="`${uni.$imageURL}${getPostCoverPath(item)}`" mode="widthFix"
									class="w-full bg-fff block" style="min-height: 200rpx"></image>
								<view v-if="isVideoPost(item)"
									class="absolute flex items-center justify-center post-video-play">
									<up-icon name="play-circle-fill" color="#ffffff" size="80rpx"></up-icon>
								</view>
							</view>
							<view class="p-20">
								<view class="text-24 color-1c mb-20 up-line-2">{{ item.title }}</view>
								<view class="flex justify-between items-center">
									<view class="flex items-center flex-1 overflow-hidden mr-20"
										@click.stop="navToUserHome(item)">
										<custom-avatar :src="item.user_avatar" size="40"></custom-avatar>
										<text class="text-24 color-333 up-line-1 ml-10">{{ item.user_nickname }}</text>
									</view>
									<view class="flex items-center flex-none" @click.stop="toggleItemLike(item)">
										<image v-if="item.is_liked"
											:src="`${uni.$imageURL}/app-static/common/like_y.png`"
											class="size-32 mr-10"></image>
										<image v-else :src="`${uni.$imageURL}/app-static/common/like.png`"
											class="size-32 mr-10"></image>
										<text class="text-24 color-999">{{ item.like_count }}</text>
									</view>
								</view>
							</view>
						</template>
						<template v-else-if="item.type == 'ad'">
							<view class="flex-col relative w-full">
								<view class="text-24 color-fff absolute top-0 right-0 z-10 px-20 py-4"
									style="background-color: rgba(0, 0, 0, 0.3); border-bottom-left-radius: 20rpx">广告
								</view>
								<image :src="`${uni.$imageURL}${item.images[0]}`" mode="widthFix" class="w-full"
									style="min-height: 200rpx"></image>
								<view class="p-20">
									<text class="text-24 color-1c up-line-2">{{ item.title }}</text>
								</view>
							</view>
						</template>
					</view>
				</view>
				<!-- 右列 -->
				<view class="flex-col gap-20" style="width: 345rpx">
					<view v-for="item in rightList" :key="item.id"
						class="bg-fff round-16 overflow-hidden shadow flex-col w-full" @click="navToDetail(item)">
						<template v-if="item.type == 'post'">
							<view class="relative w-full">
								<image :src="`${uni.$imageURL}${getPostCoverPath(item)}`" mode="widthFix"
									class="w-full bg-fff block" style="min-height: 200rpx"></image>
								<view v-if="isVideoPost(item)"
									class="absolute flex items-center justify-center post-video-play">
									<up-icon name="play-circle-fill" color="#ffffff" size="80rpx"></up-icon>
								</view>
							</view>
							<view class="p-20">
								<view class="text-24 color-1c mb-20 up-line-2">{{ item.title }}</view>
								<view class="flex justify-between items-center">
									<view class="flex items-center flex-1 overflow-hidden mr-20"
										@click.stop="navToUserHome(item)">
										<custom-avatar :src="item.user_avatar" size="40"></custom-avatar>
										<text class="text-24 color-333 up-line-1 ml-10">{{ item.user_nickname }}</text>
									</view>
									<view class="flex items-center flex-none" @click.stop="toggleItemLike(item)">
										<image v-if="item.is_liked"
											:src="`${uni.$imageURL}/app-static/common/like_y.png`"
											class="size-32 mr-10"></image>
										<image v-else :src="`${uni.$imageURL}/app-static/common/like.png`"
											class="size-32 mr-10"></image>
										<text class="text-24 color-999">{{ item.like_count }}</text>
									</view>
								</view>
							</view>
						</template>
						<template v-else-if="item.type == 'ad'">
							<view class="flex-col relative w-full">
								<view class="text-24 color-fff absolute top-0 right-0 z-10 px-20 py-4"
									style="background-color: rgba(0, 0, 0, 0.3); border-bottom-left-radius: 20rpx">广告
								</view>
								<image :src="`${uni.$imageURL}${item.images[0]}`" mode="widthFix" class="w-full"
									style="min-height: 200rpx"></image>
								<view class="p-20">
									<text class="text-24 color-1c up-line-2">{{ item.title }}</text>
								</view>
							</view>
						</template>
					</view>
				</view>
			</view>
		</z-paging>
		<custom-tabbar current="home"></custom-tabbar>
		<custom-modal v-model:show="showCancelListLikeModal" content="确认取消点赞吗？"
			@confirm="confirmCancelItemLike"></custom-modal>
		<custom-post-protocol-modal ref="postProtocolRef" />
		<custom-hot-update-popup />
	</view>
</template>
<script setup>
	import {
		ref,
		computed
	} from "vue";
	import {
		onLoad,
		onShow
	} from "@dcloudio/uni-app";
	import {
		toast,
		getPostCoverPath,
		isVideoPost
	} from "@/utils/common";
	import {
		usePostStore
	} from "@/store/post";
	import navigateToPage from "@/utils/navigates";
	import storage from "@/utils/storage";
	import userApi from "@/api/user";
	const postStore = usePostStore();

	onShow(() => {
		uni.hideTabBar();
		// 从 Store 同步数据（替代静默请求）
		postStore.syncList(list.value);
	});
	const refreshSplashCache = async () => {
		const platform = String(uni.getSystemInfoSync()?.platform || "android").toLowerCase();
		try {
			const res = await userApi.getSplashGuide({
				platform,
			});
			if (res?.code !== 1) return;
			if (res?.data?.image) {
				storage.set("splash_guide_cache", res.data, 24 * 60 * 60);
				return;
			}
			storage.set(
				"splash_guide_cache", {
					__splash_empty: 1,
				},
				24 * 60 * 60,
			);
		} catch (e) {}
	};

	// 状态栏与导航栏高度
	const statusBarHeight = ref(0);

	// 轮播图数据
	const bannerList = ref([]);
	const postProtocolRef = ref(null);

	// 首页推荐位数据
	const newStores = ref([]);
	const homeClubs = ref([]);
	const hotAccompanies = ref([]);
	const showFeaturedSection = computed(
		() => newStores.value.length || homeClubs.value.length || hotAccompanies.value.length,
	);

	// 获取首页推荐位
	const getFeaturedData = () => {
		uni.$api
			.getHomeFeatured()
			.then((res) => {
				if (res.code !== 1) return;
				const data = res.data || {};
				newStores.value = data.new_stores || [];
				homeClubs.value = data.home_clubs || [];
				hotAccompanies.value = data.hot_accompanies || [];
			})
			.catch(() => {});
	};

	// 图片地址处理
	const getImageUrl = (path, fallback = "") => {
		if (!path) return fallback;
		if (/^https?:\/\//.test(path)) return path;
		return uni.$imageURL + path;
	};

	// 跳转俱乐部详情
	const navToClubDetail = (item) => {
		if (!item?.id) return;
		uni.navigateTo({
			url: "/pages/home/club/detail",
			params: {
				id: item.id
			},
		});
	};

	// 跳转陪玩详情
	const navToAccompanyDetail = (item) => {
		if (!item?.user_id) return;
		uni.navigateTo({
			url: "/pages/team/detail",
			params: {
				id: item.user_id
			},
		});
	};

	// 获取轮播图
	const getBannerData = () => {
		uni.$api
			.getBannerList({
				position: "home",
			})
			.then((res) => {
				if (res.code === 1) {
					// 假设接口返回的是 image 字段，处理完整路径
					let list = res.data.list || res.data || [];
					bannerList.value = list.map((item) => ({
						...item,
						url: item.image ? uni.$imageURL + item.image : "",
					}));
				}
			});
	};

	// 跳转到用户主页
	const navToUserHome = (item) => {
		if (!item.user_id && !item.uid) return;
		uni.navigateTo({
			url: "/pages/mine/user/user-home",
			params: {
				id: item.user_id || item.uid,
			},
		});
	};

	// 分页组件
	const paging = ref(null);
	const list = ref([]);
	// 瀑布流双列数据 (基于 list 计算，解决引用丢失问题)
	const leftList = computed(() => list.value.filter((_, index) => index % 2 === 0));
	const rightList = computed(() => list.value.filter((_, index) => index % 2 !== 0));

	const showCancelListLikeModal = ref(false);
	const currentLikeItem = ref(null);

	onLoad(() => {
		try {
			uni.loadFontFace({
				family: "youshebiaoti",
				source: `url("${uni.$imageURL}/static/fonts/ttfs/YouSheBiaoTiHei-2.ttf")`,
				success() {
					console.log("success");
				},
				fail(err) {
					console.log("fail", err);
				},
			});
		} catch (e) {
			console.log("getUserVip", e);
		}
		const sysInfo = uni.getSystemInfoSync();
		statusBarHeight.value = sysInfo.statusBarHeight;
		getBannerData();
		getFeaturedData();
		refreshSplashCache();
	});

	// 帖子列表接口联调
	const rand_token = ref();
	const queryList = (pageNo, pageSize) => {
		const params = {
			page: pageNo,
			limit: pageSize,
			rand_token: rand_token.value,
		};

		uni.$api
			.getPostList(params)
			.then((res) => {
				// 兼容处理：如果是数组直接使用，如果是对象尝试取 list 或 data
				paging.value.complete(res.data.list);
				rand_token.value = res.data.rand_token;
			})
			.catch((err) => {
				paging.value.complete(false);
			});
	};

	const toggleItemLike = (item) => {
		if (!item.id) return;
		if (!item.is_liked) {
			uni.$api
				.postLike({
					post_id: item.id,
				})
				.then((res) => {
					item.is_liked = true;
					if (typeof item.like_count === "number") {
						item.like_count += 1;
					}
					// 更新 Store
					postStore.updatePostStatus(item.id, {
						is_liked: item.is_liked,
						like_count: item.like_count,
					});
				});
			return;
		}
		currentLikeItem.value = item;
		showCancelListLikeModal.value = true;
	};

	const confirmCancelItemLike = async () => {
		const item = currentLikeItem.value;
		if (!item || !item.id) {
			showCancelListLikeModal.value = false;
			return;
		}
		try {
			await uni.$api.postLike({
				post_id: item.id,
			});
			item.is_liked = false;
			if (typeof item.like_count === "number" && item.like_count > 0) {
				item.like_count -= 1;
			}
			// 更新 Store
			postStore.updatePostStatus(item.id, {
				is_liked: item.is_liked,
				like_count: item.like_count,
			});
		} catch (e) {
			toast("操作失败，请稍后重试");
		} finally {
			currentLikeItem.value = null;
			showCancelListLikeModal.value = false;
		}
	};

	// 搜索点击
	const onSearch = () => {
		uni.navigateTo({
			url: "/pages/team/search",
			params: {
				type: "post",
			},
		});
	};

	// 导航跳转
	const navTo = (type) => {
		uni.navigateTo({
			url: `/pages/${type}`,
		});
	};

	// 详情跳转
	const navToDetail = (item) => {
		if (!item.id) return;
		if (item.type === "ad") {
			if (item.link_type === "none")
				return uni.navigateTo({
					url: "/pages/home/adDetail?id=" + item.id,
				});
			navigateToPage(item.link_type, item.link_value, item.link_name, item.id);
			return;
		}
		postProtocolRef.value?.open({
			url: "/pages/home/post-detail",
			params: {
				id: item.id,
			},
		});
	};
	const swiperClick = (index) => {
		const params = bannerList.value[index];
		navigateToPage(params.link_type, params.link_value, params.link_name, params.id);
	};
</script>
<style scoped>
	.transform-1 {
		/* transform: rotate(4deg);
  transform-origin: center center; */
		margin-right: -20rpx;
	}

	/* .transform-2 {
  transform: rotate(4deg);
  transform-origin: center center;
} */

	.featured-row {
		align-items: stretch;
	}

	.featured-block {
		height: 188rpx;
	}

	.featured-block__bg {
		position: absolute;
		top: 0;
		left: 0;
		width: 100%;
		height: 100%;
	}

	.featured-block__content {
		top: 52rpx;
		left: 12rpx;
		right: 12rpx;
		bottom: 16rpx;
		z-index: 2;
	}

	.featured-block__content--single {
		left: 40rpx;
	}

	.featured-block__content--hot-single {
		left: 72rpx;
	}

	.featured-avatar {
		width: 68rpx;
		height: 68rpx;
		flex-shrink: 0;
	}

	.featured-item-name {
		width: 100%;
		margin-top: 8rpx;
		font-size: 20rpx;
		font-weight: 400;
		color: #ffffff;
		text-align: center;
		line-height: 28rpx;
	}

	.featured-item--single {
		align-items: flex-start;
		flex: none;
	}

	.featured-item--multi {
		align-items: center;
		flex: 1;
	}

	.featured-item--single .featured-item-name {
		text-align: left;
	}

	.featured-club-card {
		width: 335rpx;
	}

	.featured-club-card__cover {
		height: 335rpx;
		background-color: #f5f5f5;
	}

	.post-video-play {
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		background-color: rgba(0, 0, 0, 0.15);
	}
</style>