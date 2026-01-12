<?php

declare(strict_types=1);

namespace Cping\Pfdjk\Platforms;

use Cping\Pfdjk\Contracts\PlatformInterface;
use Cping\Pfdjk\Signer;

class VipPlatform extends BasePlatform implements PlatformInterface
{
    private string $gatewayUrl = 'https://gw.vipapis.com/';

    public function __construct(array $config)
    {
        parent::__construct($config);
        if (!empty($config['base_url'])) {
            $this->gatewayUrl = (string)$config['base_url'];
        }
    }

    public function searchGoods(array $params): array
    {
        $error = $this->validateRequired($params, ['keyword'], 'vip.searchGoods');
        if ($error !== null) {
            return $error;
        }

        $request = [
            'keyword' => $params['keyword'] ?? null,
            'fieldName' => $params['field_name'] ?? null,
            'order' => $params['order'] ?? null,
            'page' => $params['page'] ?? 1,
            'pageSize' => $params['page_size'] ?? 20,
            'requestId' => $params['request_id'] ?? null,
            'priceStart' => $params['price_start'] ?? null,
            'priceEnd' => $params['price_end'] ?? null,
        ];

        $result = $this->call('com.vip.adp.api.open.service.UnionGoodsService', 'query', ['request' => $request], $params);
        if (!$result['success']) {
            return $result;
        }

        $payload = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData(
            $payload,
            ['page' => $request['page'], 'page_size' => $request['pageSize']],
            ['list', 'data', 'goodsInfoList'],
            ['total', 'totalCount', 'total_count']
        );

        return $result;
    }

