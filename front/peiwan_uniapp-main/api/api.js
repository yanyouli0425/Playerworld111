import { request, requestSilent } from "@/utils/request.js";
import { useUserVipStore } from "@/store/userVip.js";
/**
 * request方法参数
 * @param (请求地址, 请求方法, 请求参数)
 */
class api {
  // 心跳检测
  static heartbeat(data) {
    return request(`/api/presence/heartbeat`, "post", data);
  }
	// 省市区联动接口,用于custom-choose-address组件
	static getArea(data) {
		return request(`/api/ajax/area`, "get", data);
	}
	// 首页 轮播图列表
	static getBannerList(data) {
		return request(`/api/banner/getList`, "get", data);
	}
	// 首页 推荐位
	static getHomeFeatured(data) {
		return request(`/api/home/featured`, "get", data);
	}
  // 首页 轮播图详情
	static getBannerDetail(data) {
		return request(`/api/banner/getDetail`, "get", data);
	}
	// 首页 帖子列表
	static getPostList(data) {
		return request(`/api/post/getList`, "post", data);
	}
	// 帖子详情
	static getPostDetail(data) {
		return request(`/api/post/getDetail`, "get", data);
	}
	// 帖子点赞/取消点赞
	static postLike(data) {
		return request(`/api/post/like`, "post", data);
	}
	// 帖子收藏/取消收藏
	static postCollect(data) {
		return request(`/api/post/collect`, "post", data);
	}
	// 帖子发布
  static publishPost(data) {
    return request(`/api/post/publish`, "post", data);
  }
  // 广告详情
  static getAdDetail(data) {
    return request(`/api/ad/getDetail`, "get", data);
  }
  // 删除自己的帖子
  static deleteMyPost(data) {
    return request(`/api/post/deleteMyPost`, "post", data);
  }

  // 帖子标签列表
	static getPostTagList(data) {
		return request(`/api/post/getTagList`, "get", data);
	}
	// 帖子添加标签
  static addPostTag(data) {
    return request(`/api/post/addTag`, "post", data);
  }

  // 获取可用优惠券
  static getAvailableCoupons(data) {
    return request(`/api/team/getAvailableCoupons`, "get", data);
  }

  // 立即下单
  static placeOrder(data) {
    return request(`/api/team/placeOrder`, "post", data);
  }

  // 支付订单
  static payOrder(data) {
    return request(`/api/team/payOrder`, "post", data);
  }

  /** @deprecated 请使用 iapVerify；保留兼容旧调用 */
  static appleNotifyAsnV2(data) {
    return request(`/api/appleNotify/asnV2`, "post", data);
  }

  /** 苹果内购验单发货（SK1 transaction_receipt / SK2 signed_transaction） */
  static iapVerify(data) {
    return request(`/api/income/iapVerify`, "post", data);
  }
  // 订单列表
  static getOrderList(data) {
    return request(`/api/order/getList`, "post", data);
  }

  // 订单详情
  static getOrderDetail(data) {
    return request(`/api/order/getDetail`, "get", data);
  }

  // 获取陪玩订单角标
  static getAccompanyOrderBadgeCounts(data) {
    return request(`/api/order/accompanyOrderBadgeCounts`, "get", data);
  }

  // 获取用户订单角标
  static getUserOrderBadgeCounts(data) {
    return request(`/api/order/userOrderBadgeCounts`, "get", data);
  }

  // 售后列表
  static getMyAfterSaleList(data) {
    return request(`/api/order/getMyAfterSaleList`, "get", data);
  }

  // 获取我的保证金信息
  static getMyDeposit(data) {
    return request(`/api/deposit/getMyDeposit`, "get", data);
  }

  // 获取保证金记录
  static getDepositLogList(data) {
    return request(`/api/deposit/getDepositLogList`, "get", data);
  }

  // 充值保证金
  static payDeposit(data) {
    return request(`/api/deposit/payDeposit`, "post", data);
  }

