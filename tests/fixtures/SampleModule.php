<?php
namespace VnServer\Modules\Sample;

use VnServer\Core\{BaseServiceModule, Database, ModuleCheckout};

final class SampleModule extends BaseServiceModule
{
    public const HTTPS_PORT = 9443;
    public const CREDENTIAL_FIELDS = ['console_token'];
    public const ADMIN_ACTIONS = ['refresh' => 'Refresh'];

    public function getManifest(): array { return json_decode(file_get_contents(__DIR__ . '/module.json'), true); }
    public function getProductConfigFields(): array { return []; }
    public function getClientActions(array $serviceData): array
    {
        return [['type'=>'button', 'action'=>'refresh', 'label'=>'Refresh']];
    }
    public function actionRefresh(array $service): array { return ['success'=>true]; }
    public function onProvision(array $serviceData): array
    {
        return ['success'=>true, 'server_identifier'=>'instance', 'module_data'=>['console_token'=>'fixture']];
    }
    public function readiness(array $serviceData): array { return ['ready'=>true]; }
    public function onSuspend(array $serviceData): array { return ['success'=>false]; }
    public function onUnsuspend(array $serviceData): array { return ['success'=>false]; }
    public function onTerminate(array $serviceData): array { return ['success'=>false]; }
}

final class Checkout extends ModuleCheckout
{
    public const NEEDS_HOSTNAME = false;
}

final class Admin
{
    public const REQUIRES_SECRET = false;
    public function __construct(private Database $db) {}
    public function config(callable $fail): array { return []; }
    public function activate(array $config, SampleModule $driver, callable $fail): array { return $config; }
    public function retry(array $product, ?array $service, array $order, int $id, array &$patch): void {}
    public function portError(int $port, bool $isSsl): ?string { return null; }
    public function test(string $hostname, int $port, bool $isSsl, string $apiKey, string $apiSecret): array
    {
        return [true, 'ok', 1];
    }
}
