<?php

require __DIR__ . '/../vendor/autoload.php';

use Cping\Pfdjk\Client;

$client = new Client([
    'pdd' => [
        'client_id' => 'your-client-id',
        'client_secret' => 'your-client-secret',
        'pid' => 'your-pid',
    ],
]);

$result = $client->pdd()->generatePromotionLink([
    'goods_id_list' => [1234567890],
    'generate_short_url' => true,
]);

var_dump($result);