  // 申请提现保证金
  static applyWithdrawDeposit(data) {
    return request(`/api/deposit/applyWithdraw`, "post", data);
  }

  // 帖子评论列表
  static getCommentList(data) {
    return request(`/api/post/getCommentList`, "get", data);
  }

  // 帖子发布评论
  static postComment(data) {
    return request(`/api/post/comment`, "post", data);
  }

  // vip等级列表
	static getVipList(data) {
		return request(`/api/vip/getList`, "get", data);
	}
	// vip特权列表
	static getBenefitList(data) {
		return request(`/api/vip/getBenefitList`, "get", data);
	}
	// vip购买
	static purchaseVip(data) {
		return request(`/api/vip/purchase`, "post", data);
	}
	// vip支付
	static payVip(data) {
		return request(`/api/vip/pay`, "post", data);
	}
	// vip开通记录
	static getVipRecordList(data) {
		return request(`/api/vip/getUserOrderList`, "get", data);
	}
	// 积分商城-分类列表
	static getScoreMallCategoryList(data) {
		return request(`/api/scoreMall/getCategoryList`, "get", data);
	}
	// 积分商城-商品列表
	static getScoreMallGoodsList(data) {
		return request(`/api/scoreMall/getGoodsList`, "get", data);
	}
	// 积分商城-商品详情
	static getScoreMallGoodsDetail(data) {
		return request(`/api/scoreMall/getGoodsDetail`, "get", data);
	}
	// 积分商城-商品兑换
	static exchangeScoreMallGoods(data) {
		return request(`/api/scoreMall/exchange`, "post", data);
	}
	// 积分商城-创建订单
	static createScoreMallOrder(data) {
		return request(`/api/scoreMall/createOrder`, "post", data);
	}
	// 积分商城-订单列表


  // 推广-获取邀请统计
  static getInviteStats(data) {
    return request(`/api/distribution/getInviteStats`, "get", data);
  }

  // 推广-获取佣金明细列表
  static getCommissionLog(data) {
    return request(`/api/distribution/getCommissionLog`, "get", data);
  }

	static getScoreMallOrderList(data) {
		return request(`/api/scoreMall/getOrderList`, "get", data);
	}
	// 积分商城-支付订单
	static payScoreMallOrder(data) {
		return request(`/api/scoreMall/payOrder`, "post", data);
	}
    // 游戏名片列表
    static getMyGameCardList(data) {
        return request(`/api/accompany/getMyGameCardList`, "get", data);
    }
    // 游戏认证列表
    static getMyGameAuthList(data) {
        return request(`/api/accompany/getMyGameAuthList`, "get", data);
    }
	// 积分商城-订单详情
	static getScoreMallOrderDetail(data) {
		return request(`/api/scoreMall/getOrderDetail`, "get", data);
	}
	// 积分商城-取消订单
	static cancelScoreMallOrder(data) {
		return request(`/api/scoreMall/cancelOrder`, "post", data);
	}
	// 积分商城-申请退款
	static applyScoreMallRefund(data) {
		return request(`/api/scoreMall/applyRefund`, "post", data);
	}
	// 积分商城-确认收货
	static confirmScoreMallReceive(data) {
		return request(`/api/scoreMall/confirmReceive`, "post", data);
	}
	// 积分商城-删除订单
	static deleteScoreMallOrder(data) {
		return request(`/api/scoreMall/deleteOrder`, "post", data);
	}
	// 获取收货地址列表
	static getUserAddressList(data) {
		return request(`/api/address/getList`, "get", data);
	}

  // 订单评价标签
  static getReviewTags(data) {
    return request(`/api/order/getReviewTags`, "get", data);
  }

  // 提交评价
  static submitReview(data) {
    return request(`/api/order/submitReview`, "post", data);
  }

  // 申请售后
  static applyAfterSale(data) {
    return request(`/api/order/applyAfterSale`, "post", data);
  }

