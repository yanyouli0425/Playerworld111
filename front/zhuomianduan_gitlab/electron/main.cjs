const { app, BrowserWindow, Menu, ipcMain, Notification, session } = require('electron')
const path = require('path')

/** 从阿里云回跳 URL 提取 ?response= 参数（hash 路由参数在 # 前） */
function extractRealnameResponseParam(urlStr) {
  if (!urlStr || typeof urlStr !== 'string') return ''
  try {
    const beforeHash = urlStr.split('#')[0]
    const url = new URL(beforeHash)
    const raw = url.searchParams.get('response')
    if (raw) return raw
  } catch {
    /* ignore */
  }
  const matched = urlStr.match(/[?&]response=([^&#]+)/)
  if (!matched?.[1]) return ''
  try {
    return decodeURIComponent(matched[1])
  } catch {
    return matched[1]
  }
}

let realnameFaceWindow = null

function closeRealnameFaceWindow() {
  if (!realnameFaceWindow || realnameFaceWindow.isDestroyed()) {
    realnameFaceWindow = null
    return
  }
  realnameFaceWindow.removeAllListeners('closed')
  realnameFaceWindow.close()
  realnameFaceWindow = null
}

const DEV_SERVER = (process.env.PW_DEV_SERVER_URL || 'http://127.0.0.1:8000').replace(/\/$/, '')
const DEFAULT_HASH = '/home/companion'
const APP_NAME = 'Player World'
const APP_USER_MODEL_ID = 'com.sjdp.desktop'

/** 通知 / 窗口使用的应用图标（与 createWindow 一致） */
function getAppIconPath() {
  return path.join(__dirname, app.isPackaged ? '../dist/logo.png' : '../public/logo.png')
}

if (process.platform === 'win32') {
  app.setAppUserModelId(APP_USER_MODEL_ID)
}
app.setName(APP_NAME)

function getSenderWindow(event) {
  return BrowserWindow.fromWebContents(event.sender)
}

function registerWindowControls() {
  ipcMain.handle('desktop:window-minimize', (event) => {
    getSenderWindow(event)?.minimize()
  })

  ipcMain.handle('desktop:window-toggle-maximize', (event) => {
    const win = getSenderWindow(event)
    if (!win) return false
    if (win.isMaximized()) win.unmaximize()
    else win.maximize()
    return win.isMaximized()
  })

  ipcMain.handle('desktop:window-close', (event) => {
    getSenderWindow(event)?.close()
  })

  ipcMain.handle('desktop:window-is-maximized', (event) => {
    return getSenderWindow(event)?.isMaximized() ?? false
  })
}

const createWindow = () => {
  const win = new BrowserWindow({
    width: 1600,
    height: 900,
    minWidth: 1200,
    minHeight: 700,
    frame: true,
    icon: getAppIconPath(),
    webPreferences: {
      preload: path.join(__dirname, 'preload.cjs'),
      contextIsolation: true,
      nodeIntegration: false
    }
  })

  Menu.setApplicationMenu(null)
  win.setMenuBarVisibility(false)
  win.setAutoHideMenuBar(true)

  win.on('maximize', () => {
    if (!win.isDestroyed()) win.webContents.send('desktop:window-maximize-changed', true)
  })
  win.on('unmaximize', () => {
    if (!win.isDestroyed()) win.webContents.send('desktop:window-maximize-changed', false)
  })

  if (!app.isPackaged) {
    win.loadURL(`${DEV_SERVER}/#${DEFAULT_HASH}`)
    return
  }

  const indexHtml = path.join(__dirname, '../dist/index.html')
  win.loadFile(indexHtml, { hash: DEFAULT_HASH })
}

/**
 * 实人认证：子窗口打开阿里云 H5 刷脸页，拦截 HTTPS 回跳 URL 中的 response 参数。
 * Electron 主窗口为 file://，无法直接接收 https://…/#/realname/callback 回跳。
 */
ipcMain.handle('desktop:open-realname-face', async (event, payload = {}) => {
  const certifyUrl = String(payload.certifyUrl || '').trim()
  if (!certifyUrl.startsWith('http://') && !certifyUrl.startsWith('https://')) {
    return { ok: false, reason: 'invalid_certify_url' }
  }

  closeRealnameFaceWindow()

  const parent = BrowserWindow.fromWebContents(event.sender)

  return new Promise(resolve => {
    let settled = false
    const finish = (result) => {
      if (settled) return
      settled = true
      closeRealnameFaceWindow()
      resolve(result)
    }

    const inspectUrl = (url) => {
      const parms = extractRealnameResponseParam(url)
      if (!parms) return false
      finish({ ok: true, parms })
      return true
    }

    const child = new BrowserWindow({
      parent: parent && !parent.isDestroyed() ? parent : undefined,
      modal: !!parent,
      width: 420,
      height: 720,
      minWidth: 360,
      minHeight: 640,
      show: false,
      autoHideMenuBar: true,
      title: '实人认证',
      icon: getAppIconPath(),
      webPreferences: {
        contextIsolation: true,
        nodeIntegration: false,
        sandbox: true
      }
    })

    realnameFaceWindow = child

    child.once('ready-to-show', () => {
      if (!child.isDestroyed()) child.show()
    })

    child.webContents.on('will-navigate', (e, url) => {
      if (inspectUrl(url)) e.preventDefault()
    })

    child.webContents.on('will-redirect', (e, url) => {
      if (inspectUrl(url)) e.preventDefault()
    })

    child.webContents.on('did-navigate', (_e, url) => {
      inspectUrl(url)
    })

    child.webContents.on('did-navigate-in-page', (_e, url) => {
      inspectUrl(url)
    })

    child.on('closed', () => {
      realnameFaceWindow = null
      finish({ ok: false, cancelled: true })
    })

    child.loadURL(certifyUrl).catch(() => {
      finish({ ok: false, reason: 'load_failed' })
    })
  })
})

app.whenReady().then(() => {
  registerWindowControls()

  session.defaultSession.setPermissionRequestHandler((_webContents, permission, callback) => {
    if (permission === 'media' || permission === 'camera' || permission === 'microphone') {
      callback(true)
      return
    }
    callback(false)
  })

  createWindow()
  app.on('activate', () => {
    if (BrowserWindow.getAllWindows().length === 0) createWindow()
  })
})

/** IM 系统通知：窗口最小化时仍由操作系统弹出（渲染进程 im-notification.ts 调用） */
ipcMain.handle('desktop:show-notification', (event, payload = {}) => {
  const title = String(payload.title || '新消息')
  const body = String(payload.body || '')
  const peerId = payload.peerId ? String(payload.peerId) : ''
  const win = BrowserWindow.fromWebContents(event.sender)

  const notification = new Notification({
    title,
    body,
    icon: getAppIconPath(),
  })
  notification.on('click', () => {
    if (win && !win.isDestroyed()) {
      if (win.isMinimized()) win.restore()
      win.show()
      win.focus()
      win.webContents.send('desktop:notification-click', { peerId })
    }
  })
  notification.show()
  return true
})

app.on('window-all-closed', () => {
  if (process.platform !== 'darwin') app.quit()
})
