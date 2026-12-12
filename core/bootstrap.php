<?php

// لودر خودکار ماژول‌ها و کلاس‌های فریمورک بر اساس PSR-4 استاندارد
spl_autoload_register(function ($class) {
    $prefix = 'VnServer\\';
    $baseDir = dirname(__DIR__) . '/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $parts = explode('\\', $relativeClass);

    // نگاشت نام لایه‌ها به دایرکتوری‌های واقعی
    $first = strtolower(array_shift($parts));
    if ($first === 'core') {
        $path = $baseDir . 'core/' . implode('/', $parts) . '.php';
    } elseif ($first === 'controllers') {
        $path = $baseDir . 'controllers/' . implode('/', $parts) . '.php';
    } elseif ($first === 'modules') {
        $moduleName = strtolower(array_shift($parts));
        $className = array_shift($parts);
        $path = $baseDir . 'modules/' . $moduleName . '/' . $className . '.php';
    } else {
        $path = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    }

    if (file_exists($path)) {
        require_once $path;
    }
});

// بارگذاری فایل‌های پیکربندی پایه
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/core_config.php';
