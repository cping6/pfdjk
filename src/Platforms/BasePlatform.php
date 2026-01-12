<?php

declare(strict_types=1);

namespace Cping\Pfdjk\Platforms;

use Cping\Pfdjk\ApiException;
use Cping\Pfdjk\Http\HttpClient;

abstract class BasePlatform
{
    protected array $config;
    protected HttpClient $http;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->http = new HttpClient();
    }

    protected function getConfig(string $key, $default = null)
    {
        return $this->config[$key] ?? $default;
    }

    protected function requireConfig(string $key): string
    {
        $value = $this->config[$key] ?? null;
        if ($value === null || $value === '') {
            throw new ApiException('Missing config: ' . $key);
        }

        return (string)$value;
    }

    protected function success(array $raw, $data = null): array
    {
        return [
            'success' => true,
            'data' => $data,
            'raw' => $raw,
            'error' => null,
        ];
    }

    protected function failure(array $raw, int $code, string $message): array
    {
        return [
            'success' => false,
            'data' => null,
            'raw' => $raw,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ];
    }

    protected function decodeJson(string $raw): array
    {
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new ApiException('Invalid JSON response', ['raw' => $raw]);
        }

        return $decoded;
    }

    protected function notSupported(string $method): array
    {
        return $this->failure([], 501, $method . ' not supported');
    }

    protected function normalizeListData(array $decoded, array $meta = [], array $preferredListKeys = [], array $preferredTotalKeys = []): array
    {
        $list = $this->findValueByKeys($decoded, $preferredListKeys);
        if ($list === null) {
            $list = $this->findFirstList($decoded);
        }
        if (is_string($list)) {
            $list = $this->decodeJsonIfString($list);
        }
        if (!is_array($list)) {
            $list = [];
        }

        $total = $this->findValueByKeys($decoded, $preferredTotalKeys);
        if (is_string($total) && is_numeric($total)) {
            $total = (int)$total;
        }

        return [
            'list' => $list,
            'total' => $total,
            'page' => $meta['page'] ?? null,
            'page_size' => $meta['page_size'] ?? null,
        ];
    }

    protected function normalizeItemData(array $decoded, array $preferredKeys = []): array
    {
        $item = $this->findValueByKeys($decoded, $preferredKeys);
        if ($item === null) {
            $list = $this->findFirstList($decoded);
            if (is_array($list)) {
                $item = $list[0] ?? null;
            }
        }

        return [
            'item' => $item,
        ];
    }

    protected function normalizeLinkData(array $decoded): array
    {
        return [
            'url' => $this->findValueByKeys($decoded, ['url', 'click_url', 'clickUrl', 'item_url', 'itemUrl']),
            'short_url' => $this->findValueByKeys($decoded, ['short_url', 'shortUrl', 'shortLink', 'short_link']),
            'mobile_url' => $this->findValueByKeys($decoded, ['mobile_url', 'mobileUrl', 'mobileShortUrl']),
            'weapp_url' => $this->findValueByKeys($decoded, ['we_app_info', 'weapp_url', 'weappUrl', 'weappWebviewUrl']),
            'tpwd' => $this->findValueByKeys($decoded, ['model', 'tpwd', 'tao_password']),
        ];
    }

    protected function decodeJsonIfString($value)
    {
        if (!is_string($value)) {
            return $value;
        }
        $trim = trim($value);
        if ($trim === '' || ($trim[0] !== '{' && $trim[0] !== '[')) {
            return $value;
        }
        $decoded = json_decode($trim, true);
        return is_array($decoded) ? $decoded : $value;
    }

    protected function findValueByKeys($data, array $keys)
    {
        if (!is_array($data) || $keys === []) {
            return null;
        }

        foreach ($data as $key => $value) {
            if (in_array($key, $keys, true)) {
                return $this->decodeJsonIfString($value);
            }
        }

        foreach ($data as $value) {
            if (is_array($value)) {
                $found = $this->findValueByKeys($value, $keys);
                if ($found !== null) {
                    return $found;
                }
            } elseif (is_string($value)) {
                $decoded = $this->decodeJsonIfString($value);
                if (is_array($decoded)) {
                    $found = $this->findValueByKeys($decoded, $keys);
                    if ($found !== null) {
                        return $found;
                    }
                }
            }
        }

        return null;
    }

    protected function findFirstList($data): ?array
    {
        if (!is_array($data)) {
            return null;
        }

        $isList = array_keys($data) === range(0, count($data) - 1);
        if ($isList) {
            return $data;
        }

        foreach ($data as $value) {
            if (is_array($value)) {
                $found = $this->findFirstList($value);
                if ($found !== null) {
                    return $found;
                }
            } elseif (is_string($value)) {
                $decoded = $this->decodeJsonIfString($value);
                if (is_array($decoded)) {
                    $found = $this->findFirstList($decoded);
                    if ($found !== null) {
                        return $found;
                    }
                }
            }
        }

        return null;
    }

    protected function validateRequired(array $params, array $required, string $context): ?array
    {
        $missing = [];
        foreach ($required as $key) {
            $value = $params[$key] ?? null;
            if ($value === null || $value === '') {
                $missing[] = $key;
            }
        }

        if (!$missing) {
            return null;
        }

        return $this->failure(['params' => $params], 400, $context . ' missing: ' . implode(', ', $missing));
    }

    protected function validateAny(array $params, array $candidates, string $context): ?array
    {
        foreach ($candidates as $key) {
            $value = $params[$key] ?? null;
            if ($value !== null && $value !== '') {
                return null;
            }
        }

        return $this->failure(['params' => $params], 400, $context . ' requires one of: ' . implode(', ', $candidates));
    }
}
