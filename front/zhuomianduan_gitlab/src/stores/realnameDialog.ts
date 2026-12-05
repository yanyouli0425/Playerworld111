import { defineStore } from 'pinia'

export const useRealnameDialogStore = defineStore('realnameDialog', {
  state: () => ({
    visible: false,
    _resolve: null as ((ok: boolean) => void) | null
  }),
  actions: {
    open(): Promise<boolean> {
      if (this.visible && this._resolve) {
        return new Promise<boolean>((resolve) => {
          const prev = this._resolve
          this._resolve = (ok) => {
            prev?.(false)
            resolve(ok)
          }
        })
      }
      this.visible = true
      return new Promise<boolean>((resolve) => {
        this._resolve = resolve
      })
    },
    finish(success: boolean) {
      this.visible = false
      const resolve = this._resolve
      this._resolve = null
      resolve?.(success)
    }
  }
})
