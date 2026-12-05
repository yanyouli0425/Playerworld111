<?php

namespace app\api\controller;

use Throwable;
use app\common\controller\Frontend;
use app\common\service\AddressService;
use hg\apidoc\annotation as Apidoc;

#[Apidoc\Title("用户地址管理")]
class Address extends Frontend
{
    protected AddressService $addressService;

    public function initialize(): void
    {
        parent::initialize();
        $this->addressService = new AddressService();
    }

    /**
     * 获取地址列表
     * @throws Throwable
     */
    #[
        Apidoc\Title("获取地址列表"),
        Apidoc\Tag("用户地址"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/address/getList"),
        Apidoc\Returned(name:"list",type: "array",desc: "地址列表", children: [
            ["name" => "id", "type" => "int", "desc" => "地址ID"],
            ["name" => "receiver_name", "type" => "string", "desc" => "收货人姓名"],
            ["name" => "receiver_mobile", "type" => "string", "desc" => "收货人手机号"],
            ["name" => "city", "type" => "array", "desc" => "城市选择(城市ID数组)"],
            ["name" => "city_text", "type" => "string", "desc" => "城市名称(如:北京市,北京市,东城区)"],
            ["name" => "address", "type" => "string", "desc" => "详细地址"],
            ["name" => "postal_code", "type" => "string", "desc" => "邮政编码"],
            ["name" => "is_default", "type" => "int", "desc" => "是否默认地址:0=否,1=是"],
            ["name" => "status", "type" => "string", "desc" => "状态:enable=启用,disable=禁用"],
            ["name" => "create_time", "type" => "string", "desc" => "创建时间,格式:Y-m-d H:i:s"],
        ]),
    ]
    public function getList(): void
    {
        $userId = $this->auth->id;
        $list = $this->addressService->getList($userId);
        $this->success('', ['list' => $list]);
    }

    /**
     * 添加地址
     * @throws Throwable
     */
    #[
        Apidoc\Title("添加地址"),
        Apidoc\Tag("用户地址"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/address/add"),
        Apidoc\Param(name:"receiver_name",type: "string",require: true,desc: "收货人姓名",mock:"张三"),
        Apidoc\Param(name:"receiver_mobile",type: "string",require: true,desc: "收货人手机号",mock:"13800138000"),
        Apidoc\Param(name:"city",type: "array",require: true,desc: "城市选择(城市ID数组,如:[1,2,3])",mock:"[1,2,3]"),
        Apidoc\Param(name:"address",type: "string",require: true,desc: "详细地址",mock:"某某街道123号"),
        Apidoc\Param(name:"postal_code",type: "string",require: false,desc: "邮政编码",mock:"100000"),
        Apidoc\Param(name:"is_default",type: "int",require: false,desc: "是否默认地址:0=否,1=是",default:"0",mock:"0"),
        Apidoc\Returned(name:"id",type: "int",desc: "地址ID"),
    ]
    public function add(): void
    {
        $userId = $this->auth->id;
        $data = $this->request->only(['receiver_name', 'receiver_mobile', 'city', 'address', 'postal_code', 'is_default']);

        try {
            $id = $this->addressService->add($userId, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('添加成功', ['id' => $id]);
    }

    /**
     * 编辑地址
     * @throws Throwable
     */
    #[
        Apidoc\Title("编辑地址"),
        Apidoc\Tag("用户地址"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/address/edit"),
        Apidoc\Param(name:"id",type: "int",require: true,desc: "地址ID",mock:"1"),
        Apidoc\Param(name:"receiver_name",type: "string",require: true,desc: "收货人姓名",mock:"张三"),
        Apidoc\Param(name:"receiver_mobile",type: "string",require: true,desc: "收货人手机号",mock:"13800138000"),
        Apidoc\Param(name:"city",type: "array",require: true,desc: "城市选择(城市ID数组,如:[1,2,3])",mock:"[1,2,3]"),
        Apidoc\Param(name:"address",type: "string",require: true,desc: "详细地址",mock:"某某街道123号"),
        Apidoc\Param(name:"postal_code",type: "string",require: false,desc: "邮政编码",mock:"100000"),
        Apidoc\Param(name:"is_default",type: "int",require: false,desc: "是否默认地址:0=否,1=是",default:"0",mock:"0"),
        Apidoc\Returned(name:"id",type: "int",desc: "地址ID"),
    ]
    public function edit(): void
    {
        $userId = $this->auth->id;
        $id = $this->request->param('id/d', 0);
        $data = $this->request->only(['receiver_name', 'receiver_mobile', 'city', 'address', 'postal_code', 'is_default']);

        if ($id <= 0) {
            $this->error('地址ID不能为空');
        }

        try {
            $id = $this->addressService->edit($userId, $id, $data);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('编辑成功', ['id' => $id]);
    }

    /**
     * 删除地址
     * @throws Throwable
     */
    #[
        Apidoc\Title("删除地址"),
        Apidoc\Tag("用户地址"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/address/delete"),
        Apidoc\Param(name:"id",type: "int",require: true,desc: "地址ID",mock:"1"),
    ]
    public function delete(): void
    {
        $userId = $this->auth->id;
        $id = $this->request->param('id/d', 0);

        if ($id <= 0) {
            $this->error('地址ID不能为空');
        }

        try {
            $this->addressService->delete($userId, $id);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('删除成功');
    }

    /**
     * 设置默认地址
     * @throws Throwable
     */
    #[
        Apidoc\Title("设置默认地址"),
        Apidoc\Tag("用户地址"),
        Apidoc\Method("POST"),
        Apidoc\Url("/api/address/setDefault"),
        Apidoc\Param(name:"id",type: "int",require: true,desc: "地址ID",mock:"1"),
    ]
    public function setDefault(): void
    {
        $userId = $this->auth->id;
        $id = $this->request->param('id/d', 0);

        if ($id <= 0) {
            $this->error('地址ID不能为空');
        }

        try {
            $this->addressService->setDefault($userId, $id);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('设置成功');
    }
}
