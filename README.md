# ShipBridge · Yurtiçi Kargo

<!-- shipbridge-marketing -->
<p align="center">
  <img src="docs/assets/hero.png" alt="ShipBridge carrier driver for Laravel" width="100%">
</p>

<p align="center">
  <img src="docs/assets/turkey-wave.png" alt="ShipBridge Turkey wave" width="100%">
</p>

<p align="center">
  <img src="docs/assets/developer-friendly.png" alt="Developer-friendly unified API" width="100%">
</p>

<!-- /shipbridge-marketing -->



[![CI](https://github.com/mohamedhekal/shipbridge-yurtici/actions/workflows/tests.yml/badge.svg)](https://github.com/mohamedhekal/shipbridge-yurtici/actions)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)
[![Packagist](https://img.shields.io/packagist/v/mohamedhekal/shipbridge-yurtici.svg)](https://packagist.org/packages/mohamedhekal/shipbridge-yurtici)

**Yurtiçi Kargo** driver for [ShipBridge](https://github.com/mohamedhekal/shipbridge) · Region: **Turkey** / **Türkiye**

SOAP Giden Kargo API: `ShippingOrderDispatcherServices`

---

## Türkçe — 3 adımda

### 1) Paketleri kur
```bash
composer require mohamedhekal/shipbridge mohamedhekal/shipbridge-yurtici
```

### 2) `.env` anahtarları
```env
SHIPBRIDGE_DRIVER=yurtici
YURTICI_WS_USER_NAME=YKTEST
YURTICI_WS_PASSWORD=YK
YURTICI_WS_LANGUAGE=TR
```
> Detaylar: [`docs/GUIDE_TR.md`](docs/GUIDE_TR.md).

### 3) Gönderi oluştur
```php
use Hekal\ShipBridge\Facades\ShipBridge;
use Hekal\ShipBridge\DTOs\Address;
use Hekal\ShipBridge\DTOs\CreateShipmentRequest;
use Hekal\ShipBridge\DTOs\Parcel;

$shipment = ShipBridge::driver('yurtici')->createShipment(new CreateShipmentRequest(
    origin: new Address('Depo', 'Sanayi Cd 1', 'İstanbul', 'TR', phone: '02121234567'),
    destination: new Address('Mehmet Yılmaz', 'Eski Büyükdere Cd 3', 'İstanbul', 'TR', state: 'Maslak', phone: '05554443322'),
    parcels: [new Parcel(weightKg: 2.5, description: 'Elektronik')],
    reference: 'ORD-001',
    metadata: ['desi' => 3],
));

echo $shipment->trackingNumber; // cargoKey
```

Takip: `track($cargoKey)` → `queryShipment`. Teknik notlar: [`docs/API.md`](docs/API.md).

---

## English

Laravel SOAP driver for Yurtiçi Kargo outbound shipments: `createShipment`, `queryShipment`, and `cancelDispatch`.

```bash
composer require mohamedhekal/shipbridge mohamedhekal/shipbridge-yurtici
```

Requires PHP `ext-soap`. Payment type is determined by your assigned WS credentials, not a request field. Print the `cargoKey` barcode on each package.


---

<p align="center">
  <img src="docs/assets/create-track-label.png" alt="Create, track, label, return, exchange" width="100%">
</p>

## License

MIT · Mohamed Hekal
