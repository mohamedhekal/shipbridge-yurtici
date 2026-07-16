<?php

declare(strict_types=1);

use Hekal\ShipBridge\DTOs\Address;
use Hekal\ShipBridge\DTOs\CreateShipmentRequest;
use Hekal\ShipBridge\DTOs\Parcel;
use Hekal\ShipBridge\DTOs\ReturnShipmentRequest;
use Hekal\ShipBridge\Enums\ShipmentStatus;
use Hekal\ShipBridge\Exceptions\ShipBridgeException;
use Hekal\ShipBridge\Facades\ShipBridge;
use Hekal\ShipBridge\Yurtici\YurticiDriver;

it('creates a Yurtiçi shipment via createShipment', function (): void {
    $result = ShipBridge::driver('yurtici')->createShipment(new CreateShipmentRequest(
        origin: new Address('Depo A.Ş.', 'Sanayi Cd 1', 'İstanbul', 'TR', phone: '02121234567'),
        destination: new Address('Mehmet Yılmaz', 'Eski Büyükdere Cd 3', 'İstanbul', 'TR', state: 'Maslak', phone: '05554443322', email: 'm@ex.com'),
        parcels: [new Parcel(weightKg: 2.5, description: 'Elektronik')],
        reference: 'ORD-001',
        metadata: ['desi' => 3, 'cod' => 45.35, 'tt_document_id' => '5146846'],
    ));

    expect($result->trackingNumber)->toBe('ORD-001')
        ->and($result->carrier)->toBe('yurtici')
        ->and($result->status)->toBe(ShipmentStatus::Created);

    $call = $this->gateway->calls[0] ?? null;
    expect($call['method'] ?? null)->toBe('createShipment')
        ->and($call['params']['ShippingOrderVO']['cityName'] ?? null)->toBe('İstanbul')
        ->and($call['params']['ShippingOrderVO']['townName'] ?? null)->toBe('Maslak')
        ->and($call['params']['ShippingOrderVO']['ttInvoiceAmount'] ?? null)->toBe('45.35');
});

it('tracks a Yurtiçi cargoKey via queryShipment', function (): void {
    $tracking = ShipBridge::driver('yurtici')->track('ORD-001');

    expect($tracking->status)->toBe(ShipmentStatus::OutForDelivery)
        ->and($tracking->trackingNumber)->toBe('9988776655')
        ->and($tracking->events)->not->toBeEmpty();
});

it('creates a return shipment', function (): void {
    $result = ShipBridge::driver('yurtici')->createReturn(new ReturnShipmentRequest(
        originalShipmentId: 'ORD-001',
        returnTo: new Address('Depo', 'Sanayi 1', 'İstanbul', 'TR', phone: '02121234567'),
        pickupFrom: new Address('Müşteri', 'Kadıköy Mah.', 'İstanbul', 'TR', state: 'Kadıköy', phone: '05552222222'),
        reason: 'Wrong size',
    ));

    expect($result->status)->toBe(ShipmentStatus::Returned);
});

it('cancels dispatch via cancelDispatch helper', function (): void {
    /** @var YurticiDriver $driver */
    $driver = ShipBridge::driver('yurtici');
    $result = $driver->cancelDispatch('ORD-001');

    expect($result['ShippingOrderResultVO']['outFlag'] ?? null)->toBe('0');

    $call = collect($this->gateway->calls)->last();
    expect($call['method'] ?? null)->toBe('cancelDispatch')
        ->and($call['params']['cargoKeys'] ?? null)->toBe('ORD-001');
});

it('requires consignee phone', function (): void {
    ShipBridge::driver('yurtici')->createShipment(new CreateShipmentRequest(
        origin: new Address('Depo', 'Sanayi 1', 'İstanbul', 'TR'),
        destination: new Address('Ali', 'Adres', 'Ankara', 'TR'),
        parcels: [new Parcel(weightKg: 1.0)],
    ));
})->throws(ShipBridgeException::class);

it('label is not available via SOAP', function (): void {
    ShipBridge::driver('yurtici')->label('ORD-001');
})->throws(ShipBridgeException::class);
