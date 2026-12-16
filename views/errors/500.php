<?php

$standaloneTitle = 'خطا در پردازش درخواست';
$statusMessage = $isDbNotInstalled
    ? 'پایگاه داده هنوز راه‌اندازی نشده است.'
    : 'درخواست انجام نشد. کمی بعد دوباره تلاش کنید.';
$statusLinks = $isDbNotInstalled ? ['/setup.php' => 'راه‌اندازی پایگاه داده'] : ['/' => 'بازگشت به سایت'];
require dirname(__DIR__) . '/layout/status.php';