  // 获取售后列表
  static getMyAfterSaleList(data) {
    return request(`/api/order/getMyAfterSaleList`, "get", data);
  }

  // 获取售后详情
  static getMyAfterSaleDetail(data) {
    return request(`/api/order/getMyAfterSaleDetail`, "get", data);
  }

  // 取消售后
  static cancelAfterSale(data) {
    return request(`/api/order/cancelAfterSale`, "post", data);
  }

  // 删除售后
  static deleteAfterSale(data) {
    return request(`/api/order/deleteAfterSale`, "post", data);
  }

  // 售后上诉
  static appealAfterSale(data) {
    return request(`/api/order/appealAfterSale`, "post", data);
  }

	// 添加收货地址
	static addAddress(data) {
		return request(`/api/address/add`, "post", data);
	}
	// 编辑收货地址
	static editAddress(data) {
		return request(`/api/address/edit`, "post", data);
	}
	// 删除收货地址
	static deleteAddress(data) {
		return request(`/api/address/delete`, "post", data);
	}
	// 设置默认收货地址
	static setDefaultAddress(data) {
		return request(`/api/address/setDefault`, "post", data);
	}
	// ==================== 陪玩/认证 ====================
	// 陪玩申请入驻
	static applyAccompany(data) {
		return request(`/api/accompany/apply`, "post", data);
	}
	// 获取游戏列表
	static getGameList(data) {
		return request(`/api/accompany/getGameList`, "get", data);
	}
	// 获取陪玩类型列表
	static getAccompanyTypeList(data) {
		return request(`/api/accompany/getTypeList`, "get", data);
	}
	// 获取游戏详情（包含动态表单配置）
	static getGameDetail(data) {
		return request(`/api/accompany/getGameDetail`, "get", data);
	}
	// 提交游戏认证
	static applyGameAuth(data) {
		return request(`/api/accompany/applyGameAuth`, "post", data);
	}
    // 获取游戏认证详情
    static getGameAuthDetail(data) {
        return request(`/api/accompany/getGameAuthDetail`, "get", data);
    }
    // 获取游戏名片详情
    static getGameCardDetail(data) {
        return request(`/api/accompany/getGameCardDetail`, "get", data);
    }
    // 编辑游戏名片
    static editGameCard(data) {
        return request(`/api/accompany/editGameCard`, "post", data);
    }
  // 获取陪玩入驻详情
  static getApplyDetail(data) {
    return request(`/api/accompany/getApplyDetail`, "get", data);
  }

  // 获取陪玩手册列表
  static getManualList(data) {
    return request(`/api/accompany/getManualList`, "get", data);
  }

  // 重新提交陪玩入驻
  static reapply(data) {
    return request(`/api/accompany/reapply`, "post", data);
  }

  // 设置在线状态
  static setOnlineStatus(data) {
    return request(`/api/accompany/setOnlineStatus`, "post", data);
  }

  // 获取推荐陪玩列表
  static getRecommendMasters(data) {
    return request(`/api/team/recommendMasters`, "get", data);
  }

  // 获取推荐游戏列表
  static getRecommendGames(data) {
    return request(`/api/team/recommendGames`, "get", data);
  }

  // 陪玩详情
  static getAccompanyDetail(data) {
    return request(`/api/team/getAccompanyDetail`, "get", data);
  }

  // 相关推荐
  static getRelatedAccompany(data) {
    return request(`/api/team/getRelatedAccompany`, "get", data);
  }

  // 热门搜索
  static getHotSearch(data) {
    return request(`/api/search/getHotSearch`, "get", data);
  }

  // 获取评价列表
  static getReviewList(data) {
    return request(`/api/team/getReviewList`, "get", data);
  }

  // 获取用户帖子列表
  static getUserPosts(data) {
    return request(`/api/post/getUserPosts`, "get", data);
  }

  // 获取我赞过的帖子列表
  static getMyLikedPostList(data) {
    return request(`/api/post/getMyLikedPostList`, "get", data);
  }

