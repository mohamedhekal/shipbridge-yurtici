# ShipBridge Yurtiçi — Türkçe rehber

## Kimlik bilgileri

Yurtiçi Kargo pazarlama biriminden web servis kullanıcı adı / şifre alınır. Ödeme tipi (gönderici öder, alıcı öder, tahsilatlı) ayrı kullanıcılarla tanımlanır — parametre olarak gönderilmez.

Test ortamı: `YKTEST` / `YK` (gönderici öder).

Canlıda çıkış IP adresinizi YK IT ekibine bildirin (whitelist).

## Kurulum

```bash
composer require mohamedhekal/shipbridge mohamedhekal/shipbridge-yurtici
```

```env
SHIPBRIDGE_DRIVER=yurtici
YURTICI_WSDL=https://ws.yurticikargo.com/KOPSWebServices/ShippingOrderDispatcherServices?wsdl
YURTICI_WS_USER_NAME=YKTEST
YURTICI_WS_PASSWORD=YK
YURTICI_WS_LANGUAGE=TR
```

## Gönderi

`createShipment` → SOAP `createShipment`. Paket üzerinde `cargoKey` barkodu zorunludur.

Zorunlu alanlar: alıcı adı (min 5 karakter), adres, telefon, `cityName`, `townName`.

Tahsilatlı (COD): `metadata.cod`, `metadata.tt_document_id`, `metadata.tt_collection_type` (`0` nakit, `1` kredi kartı).

## Takip

`track($cargoKey)` → `queryShipment`. YK takip numarası (`docId`) yalnızca sorgu sonrası gelir.

## İptal

Fatura kesilmeden önce `cancelDispatch($cargoKey)` kullanılabilir.

## Etiket

SOAP üzerinden PDF etiket yok — `cargoKey` barkodunu kendiniz basın.
