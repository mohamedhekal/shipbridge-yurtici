<?php

declare(strict_types=1);

namespace Hekal\ShipBridge\Yurtici\Contracts;

interface YurticiGateway
{
    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function createShipment(array $params): array;

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function queryShipment(array $params): array;

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function cancelDispatch(array $params): array;
}