  // 获取我收藏的帖子列表
  static getMyCollectedPostList(data) {
    return request(`/api/post/getMyCollectedPostList`, "get", data);
  }

  // 关注/取消关注
  static followUser(data) {
    return request(`/api/user/follow`, "post", data);
  }

  // 获取关注列表
  static getFollowingList(data) {
    return request(`/api/user/following`, "get", data);
  }

  // 获取粉丝列表
  static getFollowerList(data) {
    return request(`/api/user/followers`, "get", data);
  }

  // 交易记录
  static getDiamondLogList(data) {
    return request(`/api/income/getDiamondLogList`, "get", data);
  }

  // 积分记录
  static getScoreLogList(data) {
    return request(`/api/income/getScoreLogList`, "get", data);
  }

  // 收益统计
  static getIncomeStats(data) {
    return request(`/api/income/getIncomeStats`, "get", data);
  }

  // 收益列表
  static getIncomeLogList(data) {
    return request(`/api/income/getIncomeLogList`, "get", data);
  }

  // 收款账户列表
  static getPaymentAccountList(data) {
    return request(`/api/income/getPaymentAccountList`, "get", data);
  }

  // 添加收款账户
  static addPaymentAccount(data) {
    return request(`/api/income/addPaymentAccount`, "post", data);
  }

  // 编辑收款账户
  static editPaymentAccount(data) {
    return request(`/api/income/editPaymentAccount`, "post", data);
  }

  // 绑定收款账户
  static bindPaymentAccount(data) {
    return request(`/api/income/bindPaymentAccount`, "post", data);
  }

  // 解绑收款账户
  static unbindPaymentAccount(data) {
    return request(`/api/income/unbindPaymentAccount`, "post", data);
  }

  // 申请提现
  static applyWithdraw(data) {
    return request(`/api/income/applyWithdraw`, "post", data);
  }

  // 获取提现配置
  static getWithdrawConfig(data) {
    return request(`/api/income/getWithdrawConfig`, "get", data);
  }

  // 获取钻石充值套餐列表
  static getDiamondPackageList(data) {
    return request(`/api/income/getDiamondPackageList`, "get", data);
  }

  // 钻石充值下单
  static rechargeDiamond(data) {
    return request(`/api/income/createRechargeOrder`, "post", data);
  }

  /** 可选：获取钻石充值 H5 页地址（若业务仍用接口下发链接）；App 钱包页当前已写死 realname 域名见 recharge.vue */
  static getRechargeH5JumpLink(data) {
    return request(`/api/rechargeH5/getJumpLink`, "get", data);
  }

  /** H5 内调用：创建充值订单（微信 H5 / 支付宝手机网站） */
  static rechargeH5CreateOrder(data) {
    return request(`/api/rechargeH5/createOrder`, "post", data);
  }

  // 钻石充值支付
  static payDiamond(data) {
    return request(`/api/income/payRecharge`, "post", data);
  }

  // 获取用户信息（成功时同步 VIP 缓存）
  static getUserProfile(data) {
    return request(`/api/user/getProfile`, "get", data).then((res) => {
      try {
        const profileData = res?.data ?? res;
        if (profileData && typeof profileData === "object") {
          useUserVipStore().setFromProfile(profileData);
        }
      } catch {
        /* ignore */
      }
      return res;
    });
  }

  // 批量获取用户 VIP 消费等级（成功时同步 VIP 缓存）
  static getUsersVipConsumeLevel(data) {
    return request(`/api/user/getUsersVipConsumeLevel`, "get", data).then((res) => {
      try {
        const list = res?.data?.list ?? res?.list ?? [];
        if (Array.isArray(list) && list.length) {
          useUserVipStore().mergeList(list);
        }
      } catch {
        /* ignore */
      }
      return res;
    });
  }

