<?php

namespace app\merchant\controller\routine;

use Throwable;
use app\merchant\model\Merchant;
use app\merchant\controller\Backend;

/**
 * 个人资料
 */
class AdminInfo extends Backend
{
    /**
     * @var object
     * @phpstan-var Merchant
     */
    protected object $model;

    protected string|array $preExcludeFields = ['username', 'last_login_time', 'password', 'salt', 'status', 'money', 'total_money'];


    public function initialize(): void
    {
        parent::initialize();
        $this->model = $this->auth->getMerchant();
    }

    public function index(): void
    {
        $info = $this->auth->getInfo();
        if(!empty($info)){
            $shop_id = $info['club_id'] > 0 ? $info['club_id'] : $info['id'];
            $info['shop_id'] = $shop_id . '-merchant';
        }
        $this->success('', [
            'info' => $info
        ]);
    }

    public function edit(): void
    {
        // 商家端不需要像后台那样传递 id，只能修改自己的信息
        // 但为了保持接口一致性，如果前端传了 id，我们也可以忽略它，直接用 auth->id
        // 或者像后台一样先获取 id。
        // 后台 AdminInfo edit 方法是先获取 id 参数。
        // 为了安全，我们强制只能修改自己的信息。
        
        $row = $this->model;
        if (!$row) {
            $this->error(__('Record not found'));
        }

        if ($this->request->isPost()) {
            $data = $this->request->post();
            if (!$data) {
                $this->error(__('Parameter %s can not be empty', ['']));
            }

            // 机审（头像图片 + 昵称文本）：命中风险拦截
            $moderation = new \app\common\service\ContentModerationService();
            if ($moderation->isEnabled()) {
                $mTexts = !empty($data['nickname']) ? [(string)$data['nickname']] : [];
                $mImages = !empty($data['avatar']) ? [(string)$data['avatar']] : [];
                if ($mTexts || $mImages) {
                    try {
                        $moderation->assertPassOrThrow($mTexts, $mImages);
                    } catch (Throwable $e) {
                        $this->error($e->getMessage());
                    }
                }
            }

            if (!empty($data['avatar'])) {
                $row->avatar = $data['avatar'];
                if ($row->save()) {
                    $this->success(__('Avatar modified successfully!'));
                }
            }

            // 数据验证
            // 如果有 Merchant 验证器，可以使用
            if ($this->modelValidate) {
                try {
                    // 尝试加载 Merchant 验证器
                    $validateClass = "app\\merchant\\validate\\Merchant";
                    if (class_exists($validateClass)) {
                        $validate = new $validateClass();
                        // 如果有 info 场景，使用 info 场景，否则跳过或使用默认
                        if ($validate->hasScene('info')) {
                            $validate->scene('info')->check($data);
                        }
                    }
                } catch (Throwable $e) {
                    $this->error($e->getMessage());
                }
            }

            if (!empty($data['password'])) {
                $this->model->resetPassword($this->auth->id, $data['password']);
            }

            $data   = $this->excludeFields($data);
            $result = false;
            $this->model->startTrans();
            try {
                $result = $row->save($data);
                $this->model->commit();
            } catch (Throwable $e) {
                $this->model->rollback();
                $this->error($e->getMessage());
            }
            if ($result !== false) {
                $this->success(__('Update successful'));
            } else {
                $this->error(__('No rows updated'));
            }
        }
    }
}
