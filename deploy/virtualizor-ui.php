<?php
// Build the vendor's WHMCS client UI without publishing its PHP, SDK or configuration.
if (PHP_SAPI !== 'cli') exit;
const PACKAGE = 'https://files.virtualizor.com/whmcs/whmcs_v2.zip';
const DIGEST = '51cd0930d1823aae47cc499124719f3862ced5c22ef6acb3093943d6d00ae917';
const VM_SHORT = 'VPS';
const VM_LONG = 'Virtual Server';

[, $cache, $assets] = $argv;
$target = $assets . '/virtualizor-51cd0930-v2';
if (is_file($target . '/index.html')) exit;
$archive = $cache . '/virtualizor-51cd0930.zip';
if (!is_file($archive) || hash_file('sha256', $archive) !== DIGEST) {
    $request = curl_init(PACKAGE);
    curl_setopt_array($request, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FAILONERROR => true,
        CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 90,
    ]);
    $bytes = curl_exec($request);
    if (!$bytes || hash('sha256', $bytes) !== DIGEST) {
        throw new RuntimeException('Virtualizor UI download failed or package checksum changed');
    }
    if (file_put_contents($archive, $bytes) !== strlen($bytes)) throw new RuntimeException('Cannot cache UI');
    unset($bytes);
}

$zip = new PharData($archive);
$source = 'virtualizor/ui/';
$stage = $target . '-' . bin2hex(random_bytes(6));
umask(0022);
function publishAsset(string $path, string $contents): void
{
    if (!is_dir(dirname($path)) && !mkdir(dirname($path), 0755, true)) throw new RuntimeException('Cannot create UI folder');
    if (file_put_contents($path, $contents) !== strlen($contents)) throw new RuntimeException('Cannot write UI asset');
}
$files = new RecursiveIteratorIterator($zip);
foreach ($files as $entry) {
    $name = $files->getSubPathname();
    if (!str_starts_with($name, $source)) continue;
    $relative = substr($name, strlen($source));
    if (preg_match('~^(?:css2/)?(?:images|fonts)/[a-zA-Z0-9_ ./@()-]+\.(?:png|svg|jpg|gif|ico|woff2?|ttf|eot)$~iD', $relative)
        && !str_contains($relative, '..')) {
        publishAsset($stage . '/' . $relative, $entry->getContent());
    }
}
$l = [];
$globals = array_fill_keys(['billing_max', 'billing_min', 'billing_symbol', 'bridge', 'cp_url', 'index',
    'login_attempts', 'login_ban_time', 'sn', 'support_email', 'tax_name', 'user_pass_min_char'], '');
foreach (['index_lang', 'enduser_lang'] as $lang) {
    $file = "virtualizor/languages/english/$lang.php";
    require 'phar://' . $archive . '/' . $file;
}
$vars = [
    '[[site_name]]' => 'Virtualizor', '[[version]]' => '3.3.1', '[[patch]]' => '',
    '[[API]]' => 'panel-api?', '[[url]]' => 'index.html?', '[[giver]]' => '?',
    '[[theme]]' => './', '[[images]]' => 'images/', '[[svg]]' => 'images/svgset/',
    '[[logo]]' => '', '[[login_logo]]' => '', '[[mob_logo]]' => '', '[[favicon_url]]' => '',
    '[[copyright]]' => 'Virtualizor', '[[virt_dev_license]]' => '', '[[virt_pirated_license]]' => '',
    '[[virt_vlang]]' => '',
];
foreach ($l as $key => $value) $vars['{{' . $key . '}}'] = $value;
$scripts = ['jquery.min', 'jquery.dataTables.min', 'dataTables.tailwindcss', 'jquery.scrollbar.min',
    'apexcharts.min', 'select2', 'countries', 'jquery-simple-tree-table', 'flowbite.min',
    'datepicker-full.min', 'virtualizor', 'haproxy'];
$styles = ['fonts/inter/inter', 'tailwind', 'apexcharts', 'all.min', 'jquery.scrollbar', 'select2'];
foreach (['js' => $scripts, 'css' => $styles] as $ext => $files) {
    $bundle = '';
    foreach ($files as $file) {
        $data = $zip[$source . $ext . "2/$file.$ext"]->getContent();
        $bundle .= $data . "\n\n";
    }
    publishAsset("$stage/panel.$ext", strtr($bundle, $vars));
}
$html = strtr($zip[$source . 'index.html']->getContent(), $vars);
$html = str_replace(['?give=style.css&', '?give=combined.js&'], ['panel.css?', 'panel.js?'], $html);
$policy = "default-src 'none'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; "
    . "img-src 'self' data:; font-src 'self' data:; base-uri 'none'; form-action 'none'";
$html = str_replace('<head>', '<head><meta http-equiv="Content-Security-Policy" content="' . $policy
    . '"><style>#profileDropdown, #profileAvatar, .floating-button { display: none !important; }</style>'
    . '<link rel="preload" as="script" href="panel.js?3.3.1&amp;">'
    . '<script src="/assets/virtualizor-frame.js?v=2"></script>', $html);
publishAsset("$stage/index.html", $html);
publishAsset("$stage/.htaccess", "<IfModule mod_headers.c>\n<FilesMatch \"\\.(woff2?|ttf|eot)$\">\nHeader set Access-Control-Allow-Origin \"*\"\n</FilesMatch>\n</IfModule>\n");
if (!rename($stage, $target)) throw new RuntimeException('Cannot publish panel UI');
