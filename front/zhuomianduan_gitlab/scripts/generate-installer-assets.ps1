# 从 public/logo.png 生成 NSIS 安装向导用位图（electron-builder 要求 BMP 格式）
# 输出目录：build/
# 修改 Logo 或配色后重新执行：pnpm run installer:assets

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing

$root = Split-Path -Parent $PSScriptRoot
$logoPath = Join-Path $root 'public\logo.png'
$outDir = Join-Path $root 'build'

if (-not (Test-Path $outDir)) {
  New-Item -ItemType Directory -Path $outDir | Out-Null
}

if (-not (Test-Path $logoPath)) {
  Write-Error "找不到 Logo：$logoPath"
}

function Save-InstallerBitmap {
  param(
    [int]$Width,
    [int]$Height,
    [string]$OutFile,
    [double]$LogoScale = 0.55
  )

  $bmp = New-Object System.Drawing.Bitmap $Width, $Height
  $g = [System.Drawing.Graphics]::FromImage($bmp)
  $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
  $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
  $g.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality

  $top = [System.Drawing.Color]::FromArgb(255, 89, 163, 255)
  $bottom = [System.Drawing.Color]::FromArgb(255, 146, 195, 255)
  $brush = New-Object System.Drawing.Drawing2D.LinearGradientBrush (
    (New-Object System.Drawing.Point 0, 0),
    (New-Object System.Drawing.Point 0, $Height),
    $top,
    $bottom
  )
  $g.FillRectangle($brush, 0, 0, $Width, $Height)
  $brush.Dispose()

  $logo = [System.Drawing.Image]::FromFile($logoPath)
  $maxLogo = [Math]::Min($Width, $Height) * $LogoScale
  $ratio = $logo.Width / [double]$logo.Height
  if ($ratio -ge 1) {
    $drawW = $maxLogo
    $drawH = $maxLogo / $ratio
  } else {
    $drawH = $maxLogo
    $drawW = $maxLogo * $ratio
  }
  $x = ($Width - $drawW) / 2
  $y = ($Height - $drawH) / 2
  $g.DrawImage($logo, [single]$x, [single]$y, [single]$drawW, [single]$drawH)
  $logo.Dispose()

  $bmp.Save($OutFile, [System.Drawing.Imaging.ImageFormat]::Bmp)
  $g.Dispose()
  $bmp.Dispose()
  Write-Host "已生成 $OutFile (${Width}x${Height})"
}

# NSIS sidebar: 164 x 314
Save-InstallerBitmap -Width 164 -Height 314 -OutFile (Join-Path $outDir 'installerSidebar.bmp') -LogoScale 0.62
# NSIS header: 150 x 57
Save-InstallerBitmap -Width 150 -Height 57 -OutFile (Join-Path $outDir 'installerHeader.bmp') -LogoScale 0.75

function Save-IconFile {
  param([string]$OutFile)

  $png = [System.Drawing.Image]::FromFile($logoPath)
  $sizes = @(16, 32, 48, 256)
  $memoryStream = New-Object System.IO.MemoryStream
  $writer = New-Object System.IO.BinaryWriter($memoryStream)

  $writer.Write([UInt16]0)
  $writer.Write([UInt16]1)
  $writer.Write([UInt16]$sizes.Count)

  $offset = 6 + (16 * $sizes.Count)
  $imageDataList = New-Object System.Collections.ArrayList

  foreach ($size in $sizes) {
    $bmp = New-Object System.Drawing.Bitmap $size, $size
    $g = [System.Drawing.Graphics]::FromImage($bmp)
    $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
    $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $g.DrawImage($png, 0, 0, $size, $size)
    $g.Dispose()

    $ms = New-Object System.IO.MemoryStream
    $bmp.Save($ms, [System.Drawing.Imaging.ImageFormat]::Png)
    [void]$imageDataList.Add($ms.ToArray())
    $ms.Dispose()
    $bmp.Dispose()
  }

  for ($i = 0; $i -lt $sizes.Count; $i++) {
    $size = $sizes[$i]
    $bytes = $imageDataList[$i]
    $writer.Write([byte]([Math]::Min($size, 255)))
    $writer.Write([byte]([Math]::Min($size, 255)))
    $writer.Write([byte]0)
    $writer.Write([byte]0)
    $writer.Write([UInt16]1)
    $writer.Write([UInt16]32)
    $writer.Write([UInt32]$bytes.Length)
    $writer.Write([UInt32]$offset)
    $offset += $bytes.Length
  }

  foreach ($bytes in $imageDataList) {
    $writer.Write($bytes)
  }

  $writer.Flush()
  [System.IO.File]::WriteAllBytes($OutFile, $memoryStream.ToArray())
  $writer.Dispose()
  $memoryStream.Dispose()
  $png.Dispose()
  Write-Host "Generated $OutFile"
}

Save-IconFile -OutFile (Join-Path $outDir 'icon.ico')

Write-Host 'Installer assets updated.'
