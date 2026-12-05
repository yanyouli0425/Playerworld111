declare module '*.vue' {
    import type { DefineComponent } from 'vue'
    const component: DefineComponent<{}, {}, any>
    export default component
  }
  
  // 路径别名类型声明
  declare module '@/*' {
    const value: any
    export default value
  }
  
  declare module '@/store/*' {
    const value: any
    export default value
  }
  
  declare module '@/store/modules/*' {
    const value: any
    export default value
  }
  
