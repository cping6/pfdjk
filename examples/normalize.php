<?php

require __DIR__ . '/../vendor/autoload.php';

use Cping\Pfdjk\Client;

$client = new Client([
    'jd' => [
        'app_key' => 'your-app-key',
        'app_secret' => 'your-app-secret',
        'site_id' => 'your-site-id',
    ],
]);

$result = $client->jd()->searchGoods([
    'keyword' => 'laptop',
    'page' => 1,
    'page_size' => 10,
]);

print_r($result['data']);
