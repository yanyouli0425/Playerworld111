<template>
	<view class="bg-fff h-full flex-col">
		<!-- 状态栏占位 -->
		<up-status-bar></up-status-bar>
		<!-- 自定义导航栏 -->
		<view class="flex-row justify-between items-center p-30">
			<image :src="`${uni.$imageURL}/app-static/release/release_text.png`" mode="widthFix"
				style="width: 76rpx; max-height: 60rpx" />
			<view>
				<custom-button text="发布" :size="28" width="130" height="60" radius="30"
					@click="handlePublish"></custom-button>
			</view>
		</view>
		<custom-login-modal />

		<!-- 内容滚动区域 -->
		<scroll-view scroll-y class="flex-1 box-sizing-border p-30">
			<!-- 帖子类型 -->
			<view class="mb-30">
				<text class="text-32 color-333 block mb-20">帖子类型</text>
				<view class="flex-row gap-20">
					<view v-for="item in mediaTypeOptions" :key="item.value" class="px-30 py-14 round-30 text-24"
						:class="mediaType === item.value ? 'bg-blue color-fff' : 'bg-page color-666'"
						@click="switchMediaType(item.value)">
						{{ item.label }}
					</view>
				</view>
			</view>

			<!-- 标题输入 -->
			<view class="mb-30">
				<text class="text-32 color-333 block mb-20">添加标题</text>
				<view class="bg-page p-20 round-10">
					<up-input v-model="form.title" border="none" placeholder="请输入" fontSize="28rpx" color="#333"
						placeholderStyle="color: #999" :customStyle="{ backgroundColor: 'transparent' }"
						@blur="handleTitleBlur"></up-input>
				</view>
			</view>

			<!-- 正文输入 -->
			<view class="mb-30">
				<text class="text-32 color-333 block mb-20">添加正文</text>
				<view class="bg-page p-20 round-10">
					<up-textarea v-model="form.content" border="none" height="200rpx" placeholder="请输入" maxlength="-1"
						fontSize="28rpx" color="#333" placeholderStyle="color: #999" @blur="handleContentBlur"
						:customStyle="{ backgroundColor: 'transparent', padding: 0 }"></up-textarea>
				</view>
			</view>

			<!-- 图文上传 -->
			<view v-if="mediaType === 'image'" class="mb-30">
				<view class="mb-20 flex-row items-center">
					<text class="text-32 color-333 block mr-10">上传图片 (最多上传3张)</text>
				</view>
				<custom-upload v-model="fileList" :limit="3" ref="imageUploadRef"></custom-upload>
			</view>

			<!-- 视频上传 -->
			<template v-else>
				<view class="mb-30">
					<view class="mb-20 flex-row items-center">
						<text class="text-32 color-333 block mr-10">上传视频</text>
					</view>
					<custom-upload v-model="videoUrl" :limit="1" :multiple="false" accept="video" :maxSize="200"
						ref="videoUploadRef"></custom-upload>
				</view>
				<view class="mb-30">
					<view class="mb-20 flex-row items-center">
						<text class="text-32 color-333 block mr-10">上传视频封面</text>
					</view>
					<custom-upload v-model="videoCover" :limit="1" :multiple="false" accept="image"
						ref="coverUploadRef">
					</custom-upload>
				</view>
			</template>

			<!-- 标签选择 -->
			<view class="flex-row flex-wrap gap-20">
				<view v-for="tag in tags" :key="tag.id" class="px-20 py-14 round-30 text-24"
					:class="selectedTagIds.includes(tag.id) ? 'bg-blue color-fff' : 'bg-page color-666'"
					@click="toggleTag(tag)">
					{{ "#" + tag.name }}
				</view>
				<view class="bg-blue-10 px-20 py-10 round-30 text-24 color-blue flex-row items-center"
					@click="addCustomTag">
					<text class="m-r-6">+</text>
					自定义标签
				</view>
			</view>
		</scroll-view>

		<custom-tabbar current="release"></custom-tabbar>
		<custom-modal v-model:show="showCustomTagModal" title="添加标签" @confirm="handleAddCustomTag">
			<view class="flex-col items-center bg-page p-20 round-10 w-full">
				<up-input v-model="customTag" border="none" placeholder="请输入标签内容" fontSize="28rpx" color="#333"
					placeholderStyle="color: #999"
					:customStyle="{ backgroundColor: 'transparent', width: '100%' }"></up-input>
			</view>
		</custom-modal>
	</view>
</template>

