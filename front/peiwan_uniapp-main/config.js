// ==================== 基础URL配置 ====================
// 图片基础地址
const imageURL = 'https://peiwanzhuo.oss-cn-hangzhou.aliyuncs.com'

/**
 * 接口 baseURL：随构建模式切换，打包正式版无需再手改这一行。
 * - 开发调试：`pnpm dev` / `import.meta.env.DEV === true` → 测试环境
 * - 正式打包：`pnpm build`（生产模式）→ 正式域名
 */
// const baseURL =
//   import.meta.env.PROD === true
//     ? 'https://pc.playerworld.com/index.php'
//     : 'http://test.playerworld.com/index.php'
const baseURL = 'https://pc.playerworld.com/index.php'
// 上传接口后缀，用于拼接baseURL
const uploadURL = '/api/ajax/upload'
// token的字段名
const tokenKey = "ba-user-token"
const versionName = "rongyao"
const versionBrand = {
	huawei: "2.0.1",
	ios: "2.0.1",
	oppo: "2.0.1",
	rongyao: "2.0.1",
	// sanxing: "1.0.0",
	vivo: "2.0.1",
	xiaomi: "2.0.1"
}

// App Store Connect 消耗型内购商品。键为钻石数量，值必须与 Product ID 完全一致。
const appleIapProductIds = {
	1: 'com.cqsjy.peiwan.diamond.1',
	50: 'com.cqsjy.peiwan.diamond.50',
	100: 'com.cqsjy.peiwan.diamond.100',
	200: 'com.cqsjy.peiwan.diamond.200',
	500: 'com.cqsjy.peiwan.diamond.500',
	1000: 'com.cqsjy.peiwan.diamond.1000'
}

const h5BaseUrl = baseURL.replace('/index.php', '')
const appScheme = ''
const appUniversalLink = ''
const appDownloadUrl = ''
const shareLandingUrl = `https://realname.playerworld.com/open-app.html`
// files上传使用的key
const filesKey = {
	url: "url", // 短链接，不附带前缀
	fullurl: "full_url", // 完整链接，附带前缀
}
const storageKey = {
	suffix: '_cqpeiwan', // 过期时间后缀
	namespace: 'cq_peiwan_', // 命名空间，建议在 config.js 中配置或此处修改
};
// ==================== 主题 ====================
// 主题的按钮、颜色，用于自定义组件统一修改
const primaryColor = "#59A3FF"
// 弹窗框的 取消与确认 button 按钮形式  text  文字形式
const modalButton = "text"
// ==================== 页面路由配置 ====================
// 因常常使用此地址 所有放在此处
const pageRoutes = {
	login: '/pages/login/index', // 登录页路由
	home: '/pages/home/index', // 首页路由
};
const aLiSDKModuleKey = {
	android: '+MlCQGrdpaW//TU+QapXONUzqkpxVrKdgnJFiTBwHY0m6x25IzCttg4n8h1kau3Jd1FXqyD/x49kKrtMWKiIQPj2FbnLYTU6xLrQcMfmP4dt2dHfJCsPnJgID3zS72pkKTVCXUcJTvjyKVuZfLqFRu7SIlbaoiQ1KO2ceGfiQPKvazaI4+Oanz84m9MTLnL/mqQqBtmEx377vdbhdR3k4orpOzLK/eN7L3x8S+8VOvGuNwTuOIDmbd59GZFdqQ/gLhtWxUSKLvbr7Z2VzL07ge7skvsL5hY67NFrpVGpTe1v2SMwWmCFow==',
	ios: 'ZBZ2L5v/IPdG30aibEiOhw0FLYIaHc97Zk8qyBgYulv0raJ8ky1rnfl/hfFS9Z+piFSRMjFPj3MC0a1MvFIEcGKhAUw2fQ1st9cVBjeaBAfOomhjADE69b5AGNyf/zu00cdlz9qrQc9ZFrSRnu0G5TBZRX8gXqhWKk3oWHK1ChTs7AgxWb6idv7Va/cN7o+PwY3al3IYzLt54LZDsUUKSM7A5rAaovGlMB2Id1tg87gdZ308/ksC6fuqJTk0BFZXJCtk/YQRSBY='
};
// 路由拦截
// 需要登录才能访问的页面路由数组
const authPages = [
	'/pages/home/quick-order', // 快速下单
	'/pages/home/zone-order-confirm', // 区域订单确认页
	'/pages/order/user/after-sale-list', // 售后列表
	'/pages/team/immediate-team', // 立即加入队伍
	'/pages/message/index', // 邀请好友
	'/pages/message/privateChat', // 私聊
	'/pages/mine/common/promo', // 邀请好友
	'/pages/mine/common/settle',
	'/pages/order/user/list', // 订单列表
	'/pages/mine/certification/player',
	'/pages/mine/certification/club',
	'/pages/mine/certification/skill-form',
	'/pages/mine/certification/realname', // 实名认证
	'/pages/mine/certification/realname-h5',
	'/pages/mine/common/invite', // 邀请好友
	'/pages/mine/common/coupon', // 优惠券
	'/pages/shop/confirm-order',
	'/pages/shop/mine',
	'/pages/mine/wallet/score-log',
	'/pages/mine/wallet/index',
	'/pages/mine/wallet/income',
	'/pages/mine/vip/vip-record',
	'/pages/mine/vip/recharge',
	'/pages/release/index',
	'/pages/mine/report/index',
	'/pages/mine/report/user'
]

// 底部TabBar页面路由数组（需要特殊处理），必填
const tabBarPages = ['/pages/home/index', '/pages/message/index', '/pages/mine/index']

export {
	imageURL,
	baseURL,
	tokenKey,
	filesKey,
	storageKey,
	uploadURL,
	primaryColor,
	modalButton,
	pageRoutes,
	authPages,
	tabBarPages,
	versionName,
	versionBrand,
	appleIapProductIds,
	h5BaseUrl,
	appScheme,
	appUniversalLink,
	appDownloadUrl,
	shareLandingUrl,
	aLiSDKModuleKey
}