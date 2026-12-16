# قالب‌های مدیریت

[بازگشت به نقشه](README.md)

| فایل | نقش | فراخوانی یا مصرف |
|---|---|---|
| [`views/admin/accounts.php`](../../views/admin/accounts.php) | مدیریت حساب کارکنان | `controllers/Admin/AccountController.php` |
| [`views/admin/config.php`](../../views/admin/config.php) | تنظیمات عمومی مدیریت | `controllers/Admin/SystemController.php` |
| [`views/admin/customers.php`](../../views/admin/customers.php) | فهرست مشتریان | `controllers/Admin/CustomerController.php` |
| [`views/admin/dashboard.php`](../../views/admin/dashboard.php) | پیشخوان | `controllers/Admin/DashboardController.php` |
| [`views/admin/departments.php`](../../views/admin/departments.php) | دپارتمان‌های پشتیبانی | `controllers/Admin/TicketController.php` |
| [`views/admin/discounts.php`](../../views/admin/discounts.php) | مدیریت تخفیف‌ها | `controllers/Admin/PricingController.php` |
| [`views/admin/health.php`](../../views/admin/health.php) | وضعیت سلامت | `controllers/Admin/SystemController.php` |
| [`views/admin/layout/footer.php`](../../views/admin/layout/footer.php) | پابرگ و پایان چیدمان | `views/admin/accounts.php`، `views/admin/config.php`، `views/admin/customers.php`، `views/admin/dashboard.php`، `views/admin/departments.php`، `views/admin/discounts.php`، `views/admin/health.php`، `views/admin/logs.php`، `views/admin/news.php`، `views/admin/os_templates.php`، `views/admin/products.php`، `views/admin/rates.php`، `views/admin/resource_preview.php`، `views/admin/servers.php`، `views/admin/service_detail.php`، `views/admin/services.php`، `views/admin/ticket_detail.php`، `views/admin/tickets.php` |
| [`views/admin/layout/header.php`](../../views/admin/layout/header.php) | سربرگ و شروع چیدمان | `views/admin/accounts.php`، `views/admin/config.php`، `views/admin/customers.php`، `views/admin/dashboard.php`، `views/admin/departments.php`، `views/admin/discounts.php`، `views/admin/health.php`، `views/admin/logs.php`، `views/admin/news.php`، `views/admin/os_templates.php`، `views/admin/products.php`، `views/admin/rates.php`، `views/admin/resource_preview.php`، `views/admin/servers.php`، `views/admin/service_detail.php`، `views/admin/services.php`، `views/admin/ticket_detail.php`، `views/admin/tickets.php` |
| [`views/admin/layout/navigation.php`](../../views/admin/layout/navigation.php) | لینک‌های منو | `views/admin/layout/header.php` |
| [`views/admin/login.php`](../../views/admin/login.php) | فرم ورود | `controllers/Admin/AccountController.php` |
| [`views/admin/logs.php`](../../views/admin/logs.php) | گزارش رخدادها | `controllers/Admin/SystemController.php` |
| [`views/admin/news.php`](../../views/admin/news.php) | اخبار و اطلاعیه‌ها | `controllers/Admin/NewsController.php` |
| [`views/admin/os_templates.php`](../../views/admin/os_templates.php) | الگوهای سیستم‌عامل | `controllers/Admin/ServerController.php` |
| [`views/admin/partials/products/group-form.php`](../../views/admin/partials/products/group-form.php) | فرم گروه محصول | `views/admin/products.php` |
| [`views/admin/partials/products/product-form.php`](../../views/admin/partials/products/product-form.php) | فرم محصول | `views/admin/products.php` |
| [`views/admin/partials/service_orders.php`](../../views/admin/partials/service_orders.php) | فهرست و عملیات سفارش در مدیریت | `views/admin/services.php` |
| [`views/admin/products.php`](../../views/admin/products.php) | مدیریت محصولات و گروه‌ها | `controllers/Admin/ProductController.php` |
| [`views/admin/rates.php`](../../views/admin/rates.php) | مدیریت نرخ‌ها | `controllers/Admin/PricingController.php` |
| [`views/admin/resource_preview.php`](../../views/admin/resource_preview.php) | تأیید پیش‌نمایش تغییر منابع | `controllers/Admin/ServiceController.php` |
| [`views/admin/servers.php`](../../views/admin/servers.php) | مدیریت سرورها | `controllers/Admin/ServerController.php` |
| [`views/admin/service_detail.php`](../../views/admin/service_detail.php) | جزئیات سرویس | `controllers/Admin/ServiceController.php` |
| [`views/admin/services.php`](../../views/admin/services.php) | فهرست سرویس‌ها | `controllers/Admin/ServiceController.php` |
| [`views/admin/ticket_detail.php`](../../views/admin/ticket_detail.php) | جزئیات و پاسخ‌های تیکت | `controllers/Admin/TicketController.php` |
| [`views/admin/tickets.php`](../../views/admin/tickets.php) | فهرست تیکت‌ها | `controllers/Admin/TicketController.php` |
