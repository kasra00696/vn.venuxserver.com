<?php
use VnServer\Core\ServiceCredentials;
use VnServer\Modules\Virtualizor\{ServicePage, VirtualizorModule};

if (PHP_SAPI !== 'cli' || !isset($db, $virtualOrder)) exit(2);

(static function () use ($db, $virtualOrder): void {
    $service = $db->fetchOne('SELECT * FROM vn_services WHERE order_id = ?', [$virtualOrder]);
    $readCredential = static fn() => json_decode($db->fetchColumn('SELECT module_data FROM vn_services WHERE id = ?', [$service['id']]),
        true, 512, JSON_THROW_ON_ERROR);
    $original = $readCredential();
    $id = (int)$service['server_identifier'];
    $driver = new class (['panel_url' => 'http://panel.example.test:4084', 'api_key' => 'test-key', 'api_pass' => 'test-secret']) extends VirtualizorModule {
        public ?array $response = null;
        public array $request = [];

        protected function callPanelApi(string $method, string $url, array $headers = [], $body = null, int $timeout = 25,
            ?array &$diagnostic = null): ?array
        {
            $this->request = [$method, $url, $body];
            return $this->response;
        }
    };
    $password = 'Test!Password+123&';
    $oldPost = $_POST;
    $_POST = ['guest_password' => $password, 'confirm_guest_password' => $password];
    $update = new ReflectionMethod(ServicePage::class, 'updateVpsSettings');
    $submit = static fn() => $update->invoke(new ServicePage($db), $driver, $service, 'guest-password');

    try {
        $driver->response = ['act' => 'changepassword', 'vpsid' => $id, 'error' => ['Password change was refused']];
        check(rejected($submit) && $readCredential() === $original, 'Provider rejection preserves the previous VPS credential');
        unset($_SESSION['vps_settings_attempt'][$service['id']]);
        $driver->response = ['act' => 'changepassword', 'vpsid' => $id + 1, 'done' => ['msg' => 'Accepted']];
        check(rejected($submit) && $readCredential() === $original, 'A response for another VPS cannot replace its credential');
        unset($_SESSION['vps_settings_attempt'][$service['id']]);
        $driver->response['vpsid'] = $id;
        check(str_contains($submit(), 'پذیرفت'), 'The customer password form accepts a successful Virtualizor request');

        [$method, $url, $body] = $driver->request;
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        parse_str($body, $post);
        check($method === 'POST' && parse_url($url, PHP_URL_PORT) === 4082 && $query['act'] === 'changepassword'
            && $query['svs'] === (string)$id && $query['adminapikey'] === 'test-key'
            && !isset($query['newpass']) && !isset($query['conf']) && $post['changepass'] === '1'
            && $post['newpass'] === $password && $post['conf'] === $password && $post['vm_admin_name'] === 'root',
            'Password change targets the bound VPS on the end-user API and sends the password only in the POST body');
        $saved = $readCredential();
        check(!isset($saved['root_password']) && ServiceCredentials::reveal($saved)['root_password'] === $password,
            'Only an accepted password is encrypted and saved for the VPS');

        $withUuid = ['module_data' => '{"virtualizor_uuid":"test-vm-uuid"}'] + $service;
        $driver->changeGuestPassword($withUuid, $password, 'Administrator');
        [, $url, $body] = $driver->request;
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        parse_str($body, $post);
        check($query['vm_uuid'] === 'test-vm-uuid' && $post['uuid'] === 'test-vm-uuid'
            && $post['vm_admin_name'] === 'Administrator', 'Password change retains the VPS UUID and Windows administrator account');

        $driver->response = ['act' => 'vpsmanage', 'vpsid' => $id, 'info' => [
            'vps' => ['vpsid' => $id, 'uuid' => 'test-vm-uuid', 'vnc' => 1],
            'flags' => ['vm_pass' => $password],
        ]];
        $overview = $driver->panelRequest($withUuid, ['act' => 'vpsmanage', 'svs' => $id + 1]);
        parse_str(parse_url($driver->request[1], PHP_URL_QUERY), $query);
        check($query['svs'] === (string)$id && $overview['info']['vps']['vnc'] === 0 && !isset($overview['info']['flags']['vm_pass']),
            'The embedded panel still targets the bound VPS and omits guest credentials');
    } finally {
        $_POST = $oldPost;
        unset($_SESSION['vps_settings_attempt'][$service['id']]);
    }
})();
