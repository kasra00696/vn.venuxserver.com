<?php

use VnServer\Controllers\OrderController;

$router->get('/order/checkout', [OrderController::class, 'checkout']);
$router->post('/order/custom-quote', [OrderController::class, 'customQuote']);
$router->post('/order/process', [OrderController::class, 'process']);
$router->get('/order/callback', [OrderController::class, 'callback']);
