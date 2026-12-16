# ماژول‌های زیرساخت

[بازگشت به نقشه](README.md)

| فایل | نقش | فراخوانی یا مصرف |
|---|---|---|
| [`modules/pterodactyl/Admin.php`](../../modules/pterodactyl/Admin.php) | داده و عملیات مدیریتی ماژول | `controllers/Admin/ServerController.php و کنترلرهای مدیریت (کلاس وابسته به ماژول)` |
| [`modules/pterodactyl/Checkout.php`](../../modules/pterodactyl/Checkout.php) | فیلدها و قواعد سفارش ماژول | `core/ModuleCheckout.php (انتخاب کلاس ماژول)` |
| [`modules/pterodactyl/PterodactylModule.php`](../../modules/pterodactyl/PterodactylModule.php) | پیاده‌سازی اتصال، تخصیص و مدیریت چرخهٔ سرویس | `modules/pterodactyl/module.json و core/ModuleRegistry.php` |
| [`modules/pterodactyl/ServicePage.php`](../../modules/pterodactyl/ServicePage.php) | گردآوری داده و انتخاب قالب جزئیات سرویس | `core/ServicePage.php (انتخاب کلاس ماژول)` |
| [`modules/pterodactyl/config_form.php`](../../modules/pterodactyl/config_form.php) | فرم پیکربندی محصول | `modules/pterodactyl/PterodactylModule.php` |
| [`modules/pterodactyl/module.json`](../../modules/pterodactyl/module.json) | مانیفست شناسایی ماژول | `modules/pterodactyl/PterodactylModule.php`، `core/ModuleRegistry.php (اسکن مانیفست‌ها)` |
| [`modules/pterodactyl/review_fields.php`](../../modules/pterodactyl/review_fields.php) | فیلدهای بررسی تحویل سفارش | `views/admin/partials/service_orders.php (انتخاب بر اساس ماژول سفارش)` |
| [`modules/pterodactyl/service_access.php`](../../modules/pterodactyl/service_access.php) | نمایش اطلاعات دسترسی سرویس | `modules/pterodactyl/ServicePage.php` |
| [`modules/pterodactyl/service_tabs.php`](../../modules/pterodactyl/service_tabs.php) | زبانه‌های جزئیات سرویس | `modules/pterodactyl/ServicePage.php` |
| [`modules/virtualizor/Admin.php`](../../modules/virtualizor/Admin.php) | داده و عملیات مدیریتی ماژول | `controllers/Admin/ServerController.php و کنترلرهای مدیریت (کلاس وابسته به ماژول)` |
| [`modules/virtualizor/Checkout.php`](../../modules/virtualizor/Checkout.php) | فیلدها و قواعد سفارش ماژول | `core/ModuleCheckout.php (انتخاب کلاس ماژول)` |
| [`modules/virtualizor/ServicePage.php`](../../modules/virtualizor/ServicePage.php) | گردآوری داده و انتخاب قالب جزئیات سرویس | `core/ServicePage.php (انتخاب کلاس ماژول)` |
| [`modules/virtualizor/VirtualizorModule.php`](../../modules/virtualizor/VirtualizorModule.php) | پیاده‌سازی اتصال، تخصیص و مدیریت چرخهٔ سرویس | `modules/virtualizor/module.json و core/ModuleRegistry.php` |
| [`modules/virtualizor/checkout_fields.php`](../../modules/virtualizor/checkout_fields.php) | فیلدهای انتخاب تنظیمات ماژول هنگام سفارش | `modules/virtualizor/Checkout.php` |
| [`modules/virtualizor/config_form.php`](../../modules/virtualizor/config_form.php) | فرم پیکربندی محصول | `modules/virtualizor/VirtualizorModule.php` |
| [`modules/virtualizor/module.json`](../../modules/virtualizor/module.json) | مانیفست شناسایی ماژول | `modules/virtualizor/VirtualizorModule.php`، `core/ModuleRegistry.php (اسکن مانیفست‌ها)` |
| [`modules/virtualizor/service_access.php`](../../modules/virtualizor/service_access.php) | نمایش اطلاعات دسترسی سرویس | `modules/virtualizor/ServicePage.php` |
| [`modules/virtualizor/service_metrics.php`](../../modules/virtualizor/service_metrics.php) | نمایش سنجه‌های سرویس | `modules/virtualizor/ServicePage.php` |
| [`modules/virtualizor/service_tabs.php`](../../modules/virtualizor/service_tabs.php) | زبانه‌های جزئیات سرویس | `modules/virtualizor/ServicePage.php` |
