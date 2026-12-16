<?php

use VnServer\Controllers\Client;

$router->get('/auth/login', [Client\AuthController::class, 'startLogin']);
$router->post('/auth/login', [Client\AuthController::class, 'startLogin']);
$router->get('/auth/register', [Client\AuthController::class, 'startRegister']);
$router->post('/auth/register', [Client\AuthController::class, 'startRegister']);
$router->get('/auth/forgot-password', [Client\AuthController::class, 'forgotPassword']);
$router->post('/auth/forgot-password', [Client\AuthController::class, 'forgotPassword']);
$router->get('/auth/session', [Client\AuthController::class, 'checkPublicSession']);
$router->get('/auth/callback', [Client\AuthController::class, 'authCallback']);
$router->post('/auth/logout', [Client\AuthController::class, 'logout']);
