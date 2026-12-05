<template>
	<view class="bg-page h-full flex-col">
		<custom-navbar title="俱乐部入驻"></custom-navbar>
		<scroll-view scroll-y class="flex-1 h-0">
			<view class="p-30">
				<view class="bg-fff round-20 p-30">
					<up-form :model="form" ref="formRef" :rules="rules" labelPosition="left" labelWidth="200rpx"
						errorType="toast">
						<up-form-item label="俱乐部名称" prop="club_name" borderBottom>
							<up-input v-model="form.club_name" placeholder="请输入俱乐部名称" :customStyle="customInputStyle"
								border="none" :readonly="!isEdit"></up-input>
						</up-form-item>
						<up-form-item label="负责人" prop="leader_name" borderBottom>
							<up-input v-model="form.leader_name" placeholder="请输入负责人姓名" :customStyle="customInputStyle"
								border="none" :readonly="!isEdit"></up-input>
						</up-form-item>
						<up-form-item label="负责人手机号" prop="leader_mobile" borderBottom>
							<up-input v-model="form.leader_mobile" placeholder="请输入负责人手机号"
								:customStyle="customInputStyle" border="none" type="number"
								:readonly="!isEdit"></up-input>
						</up-form-item>
						<up-form-item label="负责人邮箱" prop="leader_email" borderBottom>
							<up-input v-model="form.leader_email" placeholder="请输入负责人邮箱" :customStyle="customInputStyle"
								border="none" :readonly="!isEdit"></up-input>
						</up-form-item>
						<up-form-item label="营业执照" labelPosition="top" borderBottom>
							<custom-upload v-model="form.business_license" :limit="1" name="file" width="630"
								height="260rpx" bgImage="bg_yyzz" :disabled="!isEdit"
								ref="customUploadRef"></custom-upload>
						</up-form-item>
					</up-form>
				</view>

				<view class="mt-60" v-if="isEdit">
					<custom-button text="提交审核" @click="submit" :loading="loading"></custom-button>
				</view>
			</view>
			<up-safe-bottom />
		</scroll-view>
	</view>
</template>

<script setup>
	import {
		ref
	} from "vue";
	import {
		onLoad
	} from "@dcloudio/uni-app";
	import {
		toast
	} from "@/utils/common";

	const formRef = ref(null);
	const customUploadRef = ref(null);
	const loading = ref(false);
	const isEdit = ref(true);
	const auditStatus = ref("new"); // new, pending, pass, reject
	const rejectReason = ref("");

	const form = ref({
		club_name: "",
		leader_name: "",
		leader_mobile: "",
		leader_email: "",
		business_license: "",
	});

	const rules = {
		club_name: {
			type: "string",
			required: true,
			message: "请输入俱乐部名称",
			trigger: ["blur", "change"]
		},
		leader_name: {
			type: "string",
			required: true,
			message: "请输入负责人姓名",
			trigger: ["blur", "change"]
		},
		leader_mobile: [{
				required: true,
				message: "请输入负责人手机号",
				trigger: ["blur", "change"]
			},
			{
				pattern: /^1[3-9]\d{9}$/,
				message: "手机号格式不正确",
				trigger: ["blur", "change"]
			},
		],
		leader_email: [{
				required: true,
				message: "请输入负责人邮箱",
				trigger: ["blur", "change"]
			},
			{
				type: "email",
				message: "邮箱格式不正确",
				trigger: ["blur", "change"]
			},
		],
	};

	onLoad((options) => {
		loadData(options);
	});

	const loadData = async (info) => {
		if (!info.audit_status) {
			auditStatus.value = "new";
			isEdit.value = true;
			return;
		}

		form.value = {
			club_name: info.club_name ? decodeURIComponent(info.club_name) : "",
			leader_name: info.leader_name ? decodeURIComponent(info.leader_name) : "",
			leader_mobile: info.leader_mobile ? decodeURIComponent(info.leader_mobile) : "",
			leader_email: info.leader_email ? decodeURIComponent(info.leader_email) : "",
			business_license: info.business_license ? decodeURIComponent(info.business_license) : "",
		};

		auditStatus.value = info.audit_status ? decodeURIComponent(info.audit_status) : "";
		rejectReason.value = info.reject_reason ? decodeURIComponent(info.reject_reason) : "";

		if (auditStatus.value === "pending") {
			isEdit.value = false;
		} else if (auditStatus.value === "pass") {
			isEdit.value = false;
		} else if (auditStatus.value === "reject") {
			isEdit.value = true;
		} else {
			isEdit.value = true;
		}
	};

	const submit = () => {
		const uploadStatus = customUploadRef.value.validate();
		if (!uploadStatus) return;
		formRef.value
			.validate()
			.then(async () => {
				loading.value = true;
				try {
					let res;
					if (auditStatus.value === "reject") {
						res = await uni.$api.reapplyClub(form.value);
					} else {
						res = await uni.$api.applyClub(form.value);
					}

					if (res.code === 1) {
						isEdit.value = false;
						uni.navigateTo({
							url: "/pages/mine/certification/result",
							params: {
								details: JSON.stringify({
									status: 0,
									mainTitle: "已提交认证",
									type: "back",
									subText: "返回上一页",
								}),
							},
						});
					} else {
						toast(res.msg);
					}
				} catch (e) {
					console.error(e);
				} finally {
					loading.value = false;
				}
			})
			.catch((errors) => {
				console.log(errors);
				if (errors && errors.length > 0) {
					toast(errors[0].message);
				}
			});
	};
</script>

<style lang="scss" scoped>
	.color-red {
		color: #ff0000;
	}
</style>