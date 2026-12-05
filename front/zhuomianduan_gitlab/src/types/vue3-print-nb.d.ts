declare module 'vue3-print-nb' {
    import { Plugin } from 'vue';
    
    interface PrintOptions {
      id?: string | string[];
      popTitle?: string;
      extraHead?: string;
      extraCss?: string;
      beforeOpenCallback?: () => void;
      openCallback?: () => void;
      closeCallback?: () => void;
    }
  
    const print: {
      install: Plugin['install'];
      (options: PrintOptions): void;
    };
  
    export default print;
  }