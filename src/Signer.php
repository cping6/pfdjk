<?php

declare(strict_types=1);

namespace Cping\Pfdjk;

class Signer
{
    public static function md5Sign(array $params, string $secret, bool $skipEmpty = true): string
    {
        ksort($params);

        $signString = $secret;
        foreach ($params as $key => $value) {
            if ($skipEmpty && ($value === null || $value === '')) {
                continue;
            }
            if (is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
            }
            $signString .= $key . $value;
        }
        $signString .= $secret;

        return strtoupper(md5($signString));
    }

    public static function hmacMd5(string $data, string $secret): string
    {
        if (function_exists('hash_hmac')) {
            return strtoupper(hash_hmac('md5', $data, $secret));
        }

        $key = strlen($secret) > 64 ? pack('H32', md5($secret)) : str_pad($secret, 64, chr(0));
        $ipad = substr($key, 0, 64) ^ str_repeat(chr(0x36), 64);
        $opad = substr($key, 0, 64) ^ str_repeat(chr(0x5C), 64);

        return strtoupper(md5($opad . pack('H32', md5($ipad . $data))));
    }
}
