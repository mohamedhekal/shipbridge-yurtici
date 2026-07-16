# Yurtiçi Kargo — Vendor Notes

Research artifact for `shipbridge-yurtici` (Giden Kargo SOAP).

## Endpoints

| Env | WSDL |
|---|---|
| Production | `https://ws.yurticikargo.com/KOPSWebServices/ShippingOrderDispatcherServices?wsdl` |
| Test | `http://testwebservices.yurticikargo.com:9090/KOPSWebServices/ShippingOrderDispatcherServices?wsdl` |

IP whitelisting required with Yurtiçi IT.

## Auth

Request body fields: `wsUserName`, `wsPassword`, `wsLanguage` (`TR` / `EN`).  
Test credentials commonly documented as `YKTEST` / `YK` (sender-pays profile).

Payment type is **credential-bound** (sender / receiver / COD profiles) — not a createShipment parameter.

## Methods

| Operation | SOAP | Notes |
|---|---|---|
| Create | `createShipment` | `ShippingOrderVO` array |
| Track | `queryShipment` | Rate-limited (~1 min); `keyType` 0=cargoKey, 1=invoiceKey |
| Cancel | `cancelDispatch` | Only before invoice issued |
| RMA | `saveReturnShipmentCode` | Optional return-code flow |

## Required ShippingOrderVO

`cargoKey`, `invoiceKey`, `receiverCustName` (≥5 chars), `receiverAddress` (no city/town in street), `receiverPhone1` (10 digits with area code).

Optional: `cityName`, `townName`, `desi`, `kg`, `cargoCount`, COD `ttCollectionType` / `ttInvoiceAmount` / `ttDocumentId`.

## Success

`outFlag === '0'` means at least one success. Per-item `errCode=0` for OK.

## Tracking operationCode

| Code | Status |
|---|---|
| 0 NOP | created |
| 1 IND | out_for_delivery |
| 2 ISR | labeled / processed |
| 3 CNL / 4 ISC | cancelled |
| 5 DLV | delivered |
| 6 BI | cancelled by branch |

Barcode/`docId` appears after branch processing via `queryShipment`, not always at create time.
