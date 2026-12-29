<?php

use VnServer\Controllers\Admin;

// ورود و مدیریت حساب‌های مدیران
$router->get('/admin/login', [Admin\AccountController::class, 'loginGate']);
$router->post('/admin/login', [Admin\AccountController::class, 'loginGate']);
$router->get('/admin/accounts', [Admin\AccountController::class, 'accounts']);
$router->post('/admin/accounts', [Admin\AccountController::class, 'accounts']);
$router->post('/admin/logout', [Admin\AccountController::class, 'logout']);

// مسیرهای اختصاصی مدیریت زیرساخت vnserver
$router->get('/admin', [Admin\DashboardController::class, 'dashboard']);
$router->get('/admin/config', [Admin\SystemController::class, 'config']);
$router->post('/admin/config/save', [Admin\SystemController::class, 'saveConfig']);
$router->post('/admin/config/sso-key', [Admin\SystemController::class, 'saveSsoKey']);
$router->get('/admin/servers', [Admin\ServerController::class, 'servers']);
$router->post('/admin/servers/save', [Admin\ServerController::class, 'saveServer']);
$router->post('/admin/servers/delete', [Admin\ServerController::class, 'deleteServer']);
$router->post('/admin/servers/test-connection', [Admin\ServerController::class, 'testServerConnection']);
$router->get('/admin/logs', [Admin\SystemController::class, 'logs']);
$router->post('/admin/logs/clear', [Admin\SystemController::class, 'clearLogs']);
$router->get('/admin/visitors', [Admin\VisitorController::class, 'index']);
$router->get('/admin/health', [Admin\SystemController::class, 'health']);
$router->get('/admin/health/database/download', [Admin\SystemController::class, 'downloadDatabase']);
$router->post('/admin/health/database/restore', [Admin\SystemController::class, 'restoreDatabase']);
$router->get('/admin/rates', [Admin\PricingController::class, 'rates']);
$router->post('/admin/pricing-templates/save', [Admin\PricingController::class, 'savePricingTemplate']);
$router->post('/admin/pricing-templates/delete', [Admin\PricingController::class, 'deletePricingTemplate']);
$router->get('/admin/products', [Admin\ProductController::class, 'products']);
$router->get('/admin/products/copy', [Admin\ProductController::class, 'productCopy']);
$router->post('/admin/products/save', [Admin\ProductController::class, 'saveProduct']);
$router->post('/admin/products/reorder', [Admin\ProductController::class, 'reorderProducts']);
$router->post('/admin/products/delete', [Admin\ProductController::class, 'deleteProduct']);
$router->post('/admin/products/groups/save', [Admin\ProductController::class, 'saveGroup']);
$router->post('/admin/products/groups/reorder', [Admin\ProductController::class, 'reorderGroups']);
$router->post('/admin/products/groups/preview', [Admin\ProductController::class, 'previewGroup']);
$router->post('/admin/products/groups/delete', [Admin\ProductController::class, 'deleteGroup']);
$router->get('/admin/modules/{module}/{endpoint}', [Admin\ServerController::class, 'liveModuleData']);
$router->get('/admin/services', [Admin\ServiceController::class, 'services']);
$router->get('/admin/services/{id}', [Admin\ServiceController::class, 'serviceDetail']);
$router->post('/admin/services/{id}/settings', [Admin\ServiceController::class, 'updateServiceSettings']);
$router->post('/admin/services/{id}/action/{action}', [Admin\ServiceController::class, 'serviceAction']);
$router->get('/admin/customers', [Admin\CustomerController::class, 'customers']);
$router->post('/admin/orders/{id}/deliver', [Admin\ServiceController::class, 'deliverOrder']);
$router->post('/admin/orders/{id}/review', [Admin\ServiceController::class, 'reviewOrder']);
$router->get('/admin/tickets', [Admin\TicketController::class, 'tickets']);
$router->get('/admin/tickets/{id}', [Admin\TicketController::class, 'ticketDetail']);
$router->post('/admin/tickets/{id}/reply', [Admin\TicketController::class, 'replyTicket']);
$router->post('/admin/tickets/{id}/read', [Admin\TicketController::class, 'readTicket']);
$router->get('/admin/discounts', [Admin\PricingController::class, 'discounts']);
$router->post('/admin/discounts/save', [Admin\PricingController::class, 'saveDiscount']);
$router->post('/admin/discounts/delete', [Admin\PricingController::class, 'deleteDiscount']);

// مدیریت دپارتمان‌های تیکتینگ
$router->get('/admin/departments', [Admin\TicketController::class, 'departments']);
$router->post('/admin/departments/save', [Admin\TicketController::class, 'saveDepartment']);
$router->post('/admin/departments/delete', [Admin\TicketController::class, 'deleteDepartment']);

// مدیریت سیستم‌عامل‌ها و تمپلیت‌ها
$router->get('/admin/os-templates', [Admin\ServerController::class, 'osTemplates']);
$router->post('/admin/os-templates/save', [Admin\ServerController::class, 'saveOsTemplate']);
$router->post('/admin/os-templates/delete', [Admin\ServerController::class, 'deleteOsTemplate']);

// مدیریت اخبار و اطلاعیه‌ها
$router->get('/admin/news', [Admin\NewsController::class, 'news']);
$router->post('/admin/news/save', [Admin\NewsController::class, 'saveNews']);
$router->post('/admin/news/delete', [Admin\NewsController::class, 'deleteNews']);
