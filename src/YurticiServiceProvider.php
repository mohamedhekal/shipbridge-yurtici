<?php

declare(strict_types=1);

namespace Hekal\ShipBridge\Yurtici;

use Hekal\ShipBridge\Facades\ShipBridge;
use Hekal\ShipBridge\Support\StatusNormalizer;
use Hekal\ShipBridge\Yurtici\Contracts\YurticiGateway;
use Hekal\ShipBridge\Yurtici\Support\PayloadFactory;
use Hekal\ShipBridge\Yurtici\Testing\FakeYurticiGateway;
use Illuminate\Support\ServiceProvider;

final class YurticiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/yurtici.php', 'shipbridge.drivers.yurtici');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/yurtici.php' => config_path('shipbridge-yurtici.php'),
        ], 'shipbridge-yurtici-config');

        ShipBridge::extend('yurtici', function ($app, array $config): YurticiDriver {
            /** @var array<string, string> $aliases */
            $aliases = config('shipbridge.status_aliases', []);
            /** @var array<string, string> $driverMap */
            $driverMap = $config['status_map'] ?? [];

            $gateway = $app->bound(YurticiGateway::class)
                ? $app->make(YurticiGateway::class)
                : ((bool) ($config['fake'] ?? false)
                    ? new FakeYurticiGateway
                    : new SoapYurticiGateway($config));

            return new YurticiDriver(
                gateway: $gateway,
                payloads: new PayloadFactory($config),
                normalizer: new StatusNormalizer(array_replace($aliases, $driverMap)),
            );
        });
    }
}
