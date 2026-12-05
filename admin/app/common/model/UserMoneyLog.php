<?php

namespace app\common\model;

use think\Exception;
use think\Model;

/**
 * 用户钻石流水（common）
 * 创建钻石日志时会自动增减用户钻石，请在事务内调用
 * @property int    $after_sale_id 售后单ID(0=非售后流水)
 * @property string $after_sale_handler_type 处理方:club=俱乐部,platform=平台
 * @property int    $is_rollback 是否回滚记录:0=否,1=是(不展示给客户)
 */
class UserMoneyLog extends Model
{
    protected $autoWriteTimestamp = true;
    protected $updateTime         = false;

    /**
     * 入库前：同步增减用户钻石
     */
    public static function onBeforeInsert($model): void
    {
        $user = User::where('id', $model->user_id)->lock(true)->find();
        if (!$user) {
            throw new Exception("The user can't find it");
        }
        if (empty($model->memo)) {
            throw new Exception("Change note cannot be blank");
        }
        $model->before = $user->money;
        $user->money = bcadd((string)$user->money, (string)$model->money, 2);
        $user->save();
        $model->after = $user->money;
    }

    public function getMoneyAttr($value): string
    {
        return bcdiv($value, 100, 2);
    }

    public function setMoneyAttr($value): string
    {
        return bcmul($value, 100, 2);
    }

    public function getBeforeAttr($value): string
    {
        return bcdiv($value, 100, 2);
    }

    public function setBeforeAttr($value): string
    {
        return bcmul($value, 100, 2);
    }

    public function getAfterAttr($value): string
    {
        return bcdiv($value, 100, 2);
    }

    public function setAfterAttr($value): string
    {
        return bcmul($value, 100, 2);
    }
}