<?php

declare(strict_types=1);

namespace Hekal\ShipBridge\Yurtici;

use Hekal\ShipBridge\Exceptions\ShipBridgeException;
use Hekal\ShipBridge\Yurtici\Contracts\YurticiGateway;
use SoapClient;
use SoapFault;

/**
 * Yurtiçi Kargo Giden Kargo SOAP API.
 *
 * WSDL: https://ws.yurticikargo.com/KOPSWebServices/ShippingOrderDispatcherServices?wsdl
 */
final class SoapYurticiGateway implements YurticiGateway
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly array $config,
    ) {}

    public function createShipment(array $params): array
    {
        return $this->decode($this->call('createShipment', $params));
    }

    public function queryShipment(array $params): array
    {
        return $this->decode($this->call('queryShipment', $params));
    }

    public function cancelDispatch(array $params): array
    {
        return $this->decode($this->call('cancelDispatch', $params));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function call(string $method, array $params): mixed
    {
        $wsdl = (string) ($this->config['wsdl'] ?? 'https://ws.yurticikargo.com/KOPSWebServices/ShippingOrderDispatcherServices?wsdl');

        try {
            $client = new SoapClient($wsdl, [
                'trace' => true,
                'exceptions' => true,
                'connection_timeout' => (int) ($this->config['timeout'] ?? 45),
                'cache_wsdl' => WSDL_CACHE_BOTH,
            ]);

            return $client->__soapCall($method, [$params]);
        } catch (SoapFault $e) {
            throw ShipBridgeException::carrierFailed('Yurtiçi Kargo SOAP: '.$e->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(mixed $result): array
    {
        $payload = json_decode(json_encode($result) ?: '{}', true) ?: [];

        return is_array($payload) ? $payload : [];
    }
}
