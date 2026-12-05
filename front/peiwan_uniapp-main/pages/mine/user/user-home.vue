<template>
<view class="h-full bg-page flex-col">
	<view v-if="isNotFound" class="flex-1 flex-col items-center justify-center p-30">
		<up-empty mode="data" :text="notFoundText">
			<view class="mt-30">
				<custom-button text="返回" width="240rpx" height="76rpx" @click="goBack"></custom-button>
			</view>
		</up-empty>
	</view>
	<template v-else>
		<view class="pb-40 relative pt-40">
			<custom-navbar :title="isMe ? '我的主页' : 'Ta的主页'" color="#ffffff" :bg-color="'transparent'">
				<template #right v-if="!isMe && !getState">
					<view class="flex-row items-center gap-4 bg-fff px-16 py-8 round-full" @click="reportUser">
						<up-icon name="warning-fill" size="30rpx" color="#ea0018"></up-icon>
						<text class="text-24 color-red">举报</text>
					</view>
				</template>
			</custom-navbar>
			<image :src="userBackgroundSrc" mode="widthFix" class="w-full absolute top-0 left-0"
				@error="onBackgroundError" />
			<view class="flex-row items-center px-30 mt-10 relative z-10">
				<view class="bg-fff round-full flex items-center justify-center" style="width: 128rpx; height: 128rpx">
					<custom-avatar :src="displayUserInfo.avatar" size="120" border="2px solid #fff"></custom-avatar>
				</view>
				<view class="flex-1 w-0 ml-20">
					<view class="flex-row items-center flex-wrap gap-10 mb-20">
						<text class="text-32 font-bold color-fff">{{ displayUserInfo.nickname || "NikeName"
						}}</text>
						<custom-vip-level-badge v-if="userVipBadgeVisible" :vip-id="userVipBadgeProps.vipId"
							:level-name="userVipBadgeProps.levelName" :level-id="userVipBadgeProps.levelId" />
					</view>
					<view class="flex-row items-center" v-if="isLogin || !isMe">
						<text class="text-24 color-fff mr-10">ID: {{ displayUserInfo.invite_code || "---" }}</text>
						<image :src="`${uni.$imageURL}/app-static/common/copy_1.png`" mode="widthFix" class="size-40"
							@click.stop="copyId" />
					</view>
				</view>
				<image v-if="isMe" :src="`${uni.$imageURL}/app-static/common/edit.png`" class="size-48 ml-20"
					mode="widthFix" @click="editProfile"></image>
				<view class="flex-col gap-10" v-else>
					<view class="bg-fff px-30 py-14 round-full text-24 color-blue" v-if="displayUserInfo.is_accompany"
						@click="navToProfile">陪玩主页</view>
					<view class="px-30 py-14 round-full text-24 flex items-center justify-center"
						:class="displayUserInfo.is_followed ? 'bg-transparent color-fff border-white border' : 'bg-fff color-blue'"
						@click.stop="toggleFollow">
						{{ displayUserInfo.is_followed ? "已关注" : "关注" }}
					</view>
				</view>
			</view>
			<view class="flex-row items-center justify-around px-30 mt-30 pb-40 relative z-10">
				<view class="flex-col items-center flex-1" @click="navToFollowList(0)">
					<text class="text-40 font-bold color-fff mb-10">{{ displayUserInfo.following_count || 0
					}}</text>
					<text class="text-24 color-fff">{{ isMe ? "我的关注" : "Ta的关注" }}</text>
				</view>
				<view style="width: 2rpx; height: 60rpx; background-color: rgba(255, 255, 255, 0.4)"></view>
				<view class="flex-col items-center flex-1" @click="navToFollowList(1)">
					<text class="text-40 font-bold color-fff mb-10">{{ displayUserInfo.follower_count || 0 }}</text>
					<text class="text-24 color-fff">{{ isMe ? "我的粉丝" : "Ta的粉丝" }}</text>
				</view>
			</view>
			<view v-if="showVoiceIntro" class="px-30 pb-30 relative z-10">
				<view class=" round-20 px-20 py-16 flex items-center gap-20">
					<text class="text-28 color-fff flex-none">语音介绍</text>
					<view class="flex-1 w-0">
						<custom-audio-bar :voice="voiceIntro.voice_intro" :duration="voiceIntro.voice_intro_duration"
							:id="voiceAudioId"></custom-audio-bar>
					</view>
				</view>
			</view>
		</view>

		<view class="flex-1 relative z-10">
			<view class="h-full flex-col bg-fff" style="border-radius: 40rpx 40rpx 0 0; margin-top: -30rpx">
				<view class="flex-row px-60 pt-20 pb-10">
					<view v-for="tab in tabs" :key="tab.key" class="flex-col items-center justify-center mr-20"
						style="width: 120rpx" @click="changeTab(tab.key)">
						<text class="text-28" :class="currentTab === tab.key ? 'color-333 font-bold' : 'color-999'">
							{{ tab.label }}
						</text>
					</view>
				</view>

				<view class="flex-1 h-0 pt-20 relative">
					<z-paging ref="paging" v-model="currentList" @query="queryList" :fixed="false"
						:refresher-enabled="false" :auto="false">
						<view class="px-30 pb-40">
							<view class="grid grid-cols-2 gap-20">
								<view v-for="item in currentList" :key="item.id"
									class="bg-fff round-16 overflow-hidden shadow flex-col" @click="navToDetail(item)">
									<image
										:src="item.images && item.images.length ? `${uni.$imageURL}${item.images[0]}` : item.image"
										mode="aspectFill" class="w-full block" style="height: 320rpx"></image>
									<view class="p-20 flex-col justify-between flex-1">
										<view class="text-24 color-1c mb-20 up-line-2">{{ item.title }}</view>
										<view class="flex justify-between items-center">
											<view class="flex items-center flex-1 overflow-hidden mr-10">
												<custom-avatar
													:src="item.user_avatar || item.avatar || displayUserInfo.avatar"
													size="40"></custom-avatar>
												<text class="text-24 color-333 up-line-1 ml-10">{{
													item.user_nickname ||
													item.nickname || displayUserInfo.nickname }}</text>
											</view>
											<view class="flex items-center flex-none"
												@click.stop="toggleItemLike(item)">
												<image v-if="item.is_liked"
													:src="`${uni.$imageURL}/app-static/common/like_y.png`"
													class="size-32 mr-10"></image>
												<image v-else :src="`${uni.$imageURL}/app-static/common/like.png`"
													class="size-32 mr-10"></image>
												<text class="text-24 color-999">{{ item.like_count || item.likes ||
													0 }}</text>
											</view>
										</view>
									</view>
								</view>
							</view>
						</view>
					</z-paging>
				</view>
			</view>
		</view>
		<!-- 取消关注确认弹窗 -->
		<custom-modal v-model:show="showUnfollowModal" content="确定不再关注TA了吗？" @confirm="confirmUnfollow"></custom-modal>
		<!-- 取消点赞确认弹窗 -->
		<custom-modal v-model:show="showCancelListLikeModal" content="确认取消点赞吗？"
			@confirm="confirmCancelItemLike"></custom-modal>
		<custom-post-protocol-modal ref="postProtocolRef" />
	</template>
