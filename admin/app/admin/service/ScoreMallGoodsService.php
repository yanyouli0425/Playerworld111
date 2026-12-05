<?php

namespace app\admin\service;

use app\admin\model\scoreMall\Goods;
use app\admin\model\scoreMall\GoodsSpec;
use app\admin\model\scoreMall\GoodsSpecValue;
use app\admin\model\scoreMall\GoodsSku;
use think\facade\Db;

/**
 * 积分商城商品服务类
 */
class ScoreMallGoodsService
{
    /**
     * 创建商品（包含规格和SKU）
     * @param array $data
     * @return Goods|false
     */
    public function createGoods(array $data)
    {
        $specs = $data['specs'] ?? [];
        $skus = $data['skus'] ?? [];
        
        // 确保 specs 和 skus 是数组类型
        if (!is_array($specs)) {
            $specs = [];
        }
        if (!is_array($skus)) {
            $skus = [];
        }

        // 移除规格和SKU数据，避免保存到商品表
        unset($data['specs'], $data['skus']);

        Db::startTrans();
        try {
            // 创建商品
            $goods = Goods::create($data);
            
            // 保存规格和SKU
            $specIdMap = [];
            if (!empty($specs) && is_array($specs)) {
                $result = $this->saveSpecs($goods->id, $specs);
                $specIdMap = is_array($result) ? $result : [];
            }
            $this->saveSkus($goods->id, $skus, $specIdMap);
            
            Db::commit();
            return $goods;
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 更新商品（包含规格和SKU）
     * @param int $id
     * @param array $data
     * @return Goods|false
     */
    public function updateGoods(int $id, array $data)
    {
        $specs = $data['specs'] ?? [];
        $skus = $data['skus'] ?? [];
        
        // 确保 specs 和 skus 是数组类型
        if (!is_array($specs)) {
            $specs = [];
        }
        if (!is_array($skus)) {
            $skus = [];
        }
        
        // 移除规格和SKU数据
        unset($data['specs'], $data['skus']);

        $goods = Goods::find($id);
        if (!$goods) {
            return false;
        }

        Db::startTrans();
        try {
            // 更新商品
            $goods->save($data);
            
            // 先删除旧的规格、规格值（必须在保存新规格之前删除）
            // 先获取要删除的规格ID
            $oldSpecIds = GoodsSpec::where('goods_id', $id)->column('id');
            // 删除规格值（通过规格ID）
            if (!empty($oldSpecIds)) {
                GoodsSpecValue::where('spec_id', 'in', $oldSpecIds)->delete();
            }
            // 删除规格属性
            GoodsSpec::where('goods_id', $id)->delete();
            
            // 删除所有旧的SKU（因为规格已删除，旧的SKU也需要删除）
            GoodsSku::where('goods_id', $id)->delete();
            
            // 保存新的规格，获取规格ID映射
            $specIdMap = [];
            if (!empty($specs) && is_array($specs)) {
                $result = $this->saveSpecs($goods->id, $specs);
                $specIdMap = is_array($result) ? $result : [];
            }
            
            // 保存新的SKU
            $this->saveSkus($goods->id, $skus, $specIdMap, false);
            
            Db::commit();
            return $goods;
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 保存规格属性
     * @param int $goodsId
     * @param array $specs
     * @return array 返回规格ID映射数组，格式：['临时ID' => '数据库ID']
     */
    protected function saveSpecs(int $goodsId, array $specs): array
    {
        $specIdMap = [];
        
        foreach ($specs as $index => $spec) {
            if (empty($spec['name']) || empty($spec['values']) || !is_array($spec['values'])) {
                continue;
            }

            // 创建规格属性
            $specModel = GoodsSpec::create([
                'goods_id' => $goodsId,
                'name' => trim($spec['name']),
                'label' => !empty($spec['label']) ? trim($spec['label']) : trim($spec['name']),
                'weigh' => $index + 1,
            ]);

            // 记录规格ID映射（如果前端传了临时ID）
            $tempSpecId = $spec['id'] ?? null;
            if ($tempSpecId) {
                $specIdMap[$tempSpecId] = $specModel->id;
            }

            // 保存规格值
            $valueIdMap = [];
            foreach ($spec['values'] as $valueIndex => $value) {
                if (empty($value['name'])) {
                    continue;
                }

                $valueModel = GoodsSpecValue::create([
                    'spec_id' => $specModel->id,
                    'name' => trim($value['name']),
                    'weigh' => $valueIndex + 1,
                ]);

                // 记录规格值ID映射（如果前端传了临时ID）
                $tempValueId = $value['id'] ?? null;
                if ($tempValueId) {
                    $valueIdMap[$tempValueId] = $valueModel->id;
                }
            }

            // 将规格值ID映射也加入到规格ID映射中
            if (!empty($valueIdMap)) {
                $specIdMap['values_' . $specModel->id] = $valueIdMap;
            }
        }
        
        return $specIdMap;
    }

    /**
     * 保存SKU
     * @param int $goodsId
     * @param array $skus
     * @param array $specIdMap 规格ID映射
     * @param bool $isUpdate 是否为更新操作
     * @return void
     */
    protected function saveSkus(int $goodsId, array $skus, array $specIdMap = [], bool $isUpdate = false): void
    {
        foreach ($skus as $sku) {
            if (empty($sku['spec_values'])) {
                continue;
            }

            // 更新规格值ID（如果前端传的是临时ID，需要映射为实际ID）
            $specValues = [];
            $valueIds = [];
            foreach ($sku['spec_values'] as $sv) {
                // 将字符串ID转换为整数（处理字符串 "0" 的情况）
                $tempSpecId = (int)($sv['spec_id'] ?? 0);
                $tempValueId = (int)($sv['value_id'] ?? 0);
                
                // 映射临时规格ID到实际规格ID
                $specId = $tempSpecId;
                if ($tempSpecId > 0 && isset($specIdMap[$tempSpecId])) {
                    $specId = (int)$specIdMap[$tempSpecId];
                } elseif ($tempSpecId == 0) {
                    // 如果临时ID是0，说明是新增的规格，需要通过名称查找实际ID
                    $specName = $sv['spec_name'] ?? '';
                    if ($specName) {
                        $specModel = GoodsSpec::where('goods_id', $goodsId)
                            ->where('name', $specName)
                            ->find();
                        if ($specModel) {
                            $specId = $specModel->id;
                        }
                    }
                }
                
                // 映射临时规格值ID到实际规格值ID
                $valueId = $tempValueId;
                if ($specId > 0) {
                    // 先尝试通过映射表查找
                    if ($tempValueId > 0 && isset($specIdMap['values_' . $specId])) {
                        $valueIdMap = $specIdMap['values_' . $specId];
                        if (is_array($valueIdMap) && isset($valueIdMap[$tempValueId])) {
                            $valueId = (int)$valueIdMap[$tempValueId];
                        }
                    } elseif ($tempValueId == 0) {
                        // 如果临时ID是0，说明是新增的规格值，需要通过名称查找实际ID
                        $valueName = $sv['value_name'] ?? '';
                        if ($valueName && $specId > 0) {
                            $valueModel = GoodsSpecValue::where('spec_id', $specId)
                                ->where('name', $valueName)
                                ->find();
                            if ($valueModel) {
                                $valueId = $valueModel->id;
                            }
                        }
                    }
                }
                
                $specValues[] = [
                    'spec_id' => $specId,
                    'spec_name' => $sv['spec_name'] ?? '',
                    'value_id' => $valueId,
                    'value_name' => $sv['value_name'] ?? '',
                ];
                // 收集规格值ID用于生成唯一编码
                if ($specId > 0 && $valueId > 0) {
                    $valueIds[] = $specId . '_' . $valueId;
                }
            }

            // 生成SKU唯一编码：G{goods_id}_{spec_id}_{value_id}_...
            sort($valueIds); // 排序确保相同规格组合生成相同编码
            $skuCode = 'G' . $goodsId . '_' . implode('_', $valueIds);
            if (empty($valueIds)) {
                // 如果没有规格值，使用商品ID、微秒时间戳和随机数确保唯一性
                $skuCode = 'G' . $goodsId . '_N' . (int)(microtime(true) * 10000) . '_' . mt_rand(1000, 9999);
            }

            // 如果是更新操作，检查是否存在相同sku_code的SKU
            if ($isUpdate) {
                $existingSku = GoodsSku::where('sku_code', $skuCode)
                    ->where('goods_id', $goodsId)
                    ->find();
                if ($existingSku) {
                    // 更新现有SKU
                    $existingSku->spec_values = json_encode($specValues, JSON_UNESCAPED_UNICODE);
                    $existingSku->price = $sku['price'] ?? 0;
                    $existingSku->stock = $sku['stock'] ?? 0;
                    $existingSku->save();
                    continue;
                }
            }

            // 检查sku_code是否已存在（防止并发冲突）
            $maxRetries = 10;
            $retryCount = 0;
            $originalSkuCode = $skuCode;
            while ($retryCount < $maxRetries) {
                $existingSku = GoodsSku::where('sku_code', $skuCode)->find();
                if (!$existingSku) {
                    break; // 编码唯一，可以创建
                }
                // 如果编码已存在，追加随机数重新生成
                $skuCode = $originalSkuCode . '_' . mt_rand(10000, 99999);
                $retryCount++;
            }

            // 创建新SKU
            GoodsSku::create([
                'goods_id' => $goodsId,
                'sku_code' => $skuCode,
                'spec_values' => json_encode($specValues, JSON_UNESCAPED_UNICODE),
                'price' => $sku['price'] ?? 0,
                'stock' => $sku['stock'] ?? 0,
            ]);
        }
    }

    /**
     * 获取商品详情（包含规格和SKU）
     * @param int $id
     * @return array|null
     */
    public function getGoodsDetail(int $id): ?array
    {
        $goods = Goods::with(['specs.values', 'skus'])->find($id);
        if (!$goods) {
            return null;
        }

        $data = $goods->toArray();
        
        // 格式化规格数据
        $specs = [];
        foreach ($goods->specs as $spec) {
            $specs[] = [
                'id' => $spec->id,
                'name' => $spec->name,
                'label' => $spec->label,
                'values' => $spec->values->map(function ($value) {
                    return [
                        'id' => $value->id,
                        'name' => $value->name,
                    ];
                })->toArray(),
            ];
        }
        $data['specs'] = $specs;

        // 格式化SKU数据
        $skus = [];
        foreach ($goods->skus as $sku) {
            $skus[] = [
                'id' => $sku->id,
                'sku_code' => $sku->sku_code ?? '',
                'spec_values' => json_decode($sku->spec_values, true),
                'price' => (float)$sku->price,
                'stock' => (int)$sku->stock,
            ];
        }
        $data['skus'] = $skus;

        return $data;
    }
}
