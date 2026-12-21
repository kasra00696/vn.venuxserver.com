<?php
namespace VnServer\Modules\Pterodactyl;

/** The browser selects an operation, never the upstream host, server or credentials. */
final class PanelBridge
{
    private const ROUTES = [
        'GET' => ['', 'resources', 'files/list', 'files/contents', 'network/allocations', 'startup',
            'backups', 'schedules', 'databases', 'users', 'activity'],
        'POST' => ['power', 'command', 'files/write', 'files/create-folder', 'files/copy', 'files/delete',
            'files/compress', 'files/decompress', 'files/chmod', 'backups', 'schedules', 'settings/rename'],
        'PUT' => ['files/rename', 'startup/variable'],
    ];

    public function __construct(private string $origin, private string $application, private string $client) {}

    public function request(array $service, array $input): array
    {
        $id = $service['server_identifier'] ?? '';
        $path = $input['path'] ?? '';
        $method = $input['method'] ?? 'GET';
        $body = $input['body'] ?? '';
        $query = $input['query'] ?? '';
        if ($service['status'] !== 'active' || !empty($service['pending_operation'])
            || !preg_match('/^[a-z0-9-]{8,36}$/iD', $id)
            || !is_string($method) || !is_string($path) || !is_string($body) || !is_string($query)
            || strlen($body) > 1048576 || strlen($query) > 4096) {
            throw new \InvalidArgumentException();
        }
        $console = $path === 'console' && $method === 'GET';
        if (!$console && !in_array($path, self::ROUTES[$method] ?? [], true)) {
            throw new \InvalidArgumentException();
        }
        if ($this->client === '') {
            return $path === '' ? $this->preview($service) : ['status' => 403, 'needsClient' => true];
        }

        $base = '/api/client/servers/' . $id;
        if ($console) {
            $grant = $this->api($base . '/websocket', $this->client)['body']['data'] ?? [];
            $node = null;
            if (parse_url($grant['socket'] ?? '', PHP_URL_HOST) !== parse_url($this->origin, PHP_URL_HOST)) {
                $details = $this->api($base, $this->client)['body']['attributes'] ?? [];
                if (!in_array($id, [$details['identifier'] ?? '', $details['__deprecated_uuid_short'] ?? ''], true)) {
                    throw new \InvalidArgumentException();
                }
                $node = $details['sftp_details']['ip'] ?? null;
            }
            return ['status' => 200, 'body' => ConsoleStream::read($this->origin, $grant, $id, $node)];
        }
        parse_str($query, $params);
        $params = array_intersect_key($params, array_flip(['directory', 'file', 'page', 'per_page', 'search']));
        if (isset($params['per_page'])) $params['per_page'] = min(100, max(1, (int)$params['per_page']));
        $url = $base . ($path === '' ? '' : '/' . $path) . ($params ? '?' . http_build_query($params) : '');
        $result = $this->api($url, $this->client, $method, $body, $path === 'files/write', $path === 'files/contents');
        if ($path === '' && $result['status'] === 200) {
            $attrs = $result['body']['attributes'] ?? [];
            if (!in_array($id, [$attrs['identifier'] ?? '', $attrs['__deprecated_uuid_short'] ?? ''], true)) {
                throw new \InvalidArgumentException();
            }
            $supported = [
                'control.console', 'control.start', 'control.stop', 'control.restart', 'websocket.connect',
                'file.read', 'file.read-content', 'file.create', 'file.update', 'file.delete', 'file.archive',
                'backup.read', 'backup.create', 'allocation.read', 'database.read', 'schedule.read',
                'user.read', 'startup.read', 'startup.update', 'settings.rename', 'activity.read',
            ];
            $meta = $result['body']['meta'] ?? [];
            $permissions = !empty($meta['is_server_owner']) || in_array('*', $meta['user_permissions'] ?? [], true)
                ? $supported : array_values(array_intersect($supported, $meta['user_permissions'] ?? []));
            $result['body']['meta'] = ['is_server_owner' => false, 'user_permissions' => $permissions];
        }
        return $result;
    }

    private function preview(array $service): array
    {
        $external = 'venux-service-' . (int)$service['id'];
        $server = $this->api('/api/application/servers/external/' . $external . '?include=allocations', $this->application);
        $attrs = $server['body']['attributes'] ?? [];
        if (($attrs['identifier'] ?? '') !== $service['server_identifier'] || ($attrs['external_id'] ?? '') !== $external) {
            return ['status' => 502];
        }
        // Never forward the Application response (it contains container secrets).
        $allocations = [];
        foreach ($attrs['relationships']['allocations']['data'] ?? [] as $row) {
            $item = $row['attributes'] ?? [];
            $allocations[] = ['attributes' => array_intersect_key($item, array_flip(['id', 'ip', 'port', 'ip_alias']))
                + ['is_default' => ($item['id'] ?? null) === ($attrs['allocation'] ?? 0)]];
        }
        $safe = array_intersect_key($attrs, array_flip(['name', 'uuid', 'identifier', 'limits', 'feature_limits', 'status']));
        $safe += ['internal_id' => $attrs['id'], 'server_identifier' => $attrs['identifier'], 'status' => null,
            'sftp_details' => [], 'relationships' => ['allocations' => ['data' => $allocations]]];
        return ['status' => 200, 'needsClient' => true, 'body' => ['attributes' => $safe,
            'meta' => ['is_server_owner' => false, 'user_permissions' => []]]];
    }

    private function api(string $path, string $key, string $method = 'GET', string $body = '',
        bool $plain = false, bool $text = false): array
    {
        $ch = curl_init($this->origin . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 12,
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $key, 'Accept: application/json',
                'Content-Type: ' . ($plain ? 'text/plain' : 'application/json'),
            ],
        ]);
        if ($method !== 'GET') curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (!is_string($raw) || $status < 200 || $status >= 300 || strlen($raw) > 4194304) {
            return ['status' => $status >= 400 ? $status : 502];
        }
        return ['status' => $status, 'body' => $text ? $raw : json_decode($raw, true)];
    }
}