</view>
</template>

<script setup>
import {
	ref,
	computed,
	nextTick,
	watch
} from "vue";
import {
	onShow,
	onLoad
} from "@dcloudio/uni-app";
import {
	useLoginStore
} from "@/store/login";
import {
	useUserStore
} from "@/store/user";
import {
	usePostStore
} from "@/store/post";
import {
	copyText,
	toast
} from "@/utils/common";
import storage from "@/utils/storage";
import {
	useVersionStore
} from "@/store/version";
import { pickVipBadgeProps } from "@/components/custom-vip-level-badge/vipLevelBadge.js";
import { fetchUserProfile } from "@/utils/fetchUserProfile.js";

const versionStore = useVersionStore();
const getState = computed(() => versionStore.getState);
const loginStore = useLoginStore();
const isLogin = computed(() => loginStore.isLogin);
const userStore = useUserStore();
const postStore = usePostStore();

const defaultBackground = `${uni.$imageURL}/app-static/common/bg_user_home.png`;
const backgroundFailed = ref(false);

const targetUserId = ref("");
const pageUserInfo = ref({});
const isNotFound = ref(false);
const notFoundText = ref("用户不存在或已注销");
const showUnfollowModal = ref(false);
const showCancelListLikeModal = ref(false);
const currentLikeItem = ref(null);
const postProtocolRef = ref(null);

const isMe = computed(() => {
	return !targetUserId.value || targetUserId.value == userStore.userinfo.id;
});

const displayUserInfo = computed(() => {
	return pageUserInfo.value || {};
});

const userVipBadgeProps = computed(() => {
	if (isMe.value) {
		const fromUserVip = pickVipBadgeProps(userStore.vipinfo || {}, 'userVip');
		if (fromUserVip.levelName) return fromUserVip;
		return pickVipBadgeProps(displayUserInfo.value || {}, 'profile');
	}
	return pickVipBadgeProps(displayUserInfo.value || {}, 'profile');
});
const userVipBadgeVisible = computed(() => {
	const { vipId, levelName, levelId } = userVipBadgeProps.value;
	return !!levelName && (!!vipId || !!levelId);
});

