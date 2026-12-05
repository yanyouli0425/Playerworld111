<?php

use think\migration\Migrator;

/**
 * 扩容用户钻石流水字段：避免 SQLSTATE[22003] numeric out of range。
 */
class VersionMoneyToBigint extends Migrator
{
    public function up(): void
    {
        // user.money：钻石数量（cents整数存储：访问器 money=钻石*100/除100）
        $user = $this->table('user');
        if ($user->hasColumn('money')) {
            $user->changeColumn('money', 'biginteger', [
                'limit' => 20,
                'signed' => false,
                'default' => 0,
                'null' => false,
                'comment' => '钻石数量',
            ])->save();
        }

        // user_money_log：money signed；before/after unsigned（用于保存钻石变动前/后快照）
        $userMoneyLog = $this->table('user_money_log');
        if ($userMoneyLog->hasColumn('money')) {
            $userMoneyLog->changeColumn('money', 'biginteger', [
                'limit' => 20,
                'signed' => true,
                'default' => 0,
                'null' => false,
                'comment' => '变动钻石数量(正数为增加,负数为减少)',
            ])->save();
        }

        if ($userMoneyLog->hasColumn('before')) {
            $userMoneyLog->changeColumn('before', 'biginteger', [
                'limit' => 20,
                'signed' => false,
                'default' => 0,
                'null' => false,
                'comment' => '变动前钻石数量',
            ])->save();
        }

        if ($userMoneyLog->hasColumn('after')) {
            $userMoneyLog->changeColumn('after', 'biginteger', [
                'limit' => 20,
                'signed' => false,
                'default' => 0,
                'null' => false,
                'comment' => '变动后钻石数量',
            ])->save();
        }
    }
}

