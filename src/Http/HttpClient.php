<?php

declare(strict_types=1);

namespace Cping\Pfdjk\Http;

use Cping\Pfdjk\ApiException;

class HttpClient
{
    public function postForm(string $url, array $params, int $timeout = 30): string
    {
        $body = http_build_query($params, '', '&');

        return $this->postRaw($url, $body, [
            'Content-Type: application/x-www-form-urlencoded;charset=utf-8',
        ], $timeout);
    }

    public function postJson(string $url, string $json, int $timeout = 30, array $headers = []): string
    {
        $headers[] = 'Content-Type: application/json;charset=utf-8';

        return $this->postRaw($url, $json, $headers, $timeout);
    }

    private function postRaw(string $url, string $body, array $headers, int $timeout): string
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $result = curl_exec($ch);
        if ($result === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new ApiException('Network error: ' . $error);
        }

        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($status < 200 || $status >= 300) {
            throw new ApiException('HTTP error: ' . $status, ['status' => $status, 'body' => $result]);
        }

        return $result;
    }
}
