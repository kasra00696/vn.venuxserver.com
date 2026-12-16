# کنترلرهای عمومی و پنل‌ها

[بازگشت به نقشه](README.md)

| فایل | نقش | فراخوانی یا مصرف |
|---|---|---|
| [`controllers/Admin/AccountController.php`](../../controllers/Admin/AccountController.php) | حساب‌های مدیر و ورود | `routes/admin.php` |
| [`controllers/Admin/AdminController.php`](../../controllers/Admin/AdminController.php) | وابستگی‌های مشترک و بررسی دسترسی مدیریت | `controllers/Admin/AccountController.php`، `controllers/Admin/CustomerController.php`، `controllers/Admin/DashboardController.php`، `controllers/Admin/NewsController.php`، `controllers/Admin/PricingController.php`، `controllers/Admin/ProductController.php`، `controllers/Admin/ServerController.php`، `controllers/Admin/ServiceController.php`، `controllers/Admin/SystemController.php`، `controllers/Admin/TicketController.php` |
| [`controllers/Admin/CustomerController.php`](../../controllers/Admin/CustomerController.php) | فهرست مشتریان | `routes/admin.php` |
| [`controllers/Admin/DashboardController.php`](../../controllers/Admin/DashboardController.php) | داده‌های پیشخوان | `controllers/Client/DashboardController.php`، `routes/admin.php`، `routes/client.php`، `tests/operations.php` |
| [`controllers/Admin/NewsController.php`](../../controllers/Admin/NewsController.php) | اخبار و اطلاعیه‌ها | `controllers/Client/NewsController.php`، `routes/admin.php`، `routes/client.php` |
| [`controllers/Admin/PricingController.php`](../../controllers/Admin/PricingController.php) | نرخ‌ها و تخفیف‌ها | `routes/admin.php` |
| [`controllers/Admin/ProductController.php`](../../controllers/Admin/ProductController.php) | محصولات و گروه‌ها | `routes/admin.php`، `tests/operations.php` |
| [`controllers/Admin/ServerController.php`](../../controllers/Admin/ServerController.php) | سرورها و الگوهای سیستم‌عامل | `routes/admin.php` |
| [`controllers/Admin/ServiceController.php`](../../controllers/Admin/ServiceController.php) | نمایش و عملیات سرویس | `controllers/Client/ServiceController.php`، `routes/admin.php`، `routes/client.php`، `tests/operations.php` |
| [`controllers/Admin/SystemController.php`](../../controllers/Admin/SystemController.php) | پیکربندی، گزارش‌ها و سلامت | `routes/admin.php`، `tests/operations.php` |
| [`controllers/Admin/TicketController.php`](../../controllers/Admin/TicketController.php) | فهرست، جزئیات و عملیات تیکت | `controllers/Client/TicketController.php`، `routes/admin.php`، `routes/client.php`، `tests/operations.php` |
| [`controllers/Client/AuthController.php`](../../controllers/Client/AuthController.php) | ورود، ثبت‌نام و انتقال نشست | `routes/auth.php`، `views/layout/header.php` |
| [`controllers/Client/BillingController.php`](../../controllers/Client/BillingController.php) | فاکتورها، کیف پول و تمدید | `routes/client.php`، `tests/operations.php` |
| [`controllers/Client/ClientController.php`](../../controllers/Client/ClientController.php) | وابستگی‌های مشترک و بررسی نشست مشتری | `controllers/Client/AuthController.php`، `controllers/Client/BillingController.php`، `controllers/Client/DashboardController.php`، `controllers/Client/NewsController.php`، `controllers/Client/ProfileController.php`، `controllers/Client/ServiceController.php`، `controllers/Client/StoreController.php`، `controllers/Client/TicketController.php`، `controllers/OrderController.php` |
| [`controllers/Client/DashboardController.php`](../../controllers/Client/DashboardController.php) | داده‌های پیشخوان | `controllers/Admin/DashboardController.php`، `routes/admin.php`، `routes/client.php`، `tests/operations.php` |
| [`controllers/Client/NewsController.php`](../../controllers/Client/NewsController.php) | اخبار و اطلاعیه‌ها | `controllers/Admin/NewsController.php`، `routes/admin.php`، `routes/client.php` |
| [`controllers/Client/ProfileController.php`](../../controllers/Client/ProfileController.php) | نمایش و ویرایش پروفایل | `routes/client.php` |
| [`controllers/Client/ServiceController.php`](../../controllers/Client/ServiceController.php) | نمایش و عملیات سرویس | `controllers/Admin/ServiceController.php`، `routes/admin.php`، `routes/client.php`، `tests/operations.php` |
| [`controllers/Client/StoreController.php`](../../controllers/Client/StoreController.php) | فروشگاه و خرید سفارشی | `routes/client.php` |
| [`controllers/Client/TicketController.php`](../../controllers/Client/TicketController.php) | فهرست، جزئیات و عملیات تیکت | `controllers/Admin/TicketController.php`، `routes/admin.php`، `routes/client.php`، `tests/operations.php` |
| [`controllers/LandingController.php`](../../controllers/LandingController.php) | لندینگ‌ها و استعلام قیمت | `routes/public.php` |
| [`controllers/OrderController.php`](../../controllers/OrderController.php) | ثبت سفارش، پرداخت و بازگشت از درگاه | `routes/client.php`، `routes/orders.php` |