const viewUserId = computed(() => {
	const val = displayUserInfo.value?.user_id || displayUserInfo.value?.id || "";
	return val ? String(val) : "";
});

const VOICE_CACHE_KEY_PREFIX = "user_profile_voice_intro_cache_";
const getVoiceCacheKey = (userId) => {
	const uid = userId ? String(userId) : "";
	if (!uid) return "";
	return `${VOICE_CACHE_KEY_PREFIX}${uid}`;
};

const voiceIntro = ref({
	user_id: "",
	voice_intro: "",
	voice_intro_duration: 0
});
const voiceAudioId = computed(() => `user_home_voice_${viewUserId.value || "0"}`);
const showVoiceIntro = computed(() => {
	if (!isMe.value) return false;
	if (!viewUserId.value) return false;
	if (String(voiceIntro.value.user_id || "") !== String(viewUserId.value)) return false;
	return !!voiceIntro.value.voice_intro;
});

const loadLocalVoiceIntro = () => {
	const uid = viewUserId.value;
	if (!uid || !isMe.value) {
		voiceIntro.value = {
			user_id: "",
			voice_intro: "",
			voice_intro_duration: 0
		};
		return;
	}
	const key = getVoiceCacheKey(uid);
	const cached = key ? storage.get(key, null) : null;
	if (!cached || String(cached.user_id || "") !== uid || !cached.voice_intro) {
		voiceIntro.value = {
			user_id: "",
			voice_intro: "",
			voice_intro_duration: 0
		};
		return;
	}
	voiceIntro.value = {
		user_id: String(cached.user_id || ""),
		voice_intro: String(cached.voice_intro || ""),
		voice_intro_duration: Number(cached.voice_intro_duration || 0) || 0,
	};
};

const userBackgroundSrc = computed(() => {
	if (backgroundFailed.value) return defaultBackground;
	if (displayUserInfo.value?.background_image)
		return `${uni.$imageURL}${displayUserInfo.value.background_image}`;
	return defaultBackground;
});

const onBackgroundError = () => {
	backgroundFailed.value = true;
};

watch(
	() => displayUserInfo.value?.background_image,
	() => {
		backgroundFailed.value = false;
	},
);

// 关注/取消关注
const toggleFollow = () => {
	if (displayUserInfo.value.is_followed) {
		showUnfollowModal.value = true;
	} else {
		handleFollow();
	}
};

const confirmUnfollow = () => {
	handleFollow();
};

const handleFollow = async () => {
	const res = await uni.$api.followUser({
		followed_user_id: displayUserInfo.value.user_id || displayUserInfo.value.id,
	});
	if (res.code === 1) {
		if (!isMe.value) {
			pageUserInfo.value.is_followed = !pageUserInfo.value.is_followed;
		}
		showUnfollowModal.value = false;
		toast(res.msg);
	}
};

const tabs = [{
	key: "dynamic",
	label: "动态"
},
{
	key: "liked",
	label: "赞过"
},
{
	key: "collect",
	label: "收藏"
},
];

const currentTab = ref("dynamic");

const currentList = ref([]);
const paging = ref(null);
const copyId = () => copyText(displayUserInfo.value.invite_code);
// 监听tab变化，重置列表
const changeTab = (key) => {
	currentTab.value = key;
	paging.value.reload();
};

const queryList = (pageNo, pageSize) => {
	if (isNotFound.value) {
		paging.value.complete([]);
		return;
	}
	const params = {
		page: pageNo,
		limit: pageSize,
	};
	if (targetUserId.value) {
		params.user_id = targetUserId.value;
	}

	let promise;
	if (currentTab.value === "dynamic") {
		promise = uni.$api.getUserPosts(params);
	} else if (currentTab.value === "liked") {
		promise = uni.$api.getMyLikedPostList(params);
	} else if (currentTab.value === "collect") {
		promise = uni.$api.getMyCollectedPostList(params);
	}

	if (promise) {
		promise
			.then((res) => {
				// 兼容处理
				const list = res.data.list || [];
				paging.value.complete(list);
			})
			.catch(() => {
				paging.value.complete(false);
			});
	} else {
		paging.value.complete([]);
	}
};

onLoad(async (options) => {
	let id = options.id || userStore.userinfo.id;
	if (id) {
		targetUserId.value = id;
		// 列表加载
		nextTick(() => {
			paging.value?.reload();
		});
	} else {
		isNotFound.value = true;
	}
});

