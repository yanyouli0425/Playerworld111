<?php

namespace app\admin\model\merchant;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 商家-标签关联模型
 * @property int $id          ID
 * @property int $merchant_id 商家ID
 * @property int $tag_id      标签ID
 * @property int $create_time 创建时间
 */
class TagRelation extends Model
{
    protected $name = 'site_merchant_tag_relation';
    protected $autoWriteTimestamp = true;
    protected $updateTime = false;

    public function tag(): BelongsTo
    {
        return $this->belongsTo(Tag::class, 'tag_id', 'id');
    }
}

