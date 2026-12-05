/**
 * 头像处理工具
 */

// 客服默认头像路径（使用custom.png）
const DEFAULT_AGENT_AVATAR = require('@/assets/images/custom.png');

// 头像基础路径（从环境变量读取，如果不存在则使用空字符串）
const envAvatarBasePath = process.env.VUE_APP_AVATAR_BASE_PATH || '';

/**
 * 获取用户头像URL（使用接口返回的avatar，后端已处理CDN拼接）
 * @param {string} avatar 头像URL（从接口返回，已包含CDN前缀）
 * @returns {string} 完整的头像URL
 */
export function getAvatarUrl(avatar,type = '') {
    if(avatar == '') {
        return DEFAULT_AGENT_AVATAR;
    }
    if (avatar && (avatar.startsWith("http") || avatar.startsWith("https"))) return avatar;
    return envAvatarBasePath + avatar;
}

/**
 * 处理用户头像加载失败的情况
 * @param {Event} event 图片加载错误事件
 */
export function handleAvatarError(event) {
    // 如果加载失败，尝试使用CDN上的默认头像
    const currentSrc = event.target.src;
    // try {
    //     // 如果当前URL是CDN地址（包含oss-cn-hangzhou.aliyuncs.com），使用CDN默认头像
    //     if (currentSrc.includes('oss-cn-hangzhou.aliyuncs.com') || 
    //         currentSrc.includes('aliyuncs.com') ||
    //         currentSrc.startsWith('http://') || 
    //         currentSrc.startsWith('https://')) {
    //         // 从当前src中提取CDN基础地址
    //         const url = new URL(currentSrc);
    //         const cdnBase = url.origin;
    //         // 使用CDN拼接默认头像路径
    //         const defaultAvatar = cdnBase + '/static/images/avatar.png';
    //         // 避免无限循环，检查是否已经是默认头像
    //         if (event.target.src !== defaultAvatar) {
    //             event.target.src = defaultAvatar;
    //         }
    //     }
    // } catch (e) {
    //     // 如果解析失败，保持当前状态（显示破损图标）
    //     console.warn('无法解析头像URL，使用默认处理', e);
    // }
}

/**
 * 处理客服头像加载失败的情况
 * @param {Event} event 图片加载错误事件
 */
export function handleAgentAvatarError(event) {
    // 如果加载失败，使用默认客服头像
    if (event.target.src !== DEFAULT_AGENT_AVATAR) {
        event.target.src = DEFAULT_AGENT_AVATAR;
    }
}
