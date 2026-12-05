import elementPlusCss from 'element-plus/dist/index.css?raw'

export function safePrint(html: any,title?:string,styleCss?:any,callback?:any) {
  const iframe = document.createElement('iframe')
  iframe.style.display = 'none'
  document.body.appendChild(iframe)

  const doc = iframe.contentWindow?.document
  doc?.write(`
      <!DOCTYPE html>
      <html>
        <head>
          <title>打印文档</title>
          <style>
            @page {
            size: A4;
            margin: 1cm -0.2cm;
            
            /* 页眉样式 */
            @top-left {
              content: "${new Date().format('yyyy/MM/dd HH:mm')}" ;
              font-size: 8pt;
              font-family: Arial;
              margin-left:1.5cm;
            }
            
            @top-right {
              content: "${title}";
              font-size: 8pt;
              margin-right:1.5cm;
            }
            
            /* 页脚样式 */
            @bottom-left {
              content: "${window.location.href}";
              font-size: 8pt;
               margin-left:1.5cm;
            }
            
          }
            body { font-family: Arial; padding: 10mm; }
              ${elementPlusCss}
              ${styleCss || ''}
          </style>
        </head>
        <body>
          ${html}
        </body>
      </html>
    `)
  doc?.close()
  if (iframe.contentWindow) {
    iframe.contentWindow.onload = () => {
      setTimeout(() => {
        iframe.contentWindow?.print()
        // 打印后移除iframe
        setTimeout(() => {
          document.body.removeChild(iframe)
          callback.success()
        }, 100)
      }, 200)
    }
  }
}
