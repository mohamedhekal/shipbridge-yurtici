# ShipBridge Yurtiçi — API mapping

## Auth

All SOAP methods include:

| Field | Config |
|---|---|
| `wsUserName` | `YURTICI_WS_USER_NAME` |
| `wsPassword` | `YURTICI_WS_PASSWORD` |
| `wsLanguage` / `userLanguage` | `YURTICI_WS_LANGUAGE` (default TR) |

`queryShipment` uses `wsLanguage`; other methods use `userLanguage`.

## WSDL

Production: `https://ws.yurticikargo.com/KOPSWebServices/ShippingOrderDispatcherServices?wsdl`

## Operations

| ShipBridge | Yurtiçi SOAP |
|---|---|
| `createShipment` | `createShipment` + `ShippingOrderVO` |
| `track` | `queryShipment` (keys = cargoKey) |
| `createReturn` / `createExchange` | `createShipment` |
| `cancelDispatch()` helper | `cancelDispatch` |
| `label` | Not supported (print cargoKey barcode) |

## DTO → ShippingOrderVO

| ShipBridge | Yurtiçi field |
|---|---|
| `reference` / `metadata.cargo_key` | `cargoKey` (unique, ≤20) |
| `metadata.invoice_key` | `invoiceKey` |
| `destination.name` | `receiverCustName` |
| `destination.line1` | `receiverAddress` (no city/district) |
| `destination.city` | `cityName` |
| `destination.state` / `metadata.town` | `townName` |
| `destination.phone` | `receiverPhone1` |
| `metadata.desi` | `desi` |
| `parcels[].weightKg` | `kg` |
| `metadata.cod` | `ttInvoiceAmount` + `ttCollectionType` + `ttDocumentId` |

## Status map

See `config/yurtici.php` — keyed by `operationCode` (0–6) and Turkish messages.

## Response flags

- `outFlag = 0` → success (at least one row OK)
- `outFlag = 1` → all rows failed
- `outFlag = 2` → unexpected error

Tracking `docId` is YK shipment number; available from `queryShipment`, not at create time.
