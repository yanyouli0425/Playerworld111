<template>
	<view class="h-full bg-page flex-col">
		<custom-navbar title="用户举报" bgColor="#fff"></custom-navbar>

		<scroll-view scroll-y class="flex-1 h-0">
			<view class="p-30">
				<view class="bg-fff round-20 p-30">
					<view class="text-30 font-bold color-333 mb-20">选择举报原因</view>
					<view class="flex flex-wrap gap-20">
						<view v-for="(item, index) in reasons" :key="index"
							class="px-24 py-14 round-full text-26 border"
							:class="form.reason === item.value ? 'bg-blue-10 color-blue border-blue' : 'bg-page color-666 border-transparent'"
							@tap="selectReason(item.value)">
							{{ item.label }}
						</view>
					</view>
				</view>

				<view class="bg-fff round-20 p-30 mt-30">
					<view class="text-30 font-bold color-333 mb-20">举报备注</view>
					<up-textarea v-model="form.remark" placeholder="请补充说明（选填）" border="none" maxlength="200"
						height="220rpx" autoHeight :customStyle="customTextareaStyle"></up-textarea>
				</view>

				<view class="bg-fff round-20 p-30 mt-30">
					<view class="text-30 font-bold color-333 mb-20">上传图片</view>
					<custom-upload v-model="form.images" :limit="3" :size="160"></custom-upload>
					<view class="text-24 color-999 mt-16">最多上传3张（选填）</view>
				</view>
			</view>
			<up-safe-bottom />
		</scroll-view>

		<view class="bg-fff">
			<view class="px-60 py-20">
				<custom-button text="提交举报" :loading="submitting" @click="submit"></custom-button>
			</view>
			<up-safe-bottom />
		</view>
	</view>
</template>

<script setup>
	import {
		ref,
		reactive
	} from "vue";
	import {
		onLoad
	} from "@dcloudio/uni-app";
	import {
		toast
	} from "@/utils/common";

	const userId = ref("");
	const submitting = ref(false);

	const form = reactive({
		reason: "",
		remark: "",
		images: [],
	});

	const reasons = [{
			label: "发布不当的内容或信息",
			value: "发布不当的内容或信息"
		},
		{
			label: "传播色情资源",
			value: "传播色情资源"
		},
		{
			label: "侵犯权益",
			value: "侵犯权益"
		},
		{
			label: "未成年相关",
			value: "未成年相关"
		},
		{
			label: "冒充他人",
			value: "冒充他人"
		},
		{
			label: "涉嫌欺诈",
			value: "涉嫌欺诈"
		},
		{
			label: "危害人身安全",
			value: "危害人身安全"
		},
		{
			label: "网络暴力",
			value: "网络暴力"
		},
	];

	const customTextareaStyle = {
		backgroundColor: "#f7f8fa",
		padding: "20rpx 24rpx",
		borderRadius: "16rpx",
	};

	onLoad((options) => {
		if (options.user_id) {
			userId.value = options.user_id;
		}
	});

	const selectReason = (value) => {
		form.reason = value;
	};

	const submit = async () => {
		if (!form.reason) {
			toast("请选择举报原因");
			return;
		}
		if (submitting.value) return;
		submitting.value = true;
		try {
			await new Promise((resolve) => setTimeout(resolve, 400));
			toast("举报成功，请等待管理员审核");
			setTimeout(() => {
				uni.navigateBack();
			},1500)
		} finally {
			submitting.value = false;
		}
	};
</script>