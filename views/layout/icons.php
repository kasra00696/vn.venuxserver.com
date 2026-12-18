<?php
$icon = static function (string $name): string {
    $paths = [
        'home' => '<path d="m3 10 9-7 9 7v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 21v-7h6v7"/>',
        'server' => '<rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01m4-9H17m-6 9h6"/>',
        'game' => '<path d="M7.5 7h9a4 4 0 0 1 4 3.2l1.2 5.2a2.6 2.6 0 0 1-4.4 2.5L15 16H9l-2.3 1.9a2.6 2.6 0 0 1-4.4-2.5l1.2-5.2a4 4 0 0 1 4-3.2Z"/><path d="M8 10v4m-2-2h4m5 1h.01m3-2h.01"/>',
        'audio' => '<path d="M3 10v4m4-7v10m5-13v16m5-13v10m4-7v4"/>',
        'support' => '<path d="M4 13v-2a8 8 0 1 1 16 0v5a4 4 0 0 1-4 4h-3"/><rect x="3" y="11" width="4" height="6" rx="2"/><rect x="17" y="11" width="4" height="6" rx="2"/>',
        'account' => '<circle cx="12" cy="8" r="3.3"/><path d="M5 20v-1a7 7 0 0 1 14 0v1"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.4 1.4m11.2 11.2L19 19M5 19l1.4-1.4M17.6 6.4 19 5"/>',
        'moon' => '<path d="M20 15.1A8.5 8.5 0 0 1 8.9 4 8.5 8.5 0 1 0 20 15.1Z"/>',
        'arrow' => '<path d="M20 12H4m6-6-6 6 6 6"/>',
        'up' => '<path d="M12 20V4m-6 6 6-6 6 6"/>',
        'external' => '<path d="M7 17 17 7M7 7h10v10"/>',
        'cpu' => '<rect x="6" y="6" width="12" height="12" rx="2"/><rect x="9" y="9" width="6" height="6" rx="1"/><path d="M10 3v3m4-3v3m-4 12v3m4-3v3M3 10h3m-3 4h3m12-4h3m-3 4h3"/>',
        'memory' => '<rect x="3" y="6" width="18" height="11" rx="2"/><path d="M7 10v3m5-3v3m5-3v3M7 17v3m5-3v3m5-3v3"/>',
        'disk' => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 13h18m-14 3h.01m3 0h.01"/>',
        'book' => '<path d="M12 6a7 7 0 0 0-8-2v15a7 7 0 0 1 8 2 7 7 0 0 1 8-2V4a7 7 0 0 0-8 2v15"/>',
        'play' => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="m10 9 5 3-5 3Z"/>',
        'telegram' => '<path d="m3 10 18-7-4 18-6-5-3 3v-6l9-7-11 6-3-2Z"/>',
        'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>',
        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6m-6 4h6"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'shield' => '<path d="M12 22c5-2 8-5.5 8-10V5l-8-3-8 3v7c0 4.5 3 8 8 10Z"/><path d="m9 12 2 2 4-4"/>',
        'transfer' => '<path d="M4 8h16l-4-4m4 12H4l4 4"/>',
        'phone' => '<path d="M8 3H5a2 2 0 0 0-2 2 16 16 0 0 0 16 16 2 2 0 0 0 2-2v-3l-5-2-2 2a11 11 0 0 1-6-6l2-2Z"/>',
    ];

    return '<svg class="vn-icon vn-icon-' . $name . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
};
$familyIcons = ['vps' => 'server', 'games' => 'game', 'app-servers' => 'audio'];