    public function generatePromotionLink(array $params): array
    {
        $goodsIds = $params['goods_id_list'] ?? $this->normalizeIdList($params['goods_id'] ?? $params['goods_ids'] ?? null);
        $payload = [
            'goodsIdList' => $goodsIds,
            'chanTag' => $params['channel_tag'] ?? null,
            'requestId' => $params['request_id'] ?? null,
        ];

        if ($error = $this->validateRequired($payload, ['goodsIdList'], 'vip.generatePromotionLink')) {
            return $error;
        }

        $result = $this->call('com.vip.adp.api.open.service.UnionUrlService', 'genByGoodsId', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeLinkData($payloadData);

        return $result;
    }

    public function queryOrders(array $params): array
    {
        $request = [
            'status' => $params['order_status'] ?? null,
            'orderTimeStart' => $params['start_time'] ?? null,
            'orderTimeEnd' => $params['end_time'] ?? null,
            'page' => $params['page'] ?? 1,
            'pageSize' => $params['page_size'] ?? 20,
            'requestId' => $params['request_id'] ?? null,
            'updateTimeStart' => $params['update_start_time'] ?? null,
            'updateTimeEnd' => $params['update_end_time'] ?? null,
            'orderSnList' => $params['order_sn_list'] ?? null,
        ];

        if ($error = $this->validateRequired($request, ['orderTimeStart', 'orderTimeEnd'], 'vip.queryOrders')) {
            return $error;
        }

        $result = $this->call('com.vip.adp.api.open.service.UnionOrderService', 'orderList', ['queryModel' => $request], $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData(
            $payloadData,
            ['page' => $request['page'], 'page_size' => $request['pageSize']],
            ['list', 'data', 'orderList'],
            ['total', 'totalCount', 'total_count']
        );

        return $result;
    }

    public function generatePid(array $params): array
    {
        $payload = [
            'pidNameList' => $params['name_list'] ?? $params['pid_name_list'] ?? null,
            'requestId' => $params['request_id'] ?? null,
        ];

        if ($error = $this->validateRequired($payload, ['pidNameList'], 'vip.generatePid')) {
            return $error;
        }

        $result = $this->call('com.vip.adp.api.open.service.UnionPidService', 'genPid', ['pidGenRequest' => $payload], $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData($payloadData, [], ['pidList', 'list', 'data'], []);

        return $result;
    }

    public function queryCoupons(array $params): array
    {
        $error = $this->validateRequired($params, ['keyword'], 'vip.queryCoupons');
        if ($error !== null) {
            return $error;
        }

        $request = [
            'keyword' => $params['keyword'] ?? null,
            'page' => $params['page'] ?? 1,
            'pageSize' => $params['page_size'] ?? 20,
            'requestId' => $params['request_id'] ?? null,
        ];

        $result = $this->call('com.vip.adp.api.open.service.UnionGoodsService', 'query', ['request' => $request], $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData(
            $payloadData,
            ['page' => $request['page'], 'page_size' => $request['pageSize']],
            ['list', 'data', 'goodsInfoList'],
            ['total', 'totalCount', 'total_count']
        );

        return $result;
    }

    public function getGoodsDetail(array $params): array
    {
        $goodsIds = $params['goods_id_list'] ?? $this->normalizeIdList($params['goods_id'] ?? $params['goods_ids'] ?? null);
        $payload = [
            'goodsIdList' => $goodsIds,
            'requestId' => $params['request_id'] ?? null,
        ];

        if ($error = $this->validateRequired($payload, ['goodsIdList'], 'vip.getGoodsDetail')) {
            return $error;
        }

        $result = $this->call('com.vip.adp.api.open.service.UnionGoodsService', 'getByGoodsIds', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeItemData($payloadData, ['goodsInfoList', 'list', 'data']);

        return $result;
    }

    public function getRecommendList(array $params): array
    {
        $request = [
            'channelType' => $params['channel_type'] ?? null,
            'page' => $params['page'] ?? 1,
            'pageSize' => $params['page_size'] ?? 20,
            'requestId' => $params['request_id'] ?? null,
            'fieldName' => $params['field_name'] ?? null,
            'order' => $params['order'] ?? null,
            'jxCode' => $params['jx_code'] ?? null,
        ];

        if ($error = $this->validateRequired($request, ['channelType'], 'vip.getRecommendList')) {
            return $error;
        }

        $result = $this->call('com.vip.adp.api.open.service.UnionGoodsService', 'goodsList', ['request' => $request], $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData(
            $payloadData,
            ['page' => $request['page'], 'page_size' => $request['pageSize']],
            ['list', 'data', 'goodsInfoList'],
            ['total', 'totalCount', 'total_count']
        );

        return $result;
    }

    public function getChannelInfo(array $params): array
    {
        $payload = [
            'pidList' => $params['pid_list'] ?? null,
            'requestId' => $params['request_id'] ?? null,
        ];

        if ($error = $this->validateRequired($payload, ['pidList'], 'vip.getChannelInfo')) {
            return $error;
        }

        $result = $this->call('com.vip.adp.api.open.service.UnionPidService', 'queryPid', ['pidQueryRequest' => $payload], $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData($payloadData, [], ['pidList', 'list', 'data'], []);

        return $result;
    }

    public function getCategories(array $params): array
    {
        return $this->notSupported('vip.getCategories');
    }

    public function getActivities(array $params): array
    {
        return $this->notSupported('vip.getActivities');
    }

    public function convertLink(array $params): array
    {
        $urls = $params['url_list'] ?? $params['urls'] ?? null;
        if (is_string($urls)) {
            $urls = [$urls];
        }

        $payload = [
            'urlList' => $urls,
            'chanTag' => $params['channel_tag'] ?? null,
            'requestId' => $params['request_id'] ?? null,
        ];

        if ($error = $this->validateRequired($payload, ['urlList'], 'vip.convertLink')) {
            return $error;
        }

        $result = $this->call('com.vip.adp.api.open.service.UnionUrlService', 'genByVIPUrl', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeLinkData($payloadData);

        return $result;
    }

    public function generateShortLink(array $params): array
    {
        return $this->convertLink($params);
    }

    public function generateCommand(array $params): array
    {
        return $this->notSupported('vip.generateCommand');
    }

    public function generateQrCode(array $params): array
    {
        return $this->notSupported('vip.generateQrCode');
    }

    public function queryRefundOrders(array $params): array
    {
        $request = [
            'searchType' => $params['search_type'] ?? null,
            'searchTimeStart' => $params['start_time'] ?? null,
            'searchTimeEnd' => $params['end_time'] ?? null,
            'orderSns' => $params['order_sn_list'] ?? null,
            'page' => $params['page'] ?? 1,
            'pageSize' => $params['page_size'] ?? 20,
            'requestId' => $params['request_id'] ?? null,
        ];

        if ($error = $this->validateRequired($request, ['searchTimeStart', 'searchTimeEnd'], 'vip.queryRefundOrders')) {
            return $error;
        }

        $result = $this->call('com.vip.adp.api.open.service.UnionOrderService', 'refundOrderList', ['request' => $request], $params);
        if (!$result['success']) {
            return $result;
        }

        $payloadData = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData(
            $payloadData,
            ['page' => $request['page'], 'page_size' => $request['pageSize']],
            ['list', 'data', 'orderList'],
            ['total', 'totalCount', 'total_count']
        );

        return $result;
    }

    public function queryOrderSettlements(array $params): array
    {
        return $this->queryOrders($params);
    }

    private function call(string $service, string $method, array $payload, array $originalParams): array
    {
        if (!empty($originalParams['raw_service']) && !empty($originalParams['raw_method'])) {
            $service = (string)$originalParams['raw_service'];
            $method = (string)$originalParams['raw_method'];
            $payload = (array)($originalParams['raw_params'] ?? []);
        }

        $appKey = $this->requireConfig('app_key');
        $appSecret = $this->requireConfig('app_secret');

        $format = $this->getConfig('format', 'JSON');
        $version = $this->getConfig('version', '1.0.0');
        $timestamp = (string)time();
        $language = $originalParams['language'] ?? $this->getConfig('language');
        $accessToken = $originalParams['access_token'] ?? $this->getConfig('access_token');

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            throw new \Cping\Pfdjk\ApiException('Failed to encode JSON payload');
        }

        $signString = '';
        if (!empty($accessToken)) {
            $signString .= 'accessToken' . $accessToken;
        }
        $signString .= 'appKey' . $appKey;
        $signString .= 'format' . $format;
        if (!empty($language)) {
            $signString .= 'language' . $language;
        }
        $signString .= 'method' . $method;
        $signString .= 'service' . $service;
        $signString .= 'timestamp' . $timestamp;
        $signString .= 'version' . $version;
        $signString .= $body;

        $sign = Signer::hmacMd5($signString, $appSecret);

        $query = [
            'appKey' => $appKey,
            'format' => $format,
            'method' => $method,
            'service' => $service,
            'timestamp' => $timestamp,
            'version' => $version,
            'sign' => $sign,
        ];

        if (!empty($accessToken)) {
            $query['accessToken'] = $accessToken;
        }
        if (!empty($language)) {
            $query['language'] = $language;
        }

        $url = $this->gatewayUrl . '?' . http_build_query($query, '', '&');
        $raw = $this->http->postJson($url, $body, (int)$this->getConfig('timeout', 30));
        $decoded = $this->decodeJson($raw);

        if (isset($decoded['returnCode']) && (string)$decoded['returnCode'] !== '0') {
            return $this->failure($decoded, (int)($decoded['returnCode'] ?? 0), (string)($decoded['returnMessage'] ?? 'API error'));
        }

        return $this->success($decoded, $decoded['result'] ?? $decoded);
    }

    private function extractPayload(array $raw): array
    {
        if (isset($raw['result']) && is_array($raw['result'])) {
            return $raw['result'];
        }

        return $raw;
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
}