<script setup>
	import {
		ref,
		reactive
	} from "vue";
	import {
		onShow
	} from "@dcloudio/uni-app";
	import {
		toast
	} from "@/utils/common.js";

	const mediaTypeOptions = [{
			label: "图文",
			value: "image"
		},
		{
			label: "视频",
			value: "video"
		},
	];
	const mediaType = ref("image");
	const fileList = ref([]);
	const videoUrl = ref("");
	const videoCover = ref("");
	const imageUploadRef = ref(null);
	const videoUploadRef = ref(null);
	const coverUploadRef = ref(null);

	const form = reactive({
		title: "",
		content: "",
	});

	const tags = ref([]);
	const selectedTagIds = ref([]);

	const filterSensitiveText = async (value) => {
		const input = (value ?? "").toString();
		if (!input.trim()) return input;
		try {
			const res = await uni.$api.filterSensitiveWord({
				text: input
			});
			if (res.code === 1 && res.data && typeof res.data.text === "string") {
				return res.data.text;
			}
		} catch (e) {}
		return input;
	};

	const handleTitleBlur = async () => {
		form.title = await filterSensitiveText(form.title);
	};

	const handleContentBlur = async () => {
		form.content = await filterSensitiveText(form.content);
	};

	const normalizeUploadValue = (value) => {
		if (!value) return "";
		if (typeof value === "string") return value;
		if (Array.isArray(value)) {
			const first = value[0];
			if (typeof first === "string") return first;
			return first?.url || first?.src || first?.path || "";
		}
		return value.url || value.src || value.path || "";
	};

	const normalizeUploadList = (value) => {
		const list = Array.isArray(value) ? value : value ? [value] : [];
		return list
			.map((item) => {
				if (typeof item === "string") return item;
				return item?.url || item?.src || item?.path || "";
			})
			.filter(Boolean);
	};

	const switchMediaType = (type) => {
		if (mediaType.value === type) return;
		mediaType.value = type;
		fileList.value = [];
		videoUrl.value = "";
		videoCover.value = "";
	};

	const fetchTags = () => {
		uni.$api
			.getPostTagList()
			.then((res) => {
				tags.value = res.data.list;
			})
			.catch(() => {});
	};

	onShow(() => {
		uni.hideTabBar();
		if (!tags.value.length) {
			fetchTags();
		}
	});

	const toggleTag = (tag) => {
		const id = tag.id;
		if (!id) return;
		if (selectedTagIds.value.includes(id)) {
			selectedTagIds.value = selectedTagIds.value.filter((t) => t !== id);
		} else {
			selectedTagIds.value.push(id);
		}
	};
	const showCustomTagModal = ref(false);
	const customTag = ref("");
	const addCustomTag = () => {
		showCustomTagModal.value = true;
	};
	const handleAddCustomTag = async () => {
		const name = (await filterSensitiveText(customTag.value)).trim();
		if (!name) return toast("请输入标签内容");

		uni.$api
			.addPostTag({
				name
			})
			.then((res) => {
				const data = res.data;
				if (!data || !data.id) {
					toast("创建标签失败");
					return;
				}
				const exists = tags.value.find((t) => t.id === data.id);
				if (!exists) {
					tags.value.push(data);
				}
				if (!selectedTagIds.value.includes(data.id)) {
					selectedTagIds.value.push(data.id);
				}
				customTag.value = "";
				showCustomTagModal.value = false;
			})
			.catch((err) => {
				toast("创建标签失败");
			});
	};

	const resetForm = () => {
		form.title = "";
		form.content = "";
		fileList.value = [];
		videoUrl.value = "";
		videoCover.value = "";
		selectedTagIds.value = [];
		mediaType.value = "image";
	};

	const handlePublish = async () => {
		form.title = (await filterSensitiveText(form.title)).trim();
		form.content = (await filterSensitiveText(form.content)).trim();

		if (!form.title) return toast("请输入标题");

		if (mediaType.value === "image") {
			if (imageUploadRef.value && !imageUploadRef.value.validate()) return;
			let images = normalizeUploadList(fileList.value);
			if (!images.length) return toast("请至少上传一张图片");
			if (images.length > 3) {
				images = images.slice(0, 3);
			}
			uni.$api
				.publishPost({
					title: form.title,
					content: form.content,
					media_type: "image",
					images,
					tag_ids: selectedTagIds.value,
				})
				.then((res) => {
					toast(res.data.msg || "发布成功");
					resetForm();
				})
				.catch(() => {
					toast("发布失败，请稍后重试");
				});
			return;
		}

		if (videoUploadRef.value && !videoUploadRef.value.validate()) return;
		if (coverUploadRef.value && !coverUploadRef.value.validate()) return;

		const video = normalizeUploadValue(videoUrl.value);
		const cover = normalizeUploadValue(videoCover.value);
		if (!video) return toast("请上传视频");
		if (!cover) return toast("请上传视频封面");

		uni.$api
			.publishPost({
				title: form.title,
				content: form.content,
				media_type: "video",
				video,
				video_cover: cover,
				tag_ids: selectedTagIds.value,
			})
			.then(() => {
				toast("发布成功，等待审核");
				resetForm();
			})
			.catch(() => {
				toast("发布失败，请稍后重试");
			});
	};
</script>

<style lang="scss" scoped>
	/* 使用 atomic.scss，这里不需要额外样式，除非 atomic 无法覆盖 */
</style>