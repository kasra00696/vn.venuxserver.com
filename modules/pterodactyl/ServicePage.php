<?php
namespace VnServer\Modules\Pterodactyl;

use VnServer\Core\BaseServiceModule;
use VnServer\Core\Router;

final class ServicePage extends \VnServer\Core\ServicePage
{
    public function context(?BaseServiceModule $moduleInstance, array $service, int $userId): array
    {
        $serviceId = (int)$service['id'];
        $isPterodactyl = true;
        $panelUrl = $moduleInstance instanceof PterodactylModule && $service['status'] === 'active'
            ? $moduleInstance->clientPanelUrl($service) : null;
        $panelTab = $isPterodactyl && ($_GET['tab'] ?? '') === 'panel';
        $embeddedPanelUrl = $panelTab && $panelUrl && (int)$service['user_id'] === $userId
            ? $moduleInstance->enduserPanelUrl($service) : null;
        $generatedPassword = null;
        if ($isPterodactyl) {
            header('Cache-Control: no-store');
            if (!$panelTab) {
                $issued = $_SESSION['ptero_password_once'][$serviceId] ?? [];
                unset($_SESSION['ptero_password_once'][$serviceId]);
                if (($issued['user'] ?? null) === $userId && ($issued['expires'] ?? 0) >= time()) {
                    $generatedPassword = $issued['value'];
                }
            }
        }
        return compact('panelUrl', 'panelTab', 'generatedPassword', 'isPterodactyl') + [
            'embeddedPanelUrl' => $embeddedPanelUrl,
            'moduleView' => __DIR__ . '/service_tabs.php',
            'accessView' => __DIR__ . '/service_access.php',
            'showOverview' => !$panelTab,
        ];
    }

    public function action(BaseServiceModule $moduleInstance, array $service, int $userId, string $action): void
    {
        $serviceId = (int)$service['id'];
        if ($action === 'panel' && $moduleInstance instanceof PterodactylModule) {
            header('Cache-Control: no-store');
            session_write_close();
            if ((int)$service['user_id'] !== $userId) Router::json([], 403);
            try {
                Router::json($moduleInstance->panelBridge()->request($service, $_POST));
            } catch (\InvalidArgumentException $error) {
                Router::json(['status' => 403]);
            } catch (\Throwable $error) {
                Router::json(['status' => 502]);
            }
        }
        if ($action === 'panel-password' && $moduleInstance instanceof PterodactylModule) {
            $back = '/client/services/' . $serviceId;
            $generated = ($_POST['password_mode'] ?? '') === 'random';
            $password = $generated ? bin2hex(random_bytes(16)) : ($_POST['new_password'] ?? '');
            $confirmation = $_POST['confirm_password'] ?? '';
            $lastAttempt = (int)($_SESSION['ptero_password_attempt'][$userId] ?? 0);
            if ($lastAttempt > time() - 15) {
                $_SESSION['flash_error'] = 'برای تلاش دوباره چند ثانیه صبر کنید.';
            } elseif (!$generated && (!is_string($password) || strlen($password) < 12 || strlen($password) > 72
                || trim($password) === '' || !is_string($confirmation) || !hash_equals($password, $confirmation))) {
                $_SESSION['flash_error'] = 'رمز باید بین ۱۲ تا ۷۲ بایت باشد و با تکرار آن مطابقت داشته باشد.';
            } else {
                $_SESSION['ptero_password_attempt'][$userId] = time();
                unset($_SESSION['ptero_password_once'][$serviceId]);
                $result = $moduleInstance->changeOwnerPassword($service, $password);
                $_SESSION[$result['success'] ? 'flash_success' : 'flash_error'] = $result['message'];
                if ($result['success'] && $generated) {
                    $_SESSION['ptero_password_once'][$serviceId] = [
                        'user' => $userId, 'expires' => time() + 120, 'value' => $password,
                    ];
                }
            }
            header('Cache-Control: no-store');
            header('Location: ' . $back, true, 303);
            exit;
        }
    }

}
