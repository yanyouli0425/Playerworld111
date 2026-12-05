import 'pinia'

declare module 'pinia' {
  export interface PiniaCustomProperties {
    // PiniaUndo 插件添加的方法和属性
    undo: () => void
    redo: () => void
    clearHistory: () => void
    canUndo: boolean
    canRedo: boolean
    historySize: number
  }
}