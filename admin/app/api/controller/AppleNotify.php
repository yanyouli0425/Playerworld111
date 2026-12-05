<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\AppleIapService;
use think\facade\Db;
use think\facade\Log;
use hg\apidoc\annotation as Apidoc;

/**
 * 苹果服务端通知（ASN V2）
 *
 * 说明：
 * - 消耗型商品通常不依赖 ASN 完成“首购入账”，但可用于退款/撤销等补单风控。
 * - 当前实现以“记录日志”为主，便于后续按业务策略处理扣回/封禁等。
 */
#[Apidoc\Title("苹果通知")]
class AppleNotify extends Frontend
{
    protected array $noNeedLogin = ['asnV2'];

    protected array $noNeedPermission = ['asnV2'];

    private AppleIapService $appleIapService;

    public function initialize(): void
    {
        parent::initialize();
        $this->appleIapService = new AppleIapService();
    }

    /**
     * App Store Server Notifications V2 接收入口
     * @return void
     */
    #[
        Apidoc\Title("ASN V2 回调接收"),
        Apidoc\Tag("苹果"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/appleNotify/asnV2"),
        Apidoc\Param(name:"signedPayload",type: "string",require: true,desc: "苹果回调签名载荷(JWS)"),
        Apidoc\Returned(name:"success",type: "bool",desc: "是否成功"),
    ]
    public function asnV2(): void
    {
        // Apple 会以 JSON 发送：{"signedPayload":"..."}
        $signedPayload = trim((string)$this->request->post('signedPayload', ''));
        if ($signedPayload === '') {
            // 为避免 Apple 重试风暴，这里返回 200，但记录错误
            Log::warning('ASN V2 回调缺少 signedPayload', [
                'raw' => $this->request->getInput(),
            ]);
            $this->success('ok', ['success' => true]);
            return;
        }

        $payloadArr = [];
        try {
            $payloadArr = $this->appleIapService->decodeSignedTransaction($signedPayload);
        } catch (Throwable $e) {
            Log::error('ASN V2 payload 解码失败：' . $e->getMessage(), [
                'signed_payload_prefix' => substr($signedPayload, 0, 12) . '...',
            ]);
            $this->success('ok', ['success' => true]);
            return;
        }

        $notificationUUID = (string)($payloadArr['notificationUUID'] ?? '');
        $notificationType = (string)($payloadArr['notificationType'] ?? '');
        $subtype = (string)($payloadArr['subtype'] ?? '');
        $environment = (string)($payloadArr['data']['environment'] ?? $payloadArr['environment'] ?? '');
        $bundleId = (string)($payloadArr['data']['bundleId'] ?? '');

        $transactionId = '';
        $originalTransactionId = '';
        $signedTransactionInfo = (string)($payloadArr['data']['signedTransactionInfo'] ?? '');
        if ($signedTransactionInfo !== '') {
            try {
                $tx = $this->appleIapService->decodeSignedTransaction($signedTransactionInfo);
                $transactionId = (string)($tx['transactionId'] ?? '');
                $originalTransactionId = (string)($tx['originalTransactionId'] ?? '');
            } catch (Throwable $e) {
                // 忽略：只记录日志
            }
        }

        try {
            Db::name('site_apple_asn_log')->insert([
                'notification_uuid' => $notificationUUID,
                'notification_type' => $notificationType,
                'subtype' => $subtype,
                'environment' => $environment,
                'bundle_id' => $bundleId,
                'transaction_id' => $transactionId,
                'original_transaction_id' => $originalTransactionId,
                'signed_payload' => $signedPayload,
                'payload_json' => json_encode($payloadArr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'create_time' => time(),
                'update_time' => time(),
            ]);
        } catch (Throwable $e) {
            // notification_uuid 唯一：重复通知直接忽略
            Log::warning('ASN V2 写入日志失败：' . $e->getMessage(), [
                'notification_uuid' => $notificationUUID,
                'notification_type' => $notificationType,
            ]);
        }

        $this->success('ok', ['success' => true]);
    }
}

