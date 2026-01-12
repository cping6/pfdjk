<?php

declare(strict_types=1);

namespace Cping\Pfdjk;

use Cping\Pfdjk\Platforms\JdPlatform;
use Cping\Pfdjk\Platforms\PddPlatform;
use Cping\Pfdjk\Platforms\TaobaoPlatform;
use Cping\Pfdjk\Platforms\VipPlatform;

class Client
{
    private array $config;
    private ?TaobaoPlatform $taobao = null;
    private ?JdPlatform $jd = null;
    private ?PddPlatform $pdd = null;
    private ?VipPlatform $vip = null;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function taobao(): TaobaoPlatform
    {
        if ($this->taobao === null) {
            $this->taobao = new TaobaoPlatform($this->config['taobao'] ?? []);
        }

        return $this->taobao;
    }

    public function jd(): JdPlatform
    {
        if ($this->jd === null) {
            $this->jd = new JdPlatform($this->config['jd'] ?? []);
        }

        return $this->jd;
    }

    public function pdd(): PddPlatform
    {
        if ($this->pdd === null) {
            $this->pdd = new PddPlatform($this->config['pdd'] ?? []);
        }

        return $this->pdd;
    }

    public function vip(): VipPlatform
    {
        if ($this->vip === null) {
            $this->vip = new VipPlatform($this->config['vip'] ?? []);
        }

        return $this->vip;
    }
}