  // 修改用户信息
  static updateProfile(data) {
    return request(`/api/account/updateProfile`, "post", data);
  }
  // 获取我的优惠券列表
  static getCouponList(data) {
    return request(`/api/coupon/my_list`, "get", data);
  }
  // 优惠券兑换
  static exchangeCoupon(data) {
    return request(`/api/coupon/exchange`, "post", data);
  }
  // 实名认证
  static initRealName(data) {
    return request(`/api/realname/init`, "post", data);
  }

  static initRealNameH5(data) {
    return request(`/api/realname/init_h5`, "post", data);
  }

  // 查询实名认证结果
  static queryRealName(data) {
    return request(`/api/realname/query`, "get", data);
  }

  // 获取俱乐部入驻详情
  static getClubApplyDetail(data) {
    return request(`/api/club/getApplyDetail`, "get", data);
  }

  // 获取俱乐部详情
  static getClubDetail(data) {
    return request(`/api/club/getClubDetail`, "get", data);
  }

  // 获取俱乐部近期活动列表
  static getClubActivityList(data) {
    return request(`/api/club/getClubActivityList`, "get", data);
  }

  // 俱乐部常见问题卡片列表
  static getClubQaCardList(data) {
    return request(`/api/club/qaCardList`, "get", data);
  }

  // 获取俱乐部活动详情
  static getClubActivityDetail(data) {
    return request(`/api/club/getClubActivityDetail`, "get", data);
  }

  // 俱乐部统计
  static getClubStatistics(data) {
    return request(`/api/club/getClubStatistics`, "get", data);
  }

  // 俱乐部当前订单列表
  static getClubOrderList(data) {
    return request(`/api/club/getClubOrderList`, "get", data);
  }

  // 俱乐部活动报名
  static registerActivity(data) {
    return request(`/api/activity/register`, "post", data);
  }

  // 俱乐部申请入驻
  static applyClub(data) {
    return request(`/api/club/apply`, "post", data);
  }

  // 获取店铺陪玩列表
  static getClubGameCardList(data) {
    return request(`/api/club/getClubGameCardList`, "get", data);
  }

  // 获取玩法专区列表
  static getClubGameZoneList(data) {
    return request(`/api/club/getClubGameZoneList`, "get", data);
  }

  // 重新提交俱乐部申请
  static reapplyClub(data) {
    return request(`/api/club/reapply`, "post", data);
  }

  // ==================== 平台活动 ====================
  // 获取活动列表
  static getActivityList(data) {
    return request(`/api/activity/getActivityList`, "get", data);
  }
  // 获取活动详情
  static getActivityDetail(data) {
    return request(`/api/activity/getActivityDetail`, "get", data);
  }
  // 活动报名
  static registerActivity(data) {
    return request(`/api/activity/register`, "post", data);
  }

  // ==================== 平台公告 ====================
  // 获取公告列表
  static getAnnouncementList(data) {
    return request(`/api/announcement/getList`, "get", data);
  }
  // 获取公告详情
  static getAnnouncementDetail(data) {
    return request(`/api/announcement/getDetail`, "get", data);
  }

  // ==================== 游戏专区 ====================
   // 获取玩法专区
  static getGameZoneList(data) {
    return request(`/api/gameZone/getGameZoneList`, "get", data);
  }
  // 获取玩法专区
  static getGameZoneTree(data) {
    return request(`/api/gameZone/getGameZoneTree`, "get", data);
  }
  // 获取玩法专区详情
  static getGameZoneDetail(data) {
    return request(`/api/gameZone/getGameZoneDetail`, "get", data);
  }
  // 获取玩法专区评价列表
  static getGameZoneReviews(data) {
    return request(`/api/gameZone/getGameZoneReviews`, "get", data);
  }

  // 获取俱乐部列表
  static getClubList(data) {
    return request(`/api/accompanyClub/getClubList`, "get", data);
  }

  // 陪玩申请加入俱乐部
  static applyAccompanyClub(data) {
    return request(`/api/accompanyClub/apply`, "post", data);
  }
  // 获取陪玩加入俱乐部状态
  static getMyClubStatus(data) {
    return request(`/api/accompanyClub/getMyClubStatus`, "get", data);
  }

