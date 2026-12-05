import { ElMessage } from 'element-plus';
import { useLoginStore } from '@/stores/login';
import { useModalStore } from '@/stores/modal'

/**
 * 校验手机号格式是否正确
 * @param val 手机号
 * @returns boolean
 */
export const isMobileValid = (val: string) => /^1[23456789]\d{9}$/.test(String(val || '').trim());

/**
 * 复制文本到剪贴板
 * @param text 需要复制的文本
 * @param successMsg 成功提示
 */
export const copyText = async (text: string | number, successMsg: string = '复制成功') => {
  if (!text) return;
  try {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(String(text));
      ElMessage.success(successMsg);
    } else {
      // 兼容不支持 navigator.clipboard 的情况
      const textArea = document.createElement('textarea');
      textArea.value = String(text);
      textArea.style.position = 'absolute';
      textArea.style.opacity = '0';
      document.body.appendChild(textArea);
      textArea.select();
      document.execCommand('copy');
      textArea.remove();
      ElMessage.success(successMsg);
    }
  } catch (error) {
    ElMessage.error('复制失败，请手动复制');
  }
};

/**
 * 检查是否已登录，未登录则弹出登录框
 * @returns boolean 是否已登录
 */
export const checkLogin = (): boolean => {
  const loginStore = useLoginStore();
  if (loginStore.isLogin) {
    return true;
  }
  const modalStore = useModalStore();
  modalStore.openLoginRequired();
  return false;
};
