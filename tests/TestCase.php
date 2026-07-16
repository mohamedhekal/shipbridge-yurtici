<?php

declare(strict_types=1);

namespace Hekal\ShipBridge\Yurtici\Tests;

use Hekal\ShipBridge\ShipBridgeServiceProvider;
use Hekal\ShipBridge\Yurtici\Contracts\YurticiGateway;
use Hekal\ShipBridge\Yurtici\Testing\FakeYurticiGateway;
use Hekal\ShipBridge\Yurtici\YurticiServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected FakeYurticiGateway $gateway;

    protected function getPackageProviders($app): array
    {
        return [
            ShipBridgeServiceProvider::class,
            YurticiServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $this->gateway = new FakeYurticiGateway;

        $app->instance(YurticiGateway::class, $this->gateway);

        $app['config']->set('shipbridge.default', 'yurtici');
        $app['config']->set('shipbridge.drivers.yurtici.ws_user_name', 'YKTEST');
        $app['config']->set('shipbridge.drivers.yurtici.ws_password', 'YK');
        $app['config']->set('shipbridge.drivers.yurtici.fake', true);
    }
}
