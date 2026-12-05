import { timeFormat } from '@/uni_modules/uview-plus';
// 提示窗   用于导入到js文件
const toast = (title, mark = false, icon = 'none', duration = 1500) => {
	uni.showToast({
		title: title,
		icon: icon,
		mask: mark,
		duration: duration
	})
}
// 时间是否超出{{day}}天 
const shouldUpdateData = (lastUpdateTime, day = 1) => {
	if (!lastUpdateTime) return true;
	const now = Date.now();
	const threeDays = Number(day) * 24 * 60 * 60 * 1000; // 3天的毫秒数
	// 考虑时区差异，增加缓冲时间（1小时）
	return (now - lastUpdateTime) > (threeDays - 3600000);
};
// 获取当前页面路由   注意：pages 前不带 / ，请禁止修改当前方法
const getPageStack = () => {
	// 获取当前页面路由信息
	const currentPages = getCurrentPages();
	if (!currentPages.length) {
		console.warn('未获取到当前页面栈信息');
		return ""; // 降级处理：直接跳转登录页
	}

	// 安全获取当前路由路径
	const currentPage = currentPages[currentPages.length - 1];
	const currentRoute = currentPage?.route || '';
	return currentRoute; // 降级处理：直接跳转登录页
}
/**
 * 更简洁的版本，适用于大多数场景
 * @param {number} num - 要转换的数字
 * @returns {string} 转换后的字符串
 */
const toWan = (num) => {
	if (typeof num !== 'number' || isNaN(num)) return '0';
	if (Math.abs(num) < 10000) return num.toString();

	const wanValue = num / 10000;
	// 智能处理小数：整数不显示小数，小数保留1位
	const formattedValue = wanValue % 1 === 0 ?
		wanValue.toString() :
		wanValue.toFixed(1).replace(/\.0$/, '');

	return formattedValue + 'W';
}
// 复制功能
const copyText = (text) => {
	uni.setClipboardData({
		data: text,
		success: () => { toast("复制成功"); },
		fail: () => { toast("复制失败"); }
	});
}
// 拨打电话
const makePhoneCall = (text) => {
	uni.makePhoneCall({ phoneNumber: text });
}
// 扫码
const scanCode = (type = ['barCode', 'qrCode', 'datamatrix', 'pdf417'], onlyFromCamera = false, hideAlbum = false) => {
	return new Promise((resolve, reject) => {
		uni.scanCode({
			onlyFromCamera: onlyFromCamera, //  只允许通过相机扫码
			scanType: type, // 调起条码扫描
			hideAlbum: hideAlbum, // 只能从相机扫码。默认值为 false。仅支付宝小程序支持
			success: (res) => { resolve(res) },
			fail: (error) => { reject(error) }
		});
	})
}
/**
 * 估算文本宽度
 * @param {String} text 文本内容
 * @param {Number} fontSize 字体大小
 * @returns {Number} 估算的宽度
 */
const getTextWidth = (text, fontSize) => {
	let width = 0;
	text = String(text);
	for (let i = 0; i < text.length; i++) {
		const code = text.charCodeAt(i);
		if (code >= 0 && code <= 128) {
			width += 0.5;
		} else {
			width += 1;
		}
	}
	return width * fontSize;
}
// 格式化时间戳 聊天列表使用 
const formatTimeListstamp = (timestamp) => {
  if (!timestamp) return "";
  const date = new Date(timestamp);
  const now = new Date();

  const isToday = date.getDate() === now.getDate() && date.getMonth() === now.getMonth() && date.getFullYear() === now.getFullYear();

  const yesterday = new Date(now);
  yesterday.setDate(now.getDate() - 1);
  const isYesterday = date.getDate() === yesterday.getDate() && date.getMonth() === yesterday.getMonth() && date.getFullYear() === yesterday.getFullYear();

  const isThisYear = date.getFullYear() === now.getFullYear();

  if (isToday) {
    return timeFormat(timestamp, "hh:MM");
  } else if (isYesterday) {
    return "昨天";
  } else if (isThisYear) {
    return timeFormat(timestamp, "mm-dd");
  } else {
    return timeFormat(timestamp, "yyyy-mm-dd");
  }
};

/**
 * 聊天详情页时间格式化
 * 当天: 时:分
 * 昨天: 昨天 时:分
 * 昨天之前(今年): 月-日 时:分
 * 去年: 年-月-日 时:分
 */
const formatChatTime = (timestamp) => {
  if (!timestamp) return "";
  const date = new Date(timestamp);
  const now = new Date();

  const isToday = date.getDate() === now.getDate() && date.getMonth() === now.getMonth() && date.getFullYear() === now.getFullYear();

  const yesterday = new Date(now);
  yesterday.setDate(now.getDate() - 1);
  const isYesterday = date.getDate() === yesterday.getDate() && date.getMonth() === yesterday.getMonth() && date.getFullYear() === yesterday.getFullYear();

  const isThisYear = date.getFullYear() === now.getFullYear();

  if (isToday) {
    return timeFormat(timestamp, "hh:MM");
  } else if (isYesterday) {
    return "昨天 " + timeFormat(timestamp, "hh:MM");
  } else if (isThisYear) {
    return timeFormat(timestamp, "mm-dd hh:MM");
  } else {
    return timeFormat(timestamp, "yyyy-mm-dd hh:MM");
  }
};

/** 获取帖子封面路径（图文取首图，视频取封面） */
const getPostCoverPath = (item) => {
  if (!item) return "";
  if (item.media_type === "video") return item.video_cover || item.images?.[0] || "";
  return item.images?.[0] || "";
};

/** 是否为视频帖 */
const isVideoPost = (item) => item?.media_type === "video";

export {
	toast, // 提示框
	shouldUpdateData, //时间检查
	getPageStack, // 获取当前页面路径
	toWan, // 转换为万单位
	copyText, // 复制文本
	makePhoneCall, // 拨打电话
	scanCode, // 扫码
	getTextWidth, // 获取文本宽度
	formatTimeListstamp,
    formatChatTime,
	getPostCoverPath,
	isVideoPost,
}
