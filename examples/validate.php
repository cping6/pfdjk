<?php

require __DIR__ . '/../vendor/autoload.php';

use Cping\Pfdjk\Client;

$client = new Client([
    'taobao' => [
        'app_key' => 'your-app-key',
        'app_secret' => 'your-app-secret',
        'adzone_id' => 'your-adzone-id',
        'site_id' => 'your-site-id',
    ],
]);

$result = $client->taobao()->generatePromotionLink([
    // goods_id is required, this should return a validation error
    'coupon_url' => 'https://uland.taobao.com/coupon/edetail?e=xxx',
]);

var_dump($result);
