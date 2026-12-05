<?php

namespace app\admin\model\user;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 用户地址模型
 * @property int    $id              ID
 * @property int    $user_id         用户ID
 * @property string $receiver_name   收货人姓名
 * @property string $receiver_mobile 收货人手机号
 * @property string $city            城市选择
 * @property string $address          详细地址
 * @property string $postal_code     邮政编码
 * @property int    $is_default      是否默认地址:0=否,1=是
 * @property string $status          状态:enable=启用,disable=禁用
 */
class Address extends Model
{
    protected $name = 'site_user_address';
    protected $autoWriteTimestamp = true;

    // 追加属性
    protected $append = [
        'city_text',
    ];

    public function getCityAttr($value): array
    {
        if ($value === '' || $value === null) return [];
        if (!is_array($value)) {
            return explode(',', $value);
        }
        return $value;
    }

    public function setCityAttr($value): string
    {
        return is_array($value) ? implode(',', $value) : $value;
    }

    public function getCityTextAttr($value, $row): string
    {
        if ($row['city'] === '' || $row['city'] === null) return '';
        $cityNames = \think\facade\Db::name('area')->whereIn('id', $row['city'])->column('name');
        return $cityNames ? implode(',', $cityNames) : '';
    }


    /**
     * 关联用户
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\app\common\model\User::class, 'user_id', 'id');
    }
}
