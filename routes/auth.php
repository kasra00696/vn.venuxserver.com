<?php

use VnServer\Controllers\Client;

$router->get('/auth/login', [Client\AuthController::class, 'startLogin']);
$router->post('/auth/login', [Client\AuthController::class, 'startLogin']);
$router->get('/auth/start', [Client\AuthController::class, 'restartSignIn']);
$router->get('/auth/login/sms', [Client\AuthController::class, 'smsLogin']);
$router->get('/auth/login/sms/code', [Client\AuthController::class, 'smsCode']);
$router->post('/auth/login/sms/request', [Client\AuthController::class, 'requestSms']);
$router->post('/auth/login/sms/verify', [Client\AuthController::class, 'verifySms']);
$router->get('/auth/register', [Client\AuthController::class, 'startRegister']);
$router->post('/auth/register', [Client\AuthController::class, 'startRegister']);
$router->get('/auth/forgot-password', [Client\AuthController::class, 'forgotPassword']);
$router->post('/auth/forgot-password', [Client\AuthController::class, 'forgotPassword']);
$router->get('/auth/session', [Client\AuthController::class, 'checkPublicSession']);
$router->get('/auth/callback', [Client\AuthController::class, 'authCallback']);
$router->post('/auth/logout', [Client\AuthController::class, 'logout']);