  // 陪玩退出俱乐部
  static leaveAccompanyClub(data) {
    return request(`/api/accompanyClub/leave`, "post", data);
  }

  // 玩法专区下单
  static placeGameZoneOrder(data) {
    return request(`/api/gameZone/placeOrder`, "post", data);
  }

  // 玩法专区扣单下单（选陪玩后确认）
  static createGameZoneOrder(data) {
    return request(`/api/withholdOrder/createGameZoneOrder`, "post", data);
  }

  // 玩法专区支付
  static payGameZoneOrder(data) {
    return request(`/api/gameZone/payOrder`, "post", data);
  }

  // 互动通知列表
  static getInteractionNotificationList(data) {
    return request(`/api/interactionNotification/getList`, "get", data);
  }

  // 创建扣单
  static createWithholdOrder(data) {
    return request(`/api/withholdOrder/create`, "post", data);
  }

  // 关闭扣单
  static closeWithholdOrder(data) {
    return request(`/api/withholdOrder/close`, "post", data);
  }

  /** 静默关闭扣单（不 toast，支付成功或页面卸载时使用） */
  static closeWithholdOrderSilent(data) {
    return requestSilent(`/api/withholdOrder/close`, "post", data);
  }

  // 获取扣单列表
  static getWithholdOrderList(data) {
    return request(`/api/withholdOrder/getList`, "get", data);
  }
  // 扣单-陪玩等级列表
  static getWithholdOrderLevelList(data) {
    return request(`/api/withholdOrder/getLevelList`, "get", data);
  }
  // 获取可接单列表
  static getAcceptableOrderList(data) {
    return request(`/api/team/getAcceptableOrderList`, "get", data);
  }
  // 立即接单
  static acceptOrder(data) {
    return request(`/api/team/acceptOrder`, "post", data);
  }
  // 立即接单(扣单)
  static respondWithholdOrder(data) {
    return request(`/api/withholdOrder/respond`, "post", data);
  }
  // 开始服务
  static startService(data) {
    return request(`/api/order/startService`, "post", data);
  }
  // 结束服务
  static endService(data) {
    return request(`/api/team/endService`, "post", data);
  }
  // 结束服务(新)
  static finishService(data) {
    return request(`/api/order/finishService`, "post", data);
  }
  // 申请提前结束
  static applyEarlyEnd(data) {
    return request(`/api/order/applyEarlyEnd`, "post", data);
  }
  // 同意提前结束
  static agreeEarlyEnd(data) {
    return request(`/api/order/agreeEarlyEnd`, "post", data);
  }
  // 拒绝提前结束
  static rejectEarlyEnd(data) {
    return request(`/api/order/rejectEarlyEnd`, "post", data);
  }
  // 确认完成
  static confirmComplete(data) {
    return request(`/api/order/confirmComplete`, "post", data);
  }
  // 评价订单
  static reviewOrder(data) {
    return request(`/api/order/review`, "post", data);
  }
  // 取消订单
  static cancelOrder(data) {
    return request(`/api/order/cancelOrder`, "post", data);
  }
  // 删除订单
  static deleteOrder(data) {
    return request(`/api/order/deleteOrder`, "post", data);
  }
  // 获取用户邀请信息
  static getGenerateQrCode(data) {
    return request(`/api/distribution/generateQrCode`, "get", data);
  }
  // 敏感词检测
  static filterSensitiveWord(data) {
    return request(`/api/sensitiveWord/filter`, "post", data);
  }

  // 获取预约时间列表
  static getAppointmentTimeList(data) {
    return request(`/api/team/getAppointmentTimeList`, "get", data);
  }
  // 不感兴趣
  static postBlock(data) {
    return request(`/api/post/block`, "post", data);
  }

  static getHotUpdateLatest() {
    return request(`/api/hotUpdate/latest`, "get");
  }
}
export default api;
