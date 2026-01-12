<?php

declare(strict_types=1);

namespace Cping\Pfdjk\Platforms;

use Cping\Pfdjk\Contracts\PlatformInterface;
use Cping\Pfdjk\Signer;

class PddPlatform extends BasePlatform implements PlatformInterface
{
    private string $gatewayUrl = 'https://gw-api.pinduoduo.com/api/router';

    public function __construct(array $config)
    {
        parent::__construct($config);
        if (!empty($config['base_url'])) {
            $this->gatewayUrl = (string)$config['base_url'];
        }
    }

    public function searchGoods(array $params): array
    {
        $error = $this->validateAny($params, ['keyword', 'category_id', 'opt_id', 'goods_id_list', 'goods_id', 'goods_ids'], 'pdd.searchGoods');
        if ($error !== null) {
            return $error;
        }

        $payload = [
            'keyword' => $params['keyword'] ?? null,
            'page' => $params['page'] ?? 1,
            'page_size' => $params['page_size'] ?? 20,
            'sort_type' => $params['sort_type'] ?? null,
            'with_coupon' => $params['with_coupon'] ?? null,
            'cat_id' => $params['category_id'] ?? null,
            'opt_id' => $params['opt_id'] ?? null,
        ];

        $result = $this->call('pdd.ddk.goods.search', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData(
            $payloadData,
            ['page' => $payload['page'], 'page_size' => $payload['page_size']],
            ['goods_list', 'list', 'data'],
            ['total_count', 'total', 'totalCount']
        );

        return $result;
    }

    public function generatePromotionLink(array $params): array
    {
        $payload = [
            'p_id' => $params['pid'] ?? $this->getConfig('pid'),
            'goods_id_list' => $params['goods_id_list'] ?? $this->normalizeIdList($params['goods_id'] ?? $params['goods_ids'] ?? null),
            'custom_parameters' => $params['custom_parameters'] ?? null,
            'generate_short_url' => $params['generate_short_url'] ?? null,
            'generate_we_app' => $params['generate_we_app'] ?? null,
            'multi_group' => $params['multi_group'] ?? null,
            'search_id' => $params['search_id'] ?? null,
        ];

        if ($error = $this->validateRequired($payload, ['p_id', 'goods_id_list'], 'pdd.generatePromotionLink')) {
            return $error;
        }

        $result = $this->call('pdd.ddk.goods.promotion.url.generate', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeLinkData($payloadData);

        return $result;
    }

    public function queryOrders(array $params): array
    {
        $payload = [
            'page_size' => $params['page_size'] ?? 20,
            'page' => $params['page'] ?? 1,
            'start_update_time' => $params['start_time'] ?? $params['start_update_time'] ?? null,
            'end_update_time' => $params['end_time'] ?? $params['end_update_time'] ?? null,
            'order_status' => $params['order_status'] ?? null,
        ];

        if ($error = $this->validateRequired($payload, ['start_update_time', 'end_update_time'], 'pdd.queryOrders')) {
            return $error;
        }

        $result = $this->call('pdd.ddk.order.list.increment.get', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData(
            $payloadData,
            ['page' => $payload['page'], 'page_size' => $payload['page_size']],
            ['order_list', 'list', 'data'],
            ['total_count', 'total', 'totalCount']
        );

        return $result;
    }

    public function generatePid(array $params): array
    {
        $payload = [
            'number' => $params['count'] ?? 1,
            'p_id_name_list' => $params['name_list'] ?? null,
        ];

        $result = $this->call('pdd.ddk.pid.generate', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData($payloadData, [], ['p_id_list', 'pid_list', 'data'], []);

        return $result;
    }

    public function queryCoupons(array $params): array
    {
        $payload = [
            'cat_id' => $params['category_id'] ?? null,
            'page' => $params['page'] ?? 1,
            'page_size' => $params['page_size'] ?? 20,
            'sort_type' => $params['sort_type'] ?? null,
            'range_list' => $params['range_list'] ?? null,
        ];

        if ($error = $this->validateAny($payload, ['cat_id', 'range_list'], 'pdd.queryCoupons')) {
            return $error;
        }

        $result = $this->call('pdd.ddk.coupon.search', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData(
            $payloadData,
            ['page' => $payload['page'], 'page_size' => $payload['page_size']],
            ['coupon_list', 'list', 'data'],
            ['total_count', 'total', 'totalCount']
        );

        return $result;
    }

    public function getGoodsDetail(array $params): array
    {
        $payload = [
            'goods_id_list' => $params['goods_id_list'] ?? $this->normalizeIdList($params['goods_id'] ?? $params['goods_ids'] ?? null),
        ];

        if ($error = $this->validateRequired($payload, ['goods_id_list'], 'pdd.getGoodsDetail')) {
            return $error;
        }

        $result = $this->call('pdd.ddk.goods.detail', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeItemData($payloadData, ['goods_details', 'list', 'data']);

        return $result;
    }

    public function getRecommendList(array $params): array
    {
        $payload = [
            'channel_type' => $params['channel_type'] ?? null,
            'page' => $params['page'] ?? 1,
            'page_size' => $params['page_size'] ?? 20,
            'goods_id_list' => $params['goods_id_list'] ?? null,
        ];

        if ($error = $this->validateAny($payload, ['channel_type', 'goods_id_list'], 'pdd.getRecommendList')) {
            return $error;
        }

        $result = $this->call('pdd.ddk.goods.recommend.get', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData(
            $payloadData,
            ['page' => $payload['page'], 'page_size' => $payload['page_size']],
            ['goods_list', 'list', 'data'],
            ['total_count', 'total', 'totalCount']
        );

        return $result;
    }

    public function getChannelInfo(array $params): array
    {
        $payload = [
            'pid' => $params['pid'] ?? $this->getConfig('pid'),
        ];

        if ($error = $this->validateRequired($payload, ['pid'], 'pdd.getChannelInfo')) {
            return $error;
        }

        $result = $this->call('pdd.ddk.member.authority.query', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData($payloadData, [], ['result', 'list', 'data'], []);

        return $result;
    }

    public function getCategories(array $params): array
    {
        $payload = [
            'parent_opt_id' => $params['parent_id'] ?? 0,
        ];

        $result = $this->call('pdd.goods.opt.get', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData($payloadData, [], ['opt_list', 'list', 'data'], []);

        return $result;
    }

    public function getActivities(array $params): array
    {
        $payload = [
            'p_id' => $params['pid'] ?? $this->getConfig('pid'),
            'offset' => $params['offset'] ?? 0,
            'limit' => $params['page_size'] ?? 50,
            'sort_type' => $params['sort_type'] ?? null,
        ];

        $result = $this->call('pdd.ddk.top.goods.list.query', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData(
            $payloadData,
            ['page_size' => $payload['limit']],
            ['list', 'goods_list', 'data'],
            ['total_count', 'total', 'totalCount']
        );

        return $result;
    }

    public function convertLink(array $params): array
    {
        $payload = [
            'pid' => $params['pid'] ?? $this->getConfig('pid'),
            'source_url' => $params['source_url'] ?? $params['url'] ?? null,
        ];

        if ($error = $this->validateRequired($payload, ['pid', 'source_url'], 'pdd.convertLink')) {
            return $error;
        }

        $result = $this->call('pdd.ddk.goods.zs.unit.url.gen', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeLinkData($payloadData);

        return $result;
    }

    public function generateShortLink(array $params): array
    {
        $params['generate_short_url'] = $params['generate_short_url'] ?? true;
        return $this->generatePromotionLink($params);
    }

    public function generateCommand(array $params): array
    {
        return $this->notSupported('pdd.generateCommand');
    }

    public function generateQrCode(array $params): array
    {
        $payload = [
            'p_id' => $params['pid'] ?? $this->getConfig('pid'),
            'goods_id_list' => $params['goods_id_list'] ?? $this->normalizeIdList($params['goods_id'] ?? $params['goods_ids'] ?? null),
            'custom_parameters' => $params['custom_parameters'] ?? null,
            'zs_duo_id' => $params['zs_duo_id'] ?? null,
        ];

        if ($error = $this->validateRequired($payload, ['p_id', 'goods_id_list'], 'pdd.generateQrCode')) {
            return $error;
        }

        $result = $this->call('pdd.ddk.weapp.qrcode.url.gen', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeLinkData($payloadData);

        return $result;
    }

    public function queryRefundOrders(array $params): array
    {
        return $this->notSupported('pdd.queryRefundOrders');
    }

    public function queryOrderSettlements(array $params): array
    {
        return $this->queryOrders($params);
    }

    private function call(string $type, array $payload, array $originalParams): array
    {
        if (!empty($originalParams['raw_method'])) {
            $type = (string)$originalParams['raw_method'];
            $payload = (array)($originalParams['raw_params'] ?? []);
        }

        $clientId = $this->requireConfig('client_id');
        $secret = $this->requireConfig('client_secret');

        $params = array_merge($payload, [
            'type' => $type,
            'client_id' => $clientId,
            'timestamp' => time(),
            'data_type' => 'JSON',
        ]);

        $accessToken = $originalParams['access_token'] ?? $this->getConfig('access_token');
        if (!empty($accessToken)) {
            $params['access_token'] = $accessToken;
        }

        $params = $this->stringifyArrays($params);
        $params['sign'] = Signer::md5Sign($params, $secret, false);

        $raw = $this->http->postForm($this->gatewayUrl, $params, (int)$this->getConfig('timeout', 30));
        $decoded = $this->decodeJson($raw);

        if (isset($decoded['error_response'])) {
            $error = (array)$decoded['error_response'];
            return $this->failure($decoded, (int)($error['error_code'] ?? 0), (string)($error['error_msg'] ?? 'API error'));
        }

        return $this->success($decoded, $decoded);
    }

    private function normalizeIdList($value)
    {
        if ($value === null) {
            return null;
        }
        if (is_array($value)) {
            return $value;
        }

        return [$value];
    }

    private function stringifyArrays(array $params): array
    {
        foreach ($params as $key => $value) {
            if (is_array($value)) {
                $params[$key] = json_encode($value, JSON_UNESCAPED_UNICODE);
            }
        }

        return $params;
    }

    private function extractPayload(array $raw): array
    {
        foreach ($raw as $key => $value) {
            if (is_string($key) && substr($key, -9) === '_response' && is_array($value)) {
                return $value;
            }
        }

        return $raw;
    }
}
