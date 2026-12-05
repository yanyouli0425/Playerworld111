<?php
return [
    \app\common\middleware\AllowCrossDomain::class,
    \app\common\middleware\MerchantLog::class,
    \think\middleware\LoadLangPack::class,
];
