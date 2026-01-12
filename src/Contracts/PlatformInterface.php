<?php

declare(strict_types=1);

namespace Cping\Pfdjk\Contracts;

interface PlatformInterface
{
    public function searchGoods(array $params): array;

    public function generatePromotionLink(array $params): array;

    public function queryOrders(array $params): array;

    public function generatePid(array $params): array;

    public function queryCoupons(array $params): array;

    public function getGoodsDetail(array $params): array;

    public function getRecommendList(array $params): array;

    public function getChannelInfo(array $params): array;

    public function getCategories(array $params): array;

    public function getActivities(array $params): array;

    public function convertLink(array $params): array;

    public function generateShortLink(array $params): array;

    public function generateCommand(array $params): array;

    public function generateQrCode(array $params): array;

    public function queryRefundOrders(array $params): array;

    public function queryOrderSettlements(array $params): array;
}
