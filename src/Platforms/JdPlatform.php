<?php

declare(strict_types=1);

namespace Cping\Pfdjk\Platforms;

use Cping\Pfdjk\Contracts\PlatformInterface;
use Cping\Pfdjk\Signer;

class JdPlatform extends BasePlatform implements PlatformInterface
{
    private string $gatewayUrl = 'https://router.jd.com/api';

    public function __construct(array $config)
    {
        parent::__construct($config);
        if (!empty($config['base_url'])) {
            $this->gatewayUrl = (string)$config['base_url'];
        }
    }

    public function searchGoods(array $params): array
    {
        $error = $this->validateAny($params, ['keyword', 'goods_id', 'goods_ids', 'cid1', 'cid2', 'cid3'], 'jd.searchGoods');
        if ($error !== null) {
            return $error;
        }

        $req = [
            'keyword' => $params['keyword'] ?? null,
            'pageIndex' => $params['page'] ?? 1,
            'pageSize' => $params['page_size'] ?? 20,
            'sortName' => $params['sort_name'] ?? null,
            'sort' => $params['sort'] ?? null,
            'cid1' => $params['cid1'] ?? null,
            'cid2' => $params['cid2'] ?? null,
            'cid3' => $params['cid3'] ?? null,
            'hasCoupon' => $params['with_coupon'] ?? null,
        ];

        $result = $this->call('jd.union.open.goods.query', ['goodsReqDTO' => $req], $params);
        if (!$result['success']) {
            return $result;
        }

        $payload = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData(
            $payload,
            ['page' => $req['pageIndex'], 'page_size' => $req['pageSize']],
            ['data', 'list', 'skuList'],
            ['total', 'totalCount', 'total_count']
        );

        return $result;
    }

    public function generatePromotionLink(array $params): array
    {
        $req = [
            'materialId' => $params['goods_url'] ?? $params['material_id'] ?? null,
            'siteId' => $params['site_id'] ?? $this->getConfig('site_id'),
            'positionId' => $params['pid'] ?? $params['position_id'] ?? $this->getConfig('position_id'),
            'subUnionId' => $params['sub_union_id'] ?? null,
            'couponUrl' => $params['coupon_url'] ?? null,
            'chainType' => $params['chain_type'] ?? null,
            'giftCouponKey' => $params['gift_coupon_key'] ?? null,
        ];

        $check = $params;
        $check['material_id'] = $req['materialId'];
        $check['site_id'] = $req['siteId'];
        if ($error = $this->validateRequired($check, ['material_id', 'site_id'], 'jd.generatePromotionLink')) {
            return $error;
        }

        $result = $this->call('jd.union.open.promotion.common.get', ['promotionCodeReq' => $req], $params);
        if (!$result['success']) {
            return $result;
        }

        $payload = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeLinkData($payload);

        return $result;
    }

    public function queryOrders(array $params): array
    {
        $req = [
            'orderTimeType' => $params['order_time_type'] ?? 1,
            'pageIndex' => $params['page'] ?? 1,
            'pageSize' => $params['page_size'] ?? 20,
            'type' => $params['order_status'] ?? null,
            'startTime' => $params['start_time'] ?? null,
            'endTime' => $params['end_time'] ?? null,
        ];

        if ($error = $this->validateRequired($req, ['startTime', 'endTime'], 'jd.queryOrders')) {
            return $error;
        }

        $result = $this->call('jd.union.open.order.query', ['orderReq' => $req], $params);
        if (!$result['success']) {
            return $result;
        }

        $payload = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData(
            $payload,
            ['page' => $req['pageIndex'], 'page_size' => $req['pageSize']],
            ['data', 'list', 'orderList'],
            ['total', 'totalCount', 'total_count']
        );

        return $result;
    }

