<?php

use VnServer\Controllers\Client;
use VnServer\Controllers\OrderController;

$router->get('/client', [Client\DashboardController::class, 'dashboard']);
$router->get('/client/store', [Client\StoreController::class, 'store']);
$router->get('/client/store/custom', [Client\StoreController::class, 'customStore']);
$router->get('/client/store/custom/{group}', [Client\StoreController::class, 'customStore']);
$router->get('/client/store/custom/{group}/{server}', [Client\StoreController::class, 'customStore']);
$router->get('/client/services', [Client\ServiceController::class, 'services']);
$router->get('/client/services/{id}', [Client\ServiceController::class, 'serviceDetail']);
$router->post('/client/services/{id}/resize/quote', [Client\ServiceController::class, 'resizeQuote']);
$router->post('/client/services/{id}/resize', [Client\ServiceController::class, 'resizeService']);
$router->post('/client/services/{id}/cancel', [Client\ServiceController::class, 'cancelService']);
$router->post('/client/services/{id}/auto-renew', [Client\ServiceController::class, 'updateAutoRenew']);
$router->post('/client/services/{id}/action/{action}', [Client\ServiceController::class, 'performServiceAction']);

// تیکتینگ مشتری
$router->get('/ticket-attachments/{id}', [Client\TicketController::class, 'downloadTicketAttachment']);
$router->get('/client/tickets', [Client\TicketController::class, 'tickets']);
$router->get('/client/tickets/new', [Client\TicketController::class, 'newTicketForm']);
$router->post('/client/tickets/new', [Client\TicketController::class, 'submitNewTicket']);
$router->get('/client/tickets/{id}', [Client\TicketController::class, 'ticketDetail']);
$router->post('/client/tickets/{id}/reply', [Client\TicketController::class, 'replyTicket']);
$router->post('/client/tickets/{id}/read', [Client\TicketController::class, 'readTicket']);
$router->post('/client/tickets/{id}/close', [Client\TicketController::class, 'closeTicket']);

// فاکتورها و پیگیری سفارش‌های مشتری
$router->get('/client/orders', [Client\BillingController::class, 'orders']);
$router->post('/client/orders/{id}/pay', [OrderController::class, 'resumePayment']);
$router->get('/client/invoices', [Client\BillingController::class, 'invoices']);
$router->post('/client/invoices', [Client\BillingController::class, 'invoices']);
$router->get('/client/wallet/topup', [Client\BillingController::class, 'walletTopup']);
$router->post('/client/wallet/topup', [Client\BillingController::class, 'walletTopup']);
$router->post('/client/invoices/{id}/pay', [Client\BillingController::class, 'payRenewal']);

// اخبار و اطلاعیه‌های مشتری
$router->get('/client/news', [Client\NewsController::class, 'news']);
$router->get('/client/news/{id}', [Client\NewsController::class, 'newsDetail']);

// مشخصات و پروفایل کاربر (مشخصات من)
$router->get('/client/profile', [Client\ProfileController::class, 'profile']);
$router->post('/client/profile', [Client\ProfileController::class, 'updateProfile']);

$router->get('/client/sessions', [Client\SessionController::class, 'sessions']);
$router->post('/client/sessions/revoke', [Client\SessionController::class, 'revoke']);
