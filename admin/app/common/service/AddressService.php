<?php

namespace app\common\service;

use app\admin\model\user\Address;
use think\facade\Db;

/**
 * 用户地址服务类
 */
class AddressService
{
    /**
     * 获取地址列表
     * @param int $userId 用户ID
     * @return array
     */
    public function getList(int $userId): array
    {
        $list = Address::where('user_id', $userId)
            ->where('status', 'enable')
            ->order('is_default', 'desc')
            ->order('id', 'desc')
            ->select();

        $result = [];
        foreach ($list as $item) {
            $result[] = [
                'id' => $item->id,
                'receiver_name' => $item->receiver_name,
                'receiver_mobile' => $item->receiver_mobile,
                'city' => $item->city,
                'city_text' => $item->city_text,
                'address' => $item->address,
                'postal_code' => $item->postal_code,
                'is_default' => $item->is_default,
                'status' => $item->status,
                'create_time' => $item->create_time ? date('Y-m-d H:i:s', $item->create_time) : '',
            ];
        }

        return $result;
    }

    /**
     * 验证地址数据
     * @param array $data 地址数据
     * @throws \Exception
     */
    protected function validateAddressData(array $data): void
    {
        if (empty($data['receiver_name'])) {
            throw new \Exception('收货人姓名不能为空');
        }
        if (empty($data['receiver_mobile'])) {
            throw new \Exception('收货人手机号不能为空');
        }
        if (empty($data['city']) || !is_array($data['city'])) {
            throw new \Exception('城市选择不能为空');
        }
        if (empty($data['address'])) {
            throw new \Exception('详细地址不能为空');
        }

        // 验证手机号格式
        if (!preg_match('/^1[3-9]\d{9}$/', $data['receiver_mobile'])) {
            throw new \Exception('手机号格式错误');
        }

        // 验证城市选择长度
        $cityStr = is_array($data['city']) ? implode(',', $data['city']) : $data['city'];
        if (mb_strlen($cityStr) > 100) {
            throw new \Exception('城市选择长度不能超过100个字符');
        }
    }

    /**
     * 添加地址
     * @param int $userId 用户ID
     * @param array $data 地址数据
     * @return int 地址ID
     * @throws \Exception
     */
    public function add(int $userId, array $data): int
    {
        $this->validateAddressData($data);

        $data['user_id'] = $userId;
        $data['status'] = 'enable';
        $data['is_default'] = $data['is_default'] ?? 0;

        Db::startTrans();
        try {
            // 如果设置为默认地址，则取消其他默认地址
            if ($data['is_default'] == 1) {
                Address::where('user_id', $userId)
                    ->where('is_default', 1)
                    ->update(['is_default' => 0]);
            }

            $address = Address::create($data);
            Db::commit();
            return $address->id;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 编辑地址
     * @param int $userId 用户ID
     * @param int $id 地址ID
     * @param array $data 地址数据
     * @return int 地址ID
     * @throws \Exception
     */
    public function edit(int $userId, int $id, array $data): int
    {
        // 验证地址是否属于当前用户
        $address = Address::where('id', $id)
            ->where('user_id', $userId)
            ->find();
        if (!$address) {
            throw new \Exception('地址不存在');
        }

        $this->validateAddressData($data);

        $data['is_default'] = $data['is_default'] ?? 0;

        Db::startTrans();
        try {
            // 如果设置为默认地址，则取消其他默认地址
            if ($data['is_default'] == 1) {
                Address::where('user_id', $userId)
                    ->where('is_default', 1)
                    ->where('id', '<>', $id)
                    ->update(['is_default' => 0]);
            }

            $address->save($data);
            Db::commit();
            return $address->id;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 删除地址
     * @param int $userId 用户ID
     * @param int $id 地址ID
     * @return bool
     * @throws \Exception
     */
    public function delete(int $userId, int $id): bool
    {
        $address = Address::where('id', $id)
            ->where('user_id', $userId)
            ->find();
        if (!$address) {
            throw new \Exception('地址不存在');
        }

        $address->delete();
        return true;
    }

    /**
     * 设置默认地址
     * @param int $userId 用户ID
     * @param int $id 地址ID
     * @return bool
     * @throws \Exception
     */
    public function setDefault(int $userId, int $id): bool
    {
        $address = Address::where('id', $id)
            ->where('user_id', $userId)
            ->find();
        if (!$address) {
            throw new \Exception('地址不存在');
        }

        Db::startTrans();
        try {
            // 取消所有默认地址
            Address::where('user_id', $userId)
                ->where('is_default', 1)
                ->update(['is_default' => 0]);

            // 设置当前地址为默认
            $address->is_default = 1;
            $address->save();

            Db::commit();
            return true;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }
}
