<?php

declare(strict_types=1);

namespace Hekal\ShipBridge\Yurtici;

use Hekal\ShipBridge\Contracts\CarrierDriver;
use Hekal\ShipBridge\DTOs\CreateShipmentRequest;
use Hekal\ShipBridge\DTOs\ExchangeShipmentRequest;
use Hekal\ShipBridge\DTOs\LabelResult;
use Hekal\ShipBridge\DTOs\ReturnShipmentRequest;
use Hekal\ShipBridge\DTOs\ShipmentResult;
use Hekal\ShipBridge\DTOs\TrackingEvent;
use Hekal\ShipBridge\DTOs\TrackingResult;
use Hekal\ShipBridge\Enums\LabelFormat;
use Hekal\ShipBridge\Enums\ShipmentStatus;
use Hekal\ShipBridge\Exceptions\ShipBridgeException;
use Hekal\ShipBridge\Support\StatusNormalizer;
use Hekal\ShipBridge\Yurtici\Contracts\YurticiGateway;
use Hekal\ShipBridge\Yurtici\Support\PayloadFactory;

/**
 * Yurtiçi Kargo Giden Kargo SOAP driver.
 */
final class YurticiDriver implements CarrierDriver
{
    public function __construct(
        private readonly YurticiGateway $gateway,
        private readonly PayloadFactory $payloads,
        private readonly StatusNormalizer $normalizer,
    ) {}

    public function createShipment(CreateShipmentRequest $request): ShipmentResult
    {
        $params = $this->payloads->create($request);
        $result = $this->gateway->createShipment($params);
        $detail = $this->createDetail($result);
        $this->assertSuccess($result, 'createShipment');

        $cargoKey = (string) ($detail['cargoKey'] ?? data_get($params, 'ShippingOrderVO.cargoKey'));
        $jobId = (string) ($result['ShippingOrderResultVO']['jobId'] ?? $cargoKey);

        return new ShipmentResult(
            id: $jobId,
            trackingNumber: $cargoKey,
            status: ShipmentStatus::Created,
            carrier: 'yurtici',
            labelUrl: null,
            raw: $result,
        );
    }

    public function track(string $trackingNumber): TrackingResult
    {
        $result = $this->gateway->queryShipment($this->payloads->query($trackingNumber));
        $detail = $this->queryDetail($result);
        $this->assertSuccess($result, 'queryShipment');

        $statusRaw = (string) ($detail['operationCode'] ?? $detail['operationMessage'] ?? '0');
        $docId = (string) ($detail['docId'] ?? $trackingNumber);
        $events = $this->parseEvents($detail, $statusRaw);

        return new TrackingResult(
            trackingNumber: $docId !== '' ? $docId : $trackingNumber,
            status: $this->normalizer->normalize($statusRaw),
            events: $events,
            raw: $result,
        );
    }

    public function label(string $shipmentId, LabelFormat $format = LabelFormat::Pdf): LabelResult
    {
        throw ShipBridgeException::carrierFailed(
            'Yurtiçi Kargo labels are not available via SOAP. Print cargoKey barcode on the package or use queryShipment docId for tracking.'
        );
    }

    public function createReturn(ReturnShipmentRequest $request): ShipmentResult
    {
        $params = $this->payloads->returnShipment($request);
        $result = $this->gateway->createShipment($params);
        $this->assertSuccess($result, 'createShipment');
        $detail = $this->createDetail($result);
        $cargoKey = (string) ($detail['cargoKey'] ?? data_get($params, 'ShippingOrderVO.cargoKey'));

        return new ShipmentResult(
            id: (string) ($result['ShippingOrderResultVO']['jobId'] ?? $cargoKey),
            trackingNumber: $cargoKey,
            status: ShipmentStatus::Returned,
            carrier: 'yurtici',
            raw: $result,
        );
    }

    public function createExchange(ExchangeShipmentRequest $request): ShipmentResult
    {
        $params = $this->payloads->exchange($request);
        $result = $this->gateway->createShipment($params);
        $this->assertSuccess($result, 'createShipment');
        $detail = $this->createDetail($result);
        $cargoKey = (string) ($detail['cargoKey'] ?? data_get($params, 'ShippingOrderVO.cargoKey'));

        return new ShipmentResult(
            id: (string) ($result['ShippingOrderResultVO']['jobId'] ?? $cargoKey),
            trackingNumber: $cargoKey,
            status: ShipmentStatus::Exchanged,
            carrier: 'yurtici',
            raw: $result,
        );
    }

    /**
     * Extra helper: cancel pending dispatch by cargoKey.
     *
     * @return array<string, mixed>
     */
    public function cancelDispatch(string $cargoKey): array
    {
        $result = $this->gateway->cancelDispatch($this->payloads->cancel($cargoKey));
        $this->assertSuccess($result, 'cancelDispatch');

        return $result;
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    private function createDetail(array $result): array
    {
        $detail = data_get($result, 'ShippingOrderResultVO.shippingOrderDetailVO');

        if (is_array($detail)) {
            return isset($detail[0]) && is_array($detail[0]) ? $detail[0] : $detail;
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    private function queryDetail(array $result): array
    {
        $detail = data_get($result, 'ShippingDeliveryVO.shippingDeliveryDetailVO');

        if (is_array($detail)) {
            return isset($detail[0]) && is_array($detail[0]) ? $detail[0] : $detail;
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $detail
     * @return list<TrackingEvent>
     */
    private function parseEvents(array $detail, string $fallbackStatus): array
    {
        $history = $detail['invDocCargoVOArray'] ?? [];
        if (! is_array($history) || $history === []) {
            return [new TrackingEvent(
                status: $this->normalizer->normalize($fallbackStatus),
                description: (string) ($detail['operationMessage'] ?? $fallbackStatus),
            )];
        }

        if (isset($history['operationMessage']) || isset($history['unitName'])) {
            $history = [$history];
        }

        /** @var list<TrackingEvent> $events */
        $events = [];
        foreach ($history as $row) {
            if (! is_array($row)) {
                continue;
            }
            $code = (string) ($row['operationCode'] ?? $fallbackStatus);
            $events[] = new TrackingEvent(
                status: $this->normalizer->normalize($code),
                description: (string) ($row['operationMessage'] ?? $row['cargoReasonExplanation'] ?? $code),
                occurredAt: isset($row['operationDate']) ? (string) $row['operationDate'] : null,
                location: isset($row['unitName']) ? (string) $row['unitName'] : null,
            );
        }

        return $events;
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function assertSuccess(array $result, string $operation): void
    {
        $outFlag = (string) (data_get($result, 'ShippingOrderResultVO.outFlag')
            ?? data_get($result, 'ShippingDeliveryVO.outFlag')
            ?? '0');

        if ($outFlag !== '0') {
            $message = (string) (data_get($result, 'ShippingOrderResultVO.outResult')
                ?? data_get($result, 'ShippingDeliveryVO.outResult')
                ?? 'Yurtiçi Kargo '.$operation.' failed.');

            throw ShipBridgeException::carrierFailed($message);
        }
    }
}
