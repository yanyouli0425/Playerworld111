<?php

namespace app\api\controller;

use think\facade\Db;
use hg\apidoc\annotation as Apidoc;
use app\common\controller\Frontend;

#[Apidoc\Title("测试")]
class Index extends Frontend
{
    /** 娱乐陪等级: 普通、明星级 */
    private const ENTERTAINMENT_LEVELS = [
        ['level_code' => 'normal', 'level_name' => '普通', 'weigh' => 2],
        ['level_code' => 'star', 'level_name' => '明星级', 'weigh' => 1],
    ];

    /** 技术陪等级: 一级、二级、三级、明星级 */
    private const TECHNICAL_LEVELS = [
        ['level_code' => 'level1', 'level_name' => '一级', 'weigh' => 4],
        ['level_code' => 'level2', 'level_name' => '二级', 'weigh' => 3],
        ['level_code' => 'level3', 'level_name' => '三级', 'weigh' => 2],
        ['level_code' => 'star', 'level_name' => '明星级', 'weigh' => 1],
    ];
    protected array $noNeedLogin = ['index'];

    public function initialize(): void
    {
        parent::initialize();
    }

    /**
     * 测试
     */
    #[
        Apidoc\Title("测试"),
        Apidoc\Tag("用户收益"),
        Apidoc\Method("GET"),
        Apidoc\Url("/api/index/index"),
    ]
    public function index(): void
    {
        $now = time();

        // 1. 确保陪玩类型表有 娱乐陪、技术陪 (按 name 匹配,不存在则插入)
        $names = ['娱乐陪', '技术陪'];
        foreach ($names as $name) {
            $exist = Db::name('site_accompany_type')->where('name', $name)->value('id');
            if (!$exist) {
                Db::name('site_accompany_type')->insert([
                    'name'       => $name,
                    'status'     => 'enable',
                    'weigh'      => 0,
                    'create_time' => $now,
                    'update_time' => $now,
                ]);
            }
        }

        // 2. 为每个已存在的游戏创建 娱乐陪/技术陪 类型及等级（游戏表已无 min_price/max_price/form_config，使用默认值）
        $games = Db::name('site_game')->field('id')->select();
        $minPrice = 0.0;
        $maxPrice = 0.0;
        $formConfig = [];
        foreach ($games as $game) {
            $gameId = (int)$game['id'];

            foreach (['entertainment' => self::ENTERTAINMENT_LEVELS, 'technical' => self::TECHNICAL_LEVELS] as $typeKind => $levels) {
                $typeExist = Db::name('site_game_accompany_type')->where('game_id', $gameId)->where('type_kind', $typeKind)->value('id');
                if ($typeExist) {
                    continue;
                }
                Db::name('site_game_accompany_type')->insert([
                    'game_id'     => $gameId,
                    'type_kind'   => $typeKind,
                    'form_config' => $formConfig ? json_encode($formConfig) : null,
                    'weigh'       => $typeKind === 'entertainment' ? 2 : 1,
                    'status'      => 'enable',
                    'create_time' => $now,
                    'update_time' => $now,
                ]);
                $typeId = (int)Db::name('site_game_accompany_type')->getLastInsID();
                foreach ($levels as $idx => $level) {
                    Db::name('site_game_accompany_level')->insert([
                        'game_accompany_type_id' => $typeId,
                        'level_code'             => $level['level_code'],
                        'level_name'             => $level['level_name'],
                        'min_price'              => $minPrice,
                        'max_price'              => $maxPrice,
                        'weigh'                  => $level['weigh'],
                        'create_time'            => $now,
                        'update_time'            => $now,
                    ]);
                }
            }
        }
        $this->success('', [
            'name' => 'BuildAdmin',
        ]);
    }
}