    public function generatePid(array $params): array
    {
        $req = [
            'unionId' => $params['union_id'] ?? null,
            'key' => $params['key'] ?? null,
            'type' => $params['type'] ?? 4,
            'unionType' => $params['union_type'] ?? null,
            'siteId' => $params['site_id'] ?? $this->getConfig('site_id'),
        ];

        if ($error = $this->validateRequired($req, ['siteId'], 'jd.generatePid')) {
            return $error;
        }

        $result = $this->call('jd.union.open.position.create', ['positionReq' => $req], $params);
        if (!$result['success']) {
            return $result;
        }

        $payload = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData($payload, [], ['positionIdList', 'data', 'list'], []);

        return $result;
    }

    public function queryCoupons(array $params): array
    {
        $req = [
            'categoryId' => $params['category_id'] ?? null,
            'pageIndex' => $params['page'] ?? 1,
            'pageSize' => $params['page_size'] ?? 20,
            'skuId' => $params['goods_id'] ?? null,
            'keyword' => $params['keyword'] ?? null,
        ];

        if ($error = $this->validateAny($req, ['categoryId', 'skuId', 'keyword'], 'jd.queryCoupons')) {
            return $error;
        }

        $result = $this->call('jd.union.open.coupon.query', ['couponReq' => $req], $params);
        if (!$result['success']) {
            return $result;
        }

        $payload = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData(
            $payload,
            ['page' => $req['pageIndex'], 'page_size' => $req['pageSize']],
            ['data', 'list', 'couponList'],
            ['total', 'totalCount', 'total_count']
        );

        return $result;
    }

    public function getGoodsDetail(array $params): array
    {
        $goodsIds = $params['goods_id'] ?? $params['goods_ids'] ?? null;
        if (is_array($goodsIds)) {
            $goodsIds = implode(',', $goodsIds);
        }

        if ($error = $this->validateRequired(['goods_ids' => $goodsIds], ['goods_ids'], 'jd.getGoodsDetail')) {
            return $error;
        }

        $result = $this->call('jd.union.open.goods.promotiongoodsinfo.query', ['skuIds' => $goodsIds], $params);
        if (!$result['success']) {
            return $result;
        }

        $payload = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeItemData($payload, ['data', 'skuList', 'list']);

        return $result;
    }

    public function getRecommendList(array $params): array
    {
        $req = [
            'eliteId' => $params['channel_id'] ?? 1,
            'pageIndex' => $params['page'] ?? 1,
            'pageSize' => $params['page_size'] ?? 20,
        ];

        $result = $this->call('jd.union.open.goods.jingfen.query', ['goodsReq' => $req], $params);
        if (!$result['success']) {
            return $result;
        }

        $payload = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData(
            $payload,
            ['page' => $req['pageIndex'], 'page_size' => $req['pageSize']],
            ['data', 'list', 'goodsList'],
            ['total', 'totalCount', 'total_count']
        );

        return $result;
    }

    public function getChannelInfo(array $params): array
    {
        $req = [
            'unionId' => $params['union_id'] ?? null,
            'key' => $params['key'] ?? null,
            'pageIndex' => $params['page'] ?? 1,
            'pageSize' => $params['page_size'] ?? 20,
            'type' => $params['type'] ?? null,
        ];

        if ($error = $this->validateAny($req, ['unionId', 'key'], 'jd.getChannelInfo')) {
            return $error;
        }

        $result = $this->call('jd.union.open.position.query', ['positionReq' => $req], $params);
        if (!$result['success']) {
            return $result;
        }

        $payload = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData(
            $payload,
            ['page' => $req['pageIndex'], 'page_size' => $req['pageSize']],
            ['data', 'list', 'positionList'],
            ['total', 'totalCount', 'total_count']
        );

        return $result;
    }

    public function getCategories(array $params): array
    {
        $req = [
            'parentId' => $params['parent_id'] ?? null,
            'grade' => $params['grade'] ?? null,
        ];

        $result = $this->call('jd.union.open.category.goods.get', ['req' => $req], $params);
        if (!$result['success']) {
            return $result;
        }

        $payload = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData($payload, [], ['data', 'list', 'categoryList'], []);

        return $result;
    }

