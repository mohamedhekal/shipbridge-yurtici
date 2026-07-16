<?php

declare(strict_types=1);

namespace Hekal\ShipBridge\Yurtici\Support;

use Hekal\ShipBridge\DTOs\Address;
use Hekal\ShipBridge\DTOs\CreateShipmentRequest;
use Hekal\ShipBridge\DTOs\ExchangeShipmentRequest;
use Hekal\ShipBridge\DTOs\Parcel;
use Hekal\ShipBridge\DTOs\ReturnShipmentRequest;
use Hekal\ShipBridge\Exceptions\ShipBridgeException;

/**
 * Maps ShipBridge DTOs → Yurtiçi Kargo ShippingOrderVO SOAP parameters.
 */
final class PayloadFactory
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly array $config,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function create(CreateShipmentRequest $request): array
    {
        return $this->authParams() + [
            'ShippingOrderVO' => $this->shippingOrder($request->destination, $request->parcels, $request->reference, $request->metadata),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function returnShipment(ReturnShipmentRequest $request): array
    {
        $pickup = $request->pickupFrom ?? $request->returnTo;
        $meta = array_merge($request->metadata, [
            'description' => $request->reason ?? 'Return shipment',
        ]);

        return $this->authParams() + [
            'ShippingOrderVO' => $this->shippingOrder(
                $request->returnTo,
                $request->parcels ?? [new Parcel(weightKg: 1.0)],
                'RTN-'.$request->originalShipmentId,
                $meta,
                shipperNote: $this->addressLine($pickup),
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function exchange(ExchangeShipmentRequest $request): array
    {
        $meta = array_merge($request->metadata, [
            'description' => $request->reason ?? 'Exchange shipment',
        ]);

        return $this->authParams() + [
            'ShippingOrderVO' => $this->shippingOrder(
                $request->destination,
                $request->outboundParcels !== [] ? $request->outboundParcels : [new Parcel(weightKg: 1.0)],
                'EXC-'.$request->originalShipmentId,
                $meta,
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function query(string $cargoKey, int $keyType = 0, bool $historical = true): array
    {
        return $this->authParams(useWsLanguage: true) + [
            'keys' => $cargoKey,
            'keyType' => $keyType,
            'addHistoricalData' => $historical,
            'onlyTracking' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function cancel(string $cargoKey): array
    {
        return $this->authParams() + [
            'cargoKeys' => $cargoKey,
        ];
    }

    /**
     * @param  list<Parcel>  $parcels
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    private function shippingOrder(Address $consignee, array $parcels, ?string $reference, array $metadata, ?string $shipperNote = null): array
    {
        $phone = (string) ($consignee->phone ?? $metadata['phone'] ?? '');
        if ($phone === '') {
            throw ShipBridgeException::carrierFailed('Yurtiçi Kargo requires consignee phone (Address::$phone).');
        }

        $city = (string) ($metadata['city'] ?? $consignee->city);
        $town = (string) ($metadata['town'] ?? $metadata['district'] ?? $consignee->state ?? '');
        if ($city === '') {
            throw ShipBridgeException::carrierFailed('Yurtiçi Kargo requires cityName.');
        }

        $cargoKey = (string) ($metadata['cargo_key'] ?? $this->normalizeKey($reference ?? uniqid('SB', true)));
        $invoiceKey = (string) ($metadata['invoice_key'] ?? $cargoKey);

        $totalKg = 0.0;
        $totalDesi = (float) ($metadata['desi'] ?? 0);
        foreach ($parcels as $parcel) {
            $totalKg += $parcel->weightKg;
            if ($totalDesi <= 0) {
                $totalDesi += max(1.0, $parcel->weightKg);
            }
        }

        $order = [
            'cargoKey' => substr($cargoKey, 0, 20),
            'invoiceKey' => substr($invoiceKey, 0, 20),
            'receiverCustName' => $consignee->name,
            'receiverAddress' => $this->addressLine($consignee),
            'receiverPhone1' => $this->normalizePhone($phone),
            'receiverPhone2' => (string) ($metadata['phone2'] ?? ''),
            'receiverPhone3' => (string) ($metadata['phone3'] ?? ''),
            'cityName' => $city,
            'townName' => $town,
            'emailAddress' => (string) ($metadata['email'] ?? $consignee->email ?? ''),
            'taxNumber' => (string) ($metadata['tax_number'] ?? ''),
            'taxOfficeId' => (string) ($metadata['tax_office_id'] ?? ''),
            'taxOfficeName' => (string) ($metadata['tax_office_name'] ?? ''),
            'desi' => $totalDesi > 0 ? $totalDesi : '',
            'kg' => $totalKg > 0 ? $totalKg : '',
            'cargoCount' => (int) ($metadata['cargo_count'] ?? max(1, count($parcels))),
            'waybillNo' => (string) ($metadata['waybill_no'] ?? ''),
            'description' => (string) ($metadata['description'] ?? $this->contentSummary($parcels)),
            'specialField1' => (string) ($metadata['special_field1'] ?? ''),
            'specialField2' => (string) ($metadata['special_field2'] ?? ''),
            'specialField3' => (string) ($metadata['special_field3'] ?? ''),
            'ttInvoiceAmount' => '',
            'ttCollectionType' => '',
            'ttDocumentId' => '',
            'ttDocumentSaveType' => '',
            'dcSelectedCredit' => '',
            'dcCreditRule' => 0,
            'orgGeoCode' => '',
            'orgReceiverCustId' => (string) ($metadata['org_receiver_cust_id'] ?? ''),
            'privilegeOrder' => '',
            'custProdId' => '',
        ];

        $codAmount = (float) ($metadata['cod'] ?? $metadata['cod_amount'] ?? 0);
        if ($codAmount > 0 || (bool) ($metadata['is_cod'] ?? false)) {
            $order['ttInvoiceAmount'] = number_format($codAmount, 2, '.', '');
            $order['ttCollectionType'] = (string) ($metadata['tt_collection_type'] ?? $metadata['cod_collection_type'] ?? '0');
            $order['ttDocumentId'] = (string) ($metadata['tt_document_id'] ?? $metadata['cod_document_id'] ?? '');
            $order['ttDocumentSaveType'] = (string) ($metadata['tt_document_save_type'] ?? $metadata['cod_document_save_type'] ?? '0');
            $order['dcSelectedCredit'] = (string) ($metadata['dc_selected_credit'] ?? '');
            $order['dcCreditRule'] = (int) ($metadata['dc_credit_rule'] ?? 0);
        }

        if ($shipperNote !== null && $shipperNote !== '') {
            $order['description'] = trim($order['description'].' '.$shipperNote);
        }

        return $order;
    }

    /**
     * @return array<string, mixed>
     */
    private function authParams(bool $useWsLanguage = false): array
    {
        $username = (string) ($this->config['ws_user_name'] ?? $this->config['wsUserName'] ?? '');
        $password = (string) ($this->config['ws_password'] ?? $this->config['wsPassword'] ?? '');
        $language = (string) ($this->config['ws_language'] ?? $this->config['wsLanguage'] ?? 'TR');

        if ($username === '' || $password === '') {
            throw ShipBridgeException::carrierFailed('Yurtiçi Kargo requires YURTICI_WS_USER_NAME and YURTICI_WS_PASSWORD.');
        }

        if ($useWsLanguage) {
            return [
                'wsUserName' => $username,
                'wsPassword' => $password,
                'wsLanguage' => $language,
            ];
        }

        return [
            'wsUserName' => $username,
            'wsPassword' => $password,
            'userLanguage' => $language,
        ];
    }

    private function addressLine(Address $address): string
    {
        return trim($address->line1.($address->line2 ? ' '.$address->line2 : ''));
    }

    /**
     * @param  list<Parcel>  $parcels
     */
    private function contentSummary(array $parcels): string
    {
        foreach ($parcels as $parcel) {
            if ($parcel->description !== '') {
                return $parcel->description;
            }
        }

        return 'Goods';
    }

    private function normalizeKey(string $reference): string
    {
        $normalized = strtoupper(preg_replace('/[^A-Z0-9\-_]/i', '', $reference) ?? $reference);
        $normalized = substr($normalized, 0, 20);

        if ($normalized === '') {
            throw ShipBridgeException::carrierFailed('Yurtiçi Kargo cargoKey cannot be empty.');
        }

        return $normalized;
    }

    private function normalizePhone(string $phone): string
    {
        $cleaned = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($cleaned, '90') && strlen($cleaned) === 12) {
            $cleaned = substr($cleaned, 2);
        }

        if (str_starts_with($cleaned, '0') && strlen($cleaned) === 11) {
            $cleaned = substr($cleaned, 1);
        }

        return $cleaned;
    }
}
