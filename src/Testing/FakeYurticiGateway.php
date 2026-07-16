<?php

declare(strict_types=1);

namespace Hekal\ShipBridge\Yurtici\Testing;

use Hekal\ShipBridge\Yurtici\Contracts\YurticiGateway;

/**
 * In-memory Yurtiçi Kargo gateway for Pest tests (no live SOAP).
 */
final class FakeYurticiGateway implements YurticiGateway
{
    /** @var list<array{method: string, params: array<string, mixed>}> */
    public array $calls = [];

    public function createShipment(array $params): array
    {
        $this->calls[] = ['method' => 'createShipment', 'params' => $params];

        $order = $params['ShippingOrderVO'] ?? [];
        $cargoKey = is_array($order) ? (string) ($order['cargoKey'] ?? 'YK-001') : 'YK-001';

        return [
            'ShippingOrderResultVO' => [
                'outFlag' => '0',
                'outResult' => 'Başarılı',
                'count' => 1,
                'jobId' => '2198077',
                'shippingOrderDetailVO' => [
                    'cargoKey' => $cargoKey,
                    'invoiceKey' => is_array($order) ? (string) ($order['invoiceKey'] ?? 'INV-001') : 'INV-001',
                ],
            ],
        ];
    }

    public function queryShipment(array $params): array
    {
        $this->calls[] = ['method' => 'queryShipment', 'params' => $params];

        $cargoKey = (string) ($params['keys'] ?? 'YK-001');

        return [
            'ShippingDeliveryVO' => [
                'outFlag' => '0',
                'outResult' => 'Başarılı',
                'shippingDeliveryDetailVO' => [
                    'cargoKey' => $cargoKey,
                    'docId' => '9988776655',
                    'operationCode' => 4,
                    'operationMessage' => 'Kargo Teslimattadır',
                    'invDocCargoVOArray' => [
                        [
                            'unitName' => 'İstanbul Aktarma',
                            'operationCode' => 2,
                            'operationMessage' => 'Kargo Indirildi',
                            'operationDate' => '2026-07-16 10:00:00',
                        ],
                    ],
                ],
            ],
        ];
    }

    public function cancelDispatch(array $params): array
    {
        $this->calls[] = ['method' => 'cancelDispatch', 'params' => $params];

        return [
            'ShippingOrderResultVO' => [
                'outFlag' => '0',
                'outResult' => 'Başarılı',
            ],
        ];
    }
}
