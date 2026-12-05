<?php

namespace app\common\service;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use think\facade\Log;
use Exception;
use Throwable;

/**
 * 二维码生成服务类
 */
class QrCodeService
{
    /**
     * 生成二维码（base64格式）
     * @param string $content 二维码内容
     * @param int $size 二维码尺寸（像素），默认300
     * @return string base64格式的二维码图片
     * @throws Exception
     */
    public function generateBase64(string $content, int $size = 300): string
    {
        if (empty($content)) {
            throw new Exception('二维码内容不能为空');
        }

        if ($size < 100 || $size > 1000) {
            $size = 300;
        }

        try {
            // 使用 endroid/qr-code 6.0 库生成二维码
            $builder = new Builder(
                writer: new PngWriter(),
                data: $content,
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::High,
                size: $size,
                margin: 10
            );

            $result = $builder->build();

            // 获取图片数据
            $imageData = $result->getString();

            // 转换为base64
            $base64 = 'data:image/png;base64,' . base64_encode($imageData);
            
            return $base64;
        } catch (Throwable $e) {
            throw new Exception('生成二维码失败：' . $e->getMessage());
        }
    }
}
