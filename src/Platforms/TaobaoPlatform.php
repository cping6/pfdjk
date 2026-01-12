<?php

declare(strict_types=1);

namespace Cping\Pfdjk\Platforms;

use Cping\Pfdjk\ApiException;
use Cping\Pfdjk\Contracts\PlatformInterface;
use Cping\Pfdjk\Signer;

class TaobaoPlatform extends BasePlatform implements PlatformInterface
{
    private string $gatewayUrl = 'https://gw.api.taobao.com/router/rest';

    public function __construct(array $config)
    {
        parent::__construct($config);
        if (!empty($config['base_url'])) {
            $this->gatewayUrl = (string)$config['base_url'];
        }
    }

    public function searchGoods(array $params): array
    {
        $error = $this->validateAny($params, ['keyword', 'category_id'], 'taobao.searchGoods');
        if ($error !== null) {
            return $error;
        }

        $payload = [
            'q' => $params['keyword'] ?? null,
            'page_no' => $params['page'] ?? 1,
            'page_size' => $params['page_size'] ?? 20,
            'sort' => $params['sort'] ?? null,
            'cat' => $params['category_id'] ?? null,
            'adzone_id' => $params['adzone_id'] ?? $this->getConfig('adzone_id'),
            'has_coupon' => $params['with_coupon'] ?? null,
        ];

        $result = $this->call('taobao.tbk.dg.material.optional', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $result['data'] = $this->normalizeListData(
            $result['raw'],
            ['page' => $payload['page_no'], 'page_size' => $payload['page_size']],
            ['map_data', 'result_list', 'data', 'results'],
            ['total_results', 'totalResults', 'total_count', 'totalCount']
        );

        return $result;
    }

    public function generatePromotionLink(array $params): array
    {
        $payload = [
            'item_id' => $params['goods_id'] ?? null,
            'coupon_url' => $params['coupon_url'] ?? null,
            'adzone_id' => $params['pid'] ?? $params['adzone_id'] ?? $this->getConfig('adzone_id'),
            'site_id' => $params['site_id'] ?? $this->getConfig('site_id'),
            'relation_id' => $params['channel_id'] ?? null,
            'special_id' => $params['special_id'] ?? null,
        ];

        $check = $params;
        $check['item_id'] = $payload['item_id'];
        $check['adzone_id'] = $payload['adzone_id'];
        if ($error = $this->validateRequired($check, ['item_id', 'adzone_id'], 'taobao.generatePromotionLink')) {
            return $error;
        }

        $result = $this->call('taobao.tbk.privilege.get', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $result['data'] = $this->normalizeLinkData($result['raw']);

        return $result;
    }

    public function queryOrders(array $params): array
    {
        $payload = [
            'start_time' => $params['start_time'] ?? null,
            'end_time' => $params['end_time'] ?? null,
            'page_no' => $params['page'] ?? 1,
            'page_size' => $params['page_size'] ?? 20,
            'tk_status' => $params['order_status'] ?? null,
            'order_scene' => $params['order_scene'] ?? null,
        ];

        if ($error = $this->validateRequired($payload, ['start_time', 'end_time'], 'taobao.queryOrders')) {
            return $error;
        }

        $result = $this->call('taobao.tbk.order.get', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $result['data'] = $this->normalizeListData(
            $result['raw'],
            ['page' => $payload['page_no'], 'page_size' => $payload['page_size']],
            ['n_tbk_order', 'results', 'data'],
            ['total_results', 'totalResults', 'total_count', 'totalCount']
        );

        return $result;
    }

    public function generatePid(array $params): array
    {
        $payload = [
            'site_id' => $params['site_id'] ?? $this->getConfig('site_id'),
            'adzone_name' => $params['name'] ?? null,
            'relation_from' => $params['relation_from'] ?? null,
            'offline_scene' => $params['offline_scene'] ?? null,
            'online_scene' => $params['online_scene'] ?? null,
            'note' => $params['note'] ?? null,
        ];

        if ($error = $this->validateRequired($payload, ['site_id'], 'taobao.generatePid')) {
            return $error;
        }

        $result = $this->call('taobao.tbk.sc.publisher.info.save', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $result['data'] = $this->normalizeListData(
            $result['raw'],
            [],
            ['data', 'p_id_list', 'pid_list'],
            ['total_results', 'totalResults', 'total_count', 'totalCount']
        );

        return $result;
    }

    public function queryCoupons(array $params): array
    {
        $payload = [
            'item_id' => $params['goods_id'] ?? null,
            'activity_id' => $params['activity_id'] ?? null,
        ];

        $check = $params;
        $check['item_id'] = $payload['item_id'];
        $check['activity_id'] = $payload['activity_id'];
        if ($error = $this->validateAny($check, ['item_id', 'activity_id'], 'taobao.queryCoupons')) {
            return $error;
        }

        $result = $this->call('taobao.tbk.coupon.get', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $result['data'] = $this->normalizeListData(
            $result['raw'],
            [],
            ['data', 'results', 'coupon_list'],
            ['total_results', 'totalResults', 'total_count', 'totalCount']
        );

        return $result;
    }

    public function getGoodsDetail(array $params): array
    {
        $goodsIds = $params['goods_id'] ?? $params['goods_ids'] ?? null;
        if (is_array($goodsIds)) {
            $goodsIds = implode(',', $goodsIds);
        }

        $payload = [
            'num_iids' => $goodsIds,
            'platform' => $params['platform'] ?? null,
        ];

        if ($error = $this->validateRequired($payload, ['num_iids'], 'taobao.getGoodsDetail')) {
            return $error;
        }

        $result = $this->call('taobao.tbk.item.info.get', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $result['data'] = $this->normalizeItemData($result['raw'], ['n_tbk_item', 'item', 'data']);

        return $result;
    }

    public function getRecommendList(array $params): array
    {
        $payload = [
            'num_iid' => $params['goods_id'] ?? null,
            'count' => $params['page_size'] ?? 20,
        ];

        if ($error = $this->validateRequired($payload, ['num_iid'], 'taobao.getRecommendList')) {
            return $error;
        }

        $result = $this->call('taobao.tbk.item.recommend.get', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $result['data'] = $this->normalizeListData(
            $result['raw'],
            ['page_size' => $payload['count']],
            ['n_tbk_item', 'results', 'data'],
            ['total_results', 'totalResults', 'total_count', 'totalCount']
        );

        return $result;
    }

    public function getChannelInfo(array $params): array
    {
        $payload = [
            'relation_id' => $params['channel_id'] ?? null,
            'special_id' => $params['special_id'] ?? null,
        ];

        if ($error = $this->validateAny($payload, ['relation_id', 'special_id'], 'taobao.getChannelInfo')) {
            return $error;
        }

        $result = $this->call('taobao.tbk.sc.publisher.info.get', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $result['data'] = $this->normalizeListData($result['raw'], [], ['data', 'publisher_list'], []);

        return $result;
    }

    public function getCategories(array $params): array
    {
        $payload = [
            'parent_id' => $params['parent_id'] ?? 0,
            'fields' => $params['fields'] ?? 'cid,parent_cid,name,is_parent',
        ];

        $result = $this->call('taobao.itemcats.get', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $result['data'] = $this->normalizeListData($result['raw'], [], ['item_cats', 'data', 'cats'], []);

        return $result;
    }

    public function getActivities(array $params): array
    {
        $payload = [
            'adzone_id' => $params['adzone_id'] ?? $this->getConfig('adzone_id'),
            'material_id' => $params['material_id'] ?? null,
        ];

        if ($error = $this->validateRequired($payload, ['material_id'], 'taobao.getActivities')) {
            return $error;
        }

        $result = $this->call('taobao.tbk.dg.optimus.material', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $result['data'] = $this->normalizeListData(
            $result['raw'],
            [],
            ['map_data', 'result_list', 'data', 'results'],
            ['total_results', 'totalResults', 'total_count', 'totalCount']
        );

        return $result;
    }

    public function convertLink(array $params): array
    {
        $goodsIds = $params['goods_id'] ?? $params['goods_ids'] ?? null;
        if (is_array($goodsIds)) {
            $goodsIds = implode(',', $goodsIds);
        }

        $payload = [
            'fields' => $params['fields'] ?? 'num_iid,title,pict_url,small_images,reserve_price,zk_final_price,commission_rate,coupon_click_url,volume',
            'num_iids' => $goodsIds,
            'adzone_id' => $params['adzone_id'] ?? $this->getConfig('adzone_id'),
            'platform' => $params['platform'] ?? null,
        ];

        if ($error = $this->validateRequired($payload, ['num_iids', 'adzone_id'], 'taobao.convertLink')) {
            return $error;
        }

        $result = $this->call('taobao.tbk.item.convert', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $result['data'] = $this->normalizeListData($result['raw'], [], ['n_tbk_item', 'results', 'data'], []);

        return $result;
    }

    public function generateShortLink(array $params): array
    {
        $urls = $params['url_list'] ?? $params['urls'] ?? null;
        if (is_string($urls)) {
            $urls = [$urls];
        }

        $payload = [
            'requests' => $urls ? json_encode(array_map(function ($url) {
                return ['url' => $url];
            }, $urls), JSON_UNESCAPED_UNICODE) : null,
        ];

        if ($error = $this->validateRequired($payload, ['requests'], 'taobao.generateShortLink')) {
            return $error;
        }

        $result = $this->call('taobao.tbk.spread.get', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $result['data'] = $this->normalizeListData($result['raw'], [], ['results', 'data', 'spread_list'], []);

        return $result;
    }

    public function generateCommand(array $params): array
    {
        $payload = [
            'text' => $params['text'] ?? null,
            'url' => $params['url'] ?? null,
            'logo' => $params['logo'] ?? null,
            'ext' => $params['ext'] ?? null,
        ];

        if ($error = $this->validateRequired($payload, ['text', 'url'], 'taobao.generateCommand')) {
            return $error;
        }

        $result = $this->call('taobao.tbk.tpwd.create', $payload, $params);
        if (!$result['success']) {
            return $result;
        }

        $result['data'] = $this->normalizeLinkData($result['raw']);

        return $result;
    }

    public function generateQrCode(array $params): array
    {
        return $this->notSupported('taobao.generateQrCode');
    }

    public function queryRefundOrders(array $params): array
    {
        return $this->notSupported('taobao.queryRefundOrders');
    }

    public function queryOrderSettlements(array $params): array
    {
        return $this->queryOrders($params);
    }

    private function call(string $method, array $payload, array $originalParams): array
    {
        if (!empty($originalParams['raw_method'])) {
            $method = (string)$originalParams['raw_method'];
            $payload = (array)($originalParams['raw_params'] ?? []);
        }

        $appKey = $this->requireConfig('app_key');
        $secret = $this->requireConfig('app_secret');

        $params = array_merge($payload, [
            'method' => $method,
            'app_key' => $appKey,
            'sign_method' => 'md5',
            'format' => $this->getConfig('format', 'json'),
            'v' => $this->getConfig('version', '2.0'),
            'timestamp' => date('Y-m-d H:i:s'),
        ]);

        $session = $originalParams['session'] ?? $this->getConfig('session');
        if (!empty($session)) {
            $params['session'] = $session;
        }

        $params['sign'] = Signer::md5Sign($params, $secret, true);

        $raw = $this->http->postForm($this->gatewayUrl, $params, (int)$this->getConfig('timeout', 30));
        $decoded = $this->decodeJson($raw);

        if (isset($decoded['error_response'])) {
            $error = (array)$decoded['error_response'];
            return $this->failure($decoded, (int)($error['code'] ?? 0), (string)($error['sub_msg'] ?? $error['msg'] ?? 'API error'));
        }

        $data = $this->extractData($decoded);

        return $this->success($decoded, $data);
    }

    private function extractData(array $decoded)
    {
        if (count($decoded) === 1) {
            $value = reset($decoded);
            if (is_array($value)) {
                return $value;
            }
        }

        foreach ($decoded as $key => $value) {
            if (is_string($key) && substr($key, -9) === '_response' && is_array($value)) {
                return $value;
            }
        }

        return $decoded;
    }
}
