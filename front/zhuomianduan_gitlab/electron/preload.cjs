const { contextBridge, ipcRenderer } = require('electron')

/**
 * 渲染进程桥接（IM 系统通知见 desktop.showNotification / onNotificationClick）
 * 实现：electron/main.cjs → ipcMain.handle('desktop:show-notification')
 */
const maximizeChangedHandler = { fn: null }

contextBridge.exposeInMainWorld('desktop', {
  platform: process.platform,
  showNotification: (payload) => ipcRenderer.invoke('desktop:show-notification', payload),
  onNotificationClick: (callback) => {
    if (typeof callback !== 'function') return
    ipcRenderer.on('desktop:notification-click', (_event, data) => callback(data || {}))
  },
  /** 无边框窗口：最小化 / 最大化 / 关闭 */
  windowMinimize: () => ipcRenderer.invoke('desktop:window-minimize'),
  windowToggleMaximize: () => ipcRenderer.invoke('desktop:window-toggle-maximize'),
  windowClose: () => ipcRenderer.invoke('desktop:window-close'),
  windowIsMaximized: () => ipcRenderer.invoke('desktop:window-is-maximized'),
  onWindowMaximizeChanged: (callback) => {
    if (typeof callback !== 'function') return
    if (maximizeChangedHandler.fn) {
      ipcRenderer.removeListener('desktop:window-maximize-changed', maximizeChangedHandler.fn)
    }
    maximizeChangedHandler.fn = (_event, maximized) => callback(Boolean(maximized))
    ipcRenderer.on('desktop:window-maximize-changed', maximizeChangedHandler.fn)
  },
  offWindowMaximizeChanged: () => {
    if (!maximizeChangedHandler.fn) return
    ipcRenderer.removeListener('desktop:window-maximize-changed', maximizeChangedHandler.fn)
    maximizeChangedHandler.fn = null
  },
  /** 子窗口打开阿里云刷脸页，主进程拦截 HTTPS 回跳中的 response 参数 */
  openRealnameFace: (certifyUrl) =>
    ipcRenderer.invoke('desktop:open-realname-face', { certifyUrl: String(certifyUrl || '') })
})
