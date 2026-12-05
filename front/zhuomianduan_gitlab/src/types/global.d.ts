// 声明全局变量
declare global {
  interface Window {
    __player: any
    /** Electron preload 注入，见 electron/preload.cjs */
    desktop?: {
      platform: string
      showNotification?: (payload: { title: string; body: string; peerId?: string }) => Promise<boolean>
      onNotificationClick?: (callback: (data: { peerId?: string }) => void) => void
      /** 无边框窗口控制，见 electron/main.cjs */
      windowMinimize?: () => Promise<void>
      windowToggleMaximize?: () => Promise<boolean>
      windowClose?: () => Promise<void>
      windowIsMaximized?: () => Promise<boolean>
      onWindowMaximizeChanged?: (callback: (maximized: boolean) => void) => void
      offWindowMaximizeChanged?: () => void
      /** 子窗口刷脸，返回阿里云 response 原始 JSON 字符串 */
      openRealnameFace?: (certifyUrl: string) => Promise<{
        ok: boolean
        parms?: string
        cancelled?: boolean
        reason?: string
      }>
    }
  }
}

export {} // 确保文件是模块
