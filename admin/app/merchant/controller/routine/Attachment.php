<?php

namespace app\merchant\controller\routine;

use Throwable;
use app\merchant\controller\Backend;
use app\common\model\Attachment as AttachmentModel;

class Attachment extends Backend
{
    /**
     * @var object
     * @phpstan-var AttachmentModel
     */
    protected object $model;

    protected string|array $quickSearchField = 'name';

    protected array $withJoinTable = ['admin', 'user'];

    protected string|array $defaultSortField = 'last_upload_time,desc';

    /**
     * 开启数据限制，确保附件仅可见本俱乐部
     * @var bool|string|int
     */
    protected bool|string|int $dataLimit = true;

    /**
     * 数据限制字段（Attachment表使用admin_id字段存储商家ID）
     */
    protected string $dataLimitField = 'admin_id';

    public function initialize(): void
    {
        parent::initialize();
        $this->model = new AttachmentModel();
    }

    /**
     * 删除
     * @throws Throwable
     */
    public function del(): void
    {
        $where = [];
        $dataLimitMerchantIds = $this->getDataLimitAdminIds();
        if ($dataLimitMerchantIds) {
            $where[] = [$this->dataLimitField, 'in', $dataLimitMerchantIds];
        }

        $ids     = $this->request->param('ids/a', []);
        $where[] = [$this->model->getPk(), 'in', $ids];
        $data    = $this->model->where($where)->select();

        $count = 0;
        try {
            foreach ($data as $v) {
                $count += $v->delete();
            }
        } catch (Throwable $e) {
            $this->error(__('%d records and files have been deleted', [$count]) . $e->getMessage());
        }
        if ($count) {
            $this->success(__('%d records and files have been deleted', [$count]));
        } else {
            $this->error(__('No rows were deleted'));
        }
    }
}