onShow(() => {
	if (targetUserId.value) {
		// 获取用户信息（关注数、粉丝数等）
		fetchUserProfile({
			user_id: targetUserId.value
		})
			.then((res) => {
				const data = res?.data || res;
				if (res?.code !== undefined && res?.code !== 1) {
					isNotFound.value = true;
					notFoundText.value = res?.msg || "用户不存在或已注销";
					pageUserInfo.value = {};
					return;
				}
				if (!data || (!data.user_id && !data.id)) {
					isNotFound.value = true;
					notFoundText.value = "用户不存在或已注销";
					pageUserInfo.value = {};
					return;
				}
				isNotFound.value = false;
				pageUserInfo.value = data;

				if (isMe.value) {
					const info = pageUserInfo.value;
					const storeInfo = userStore.userinfo;
					if (info.avatar !== storeInfo.avatar || info.nickname !== storeInfo.nickname || info
						.background_image !== storeInfo.background_image) {
						userStore.getUser(true);
					}
				}
			})
			.catch(() => {
				isNotFound.value = true;
				notFoundText.value = "用户不存在或已注销";
				pageUserInfo.value = {};
			});
	}

	loadLocalVoiceIntro();

	if (isMe.value) {
		uni.hideTabBar();
	}
	// 从 Store 同步数据
	postStore.syncList(currentList.value);

	// 如果在“赞过”或“收藏”列表，且状态变为 false，则移除
	if (currentTab.value === "liked") {
		const list = currentList.value;
		for (let i = list.length - 1; i >= 0; i--) {
			// is_liked 可能为 undefined (未变动), true, false
			// 我们只移除明确变为 false 的，或者如果这是赞过列表，理论上 is_liked 必须为 true
			// 考虑到 syncList 会同步 store 中的 false 状态
			if (list[i].is_liked === false) {
				list.splice(i, 1);
			}
		}
	} else if (currentTab.value === "collect") {
		const list = currentList.value;
		for (let i = list.length - 1; i >= 0; i--) {
			if (list[i].is_collected === false) {
				list.splice(i, 1);
			}
		}
	}
});

watch(
	() => [isMe.value, viewUserId.value],
	() => {
		loadLocalVoiceIntro();
	},
);

const goBack = () => {
	const pages = getCurrentPages();
	if (pages.length > 1) {
		uni.navigateBack();
		return;
	}
	uni.switchTab({
		url: "/pages/home/index"
	});
};

const editProfile = () => {
	uni.navigateTo({
		url: "/pages/mine/user/user"
	});
};
const navToProfile = () => {
	uni.navigateTo({
		url: `/pages/team/detail`,
		params: {
			id: displayUserInfo.value.user_id || displayUserInfo.value.id,
		},
	});
};

const navToFollowList = (type) => {
	if (!isMe.value) return;
	uni.navigateTo({
		url: "/pages/mine/user/follow-list",
		params: {
			id: displayUserInfo.value.user_id || displayUserInfo.value.id,
			type: type,
		},
	});
};

const reportUser = () => {
	const id = displayUserInfo.value.user_id || displayUserInfo.value.id;
	if (!id) {
		toast("用户不存在");
		return;
	}
	uni.navigateTo({
		url: "/pages/mine/report/user",
		params: {
			user_id: id
		},
	});
};

const navToDetail = (item) => {
	postProtocolRef.value?.open({
		url: "/pages/home/post-detail",
		params: {
			id: item.id
		},
	});
};

const toggleItemLike = (item) => {
	if (!item.id) return;
	if (!item.is_liked) {
		uni.$api.postLike({
			post_id: item.id
		}).then((res) => {
			item.is_liked = true;
			let count = parseInt(item.like_count || item.likes || 0);
			item.like_count = count + 1;
			// 兼容 likes 字段
			if (item.likes !== undefined) item.likes = item.like_count;
			// 更新 Store
			postStore.updatePostStatus(item.id, {
				is_liked: true,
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
		const res = await uni.$api.postLike({
			post_id: item.id
		});
		if (res.code === 1) {
			item.is_liked = false;
			let count = parseInt(item.like_count || item.likes || 0);
			if (count > 0) {
				item.like_count = count - 1;
				// 兼容 likes 字段
				if (item.likes !== undefined) item.likes = item.like_count;
			}
			// 更新 Store
			postStore.updatePostStatus(item.id, {
				is_liked: false,
				like_count: item.like_count,
			});
			// 如果在“赞过”列表，取消点赞后移除该项
			if (currentTab.value === "liked") {
				const index = currentList.value.findIndex((val) => val.id == item.id);
				if (index !== -1) {
					currentList.value.splice(index, 1);
				}
			}
		} else {
			toast(res.msg);
		}
	} finally {
		currentLikeItem.value = null;
		showCancelListLikeModal.value = false;
	}
};
</script>