    public function getActivities(array $params): array
    {
        $req = [
            'eliteId' => $params['channel_id'] ?? 1,
            'pageIndex' => $params['page'] ?? 1,
            'pageSize' => $params['page_size'] ?? 20,
        ];

        $result = $this->call('jd.union.open.goods.jingfen.query', ['goodsReq' => $req], $params);
        if (!$result['success']) {
            return $result;
        }

        $payload = $this->extractPayload($result['raw']);
        $result['data'] = $this->normalizeListData(
            $payload,
            ['page' => $req['pageIndex'], 'page_size' => $req['pageSize']],
            ['data', 'list', 'goodsList'],
            ['total', 'totalCount', 'total_count']
        );

        return $result;
    }

    public function convertLink(array $params): array
    {
        return $this->generatePromotionLink($params);
    }

    public function generateShortLink(array $params): array
    {
        $params['chain_type'] = $params['chain_type'] ?? 1;
        return $this->generatePromotionLink($params);
    }

    public function generateCommand(array $params): array
    {
        return $this->notSupported('jd.generateCommand');
    }

    public function generateQrCode(array $params): array
    {
        return $this->notSupported('jd.generateQrCode');
    }

    public function queryRefundOrders(array $params): array
    {
        return $this->notSupported('jd.queryRefundOrders');
    }

    public function queryOrderSettlements(array $params): array
    {
        return $this->queryOrders($params);
    }

    private function call(string $method, array $paramJson, array $originalParams): array
    {
        if (!empty($originalParams['raw_method'])) {
            $method = (string)$originalParams['raw_method'];
            $paramJson = (array)($originalParams['raw_params'] ?? []);
        }

        $appKey = $this->requireConfig('app_key');
        $secret = $this->requireConfig('app_secret');

        $params = [
            'method' => $method,
            'app_key' => $appKey,
            'sign_method' => 'md5',
            'format' => $this->getConfig('format', 'json'),
            'v' => $this->getConfig('version', '1.0'),
            'timestamp' => date('Y-m-d H:i:s'),
        ];

        $accessToken = $originalParams['access_token'] ?? $this->getConfig('access_token');
        if (!empty($accessToken)) {
            $params['access_token'] = $accessToken;
        }

        $params['param_json'] = json_encode($paramJson, JSON_UNESCAPED_UNICODE);
        $params['sign'] = Signer::md5Sign($params, $secret, true);

        $raw = $this->http->postForm($this->gatewayUrl, $params, (int)$this->getConfig('timeout', 30));
        $decoded = $this->decodeJson($raw);

        if (isset($decoded['error_response'])) {
            $error = (array)$decoded['error_response'];
            return $this->failure($decoded, (int)($error['code'] ?? 0), (string)($error['msg'] ?? 'API error'));
        }

        if (isset($decoded['errorResponse'])) {
            $error = (array)$decoded['errorResponse'];
            return $this->failure($decoded, (int)($error['code'] ?? 0), (string)($error['message'] ?? 'API error'));
        }

        return $this->success($decoded, $decoded);
    }

    private function extractPayload(array $raw): array
    {
        foreach ($raw as $key => $value) {
            if (is_string($key) && substr($key, -9) === '_response' && is_array($value)) {
                $payload = $value;
                if (isset($payload['data'])) {
                    $payload['data'] = $this->decodeJsonIfString($payload['data']);
                }
                if (isset($payload['result'])) {
                    $payload['result'] = $this->decodeJsonIfString($payload['result']);
                }
                if (is_array($payload['result'] ?? null)) {
                    return $payload['result'];
                }
                if (is_array($payload['data'] ?? null)) {
                    return $payload['data'];
                }
                return $payload;
            }
        }

        return $raw;
    }
}
