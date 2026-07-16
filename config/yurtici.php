<?php

declare(strict_types=1);

return [
    'driver' => 'yurtici',

    /*
    |--------------------------------------------------------------------------
    | Yurtiçi Kargo Giden Kargo SOAP
    |--------------------------------------------------------------------------
    | Production WSDL:
    | https://ws.yurticikargo.com/KOPSWebServices/ShippingOrderDispatcherServices?wsdl
    | Test WSDL:
    | http://testwebservices.yurticikargo.com:9090/KOPSWebServices/ShippingOrderDispatcherServices?wsdl
    */
    'wsdl' => env('YURTICI_WSDL', 'https://ws.yurticikargo.com/KOPSWebServices/ShippingOrderDispatcherServices?wsdl'),
    'timeout' => (int) env('YURTICI_TIMEOUT', 45),

    'ws_user_name' => env('YURTICI_WS_USER_NAME'),
    'ws_password' => env('YURTICI_WS_PASSWORD'),
    'ws_language' => env('YURTICI_WS_LANGUAGE', 'TR'),

    /*
    | Use FakeYurticiGateway when true (tests / local without SOAP).
    */
    'fake' => filter_var(env('YURTICI_FAKE', false), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Status map — operationCode → ShipBridge ShipmentStatus
    |--------------------------------------------------------------------------
    */
    'status_map' => [
        '0' => 'created',
        '1' => 'picked_up',
        '2' => 'in_transit',
        '3' => 'cancelled',
        '4' => 'out_for_delivery',
        '5' => 'delivered',
        '6' => 'returned',
        'NOP' => 'created',
        'IND' => 'out_for_delivery',
        'ISR' => 'in_transit',
        'CNL' => 'cancelled',
        'ISC' => 'cancelled',
        'DLV' => 'delivered',
        'BI' => 'cancelled',
        'Kargo İşlem Görmemiş' => 'created',
        'Kargo Teslimattadır' => 'out_for_delivery',
        'Kargo teslim edilmiştir' => 'delivered',
    ],
];
