; =============================================================================
; NSIS 安装程序自定义脚本（electron-builder 打包时自动 include）
; 说明见同目录 README.md
; =============================================================================

!macro customHeader
  !define MUI_ABORTWARNING
!macroend

; 固定为「仅当前用户」安装，跳过「为哪位用户安装」选择页
!macro customInstallMode
  StrCpy $isForceCurrentInstall "1"
  StrCpy $isForceMachineInstall "0"
!macroend
