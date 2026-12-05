<?php

namespace app\merchant\controller\routine;

use app\merchant\controller\Backend;
use app\common\model\ExportTask;

/**
 * 导出任务查询
 */
class Export extends Backend
{
    /**
     * 无需登录的方法
     * @var array
     */
    protected array $noNeedLogin = [];

    /**
     * 无需权限的方法
     * @var array
     */
    protected array $noNeedPermission = ['check'];

    /**
     * 检查任务状态
     */
    public function check()
    {
        $id = $this->request->param('id/d');
        if (!$id) {
            $this->error('参数错误');
        }

        $task = ExportTask::where('id', $id)
            ->where('user_id', $this->auth->id)
            ->find();

        if (!$task) {
            $this->error('任务不存在');
        }

        if ($task->status == ExportTask::STATUS_COMPLETED) {
            $this->success('导出成功', [
                'status' => $task->status,
                'url' => request()->domain() . $task->file_path
            ]);
        } elseif ($task->status == ExportTask::STATUS_FAILED) {
            $this->error('导出失败: ' . $task->error_msg);
        } else {
            // 继续轮询
            $this->success('处理中', [
                'status' => $task->status
            ]);
        }
    }
}
