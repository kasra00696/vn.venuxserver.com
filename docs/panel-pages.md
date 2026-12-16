# نقشهٔ قالب‌های پنل مدیریت و پنل کاربری

مسیرهای زیر به قالب‌های PHP داخل `views/` می‌رسند. پارامتر `{id}` شناسهٔ همان سرویس، تیکت یا خبر است.

## پنل مدیریت

| آدرس | قالب PHP |
|---|---|
| `/admin` | `views/admin/dashboard.php` |
| `/admin/login` | `views/admin/login.php` |
| `/admin/accounts` | `views/admin/accounts.php` |
| `/admin/config` | `views/admin/config.php` |
| `/admin/servers` | `views/admin/servers.php` |
| `/admin/logs` | `views/admin/logs.php` |
| `/admin/health` | `views/admin/health.php` |
| `/admin/rates` | `views/admin/rates.php` |
| `/admin/products` | `views/admin/products.php` |
| `/admin/services` | `views/admin/services.php` |
| `/admin/services/{id}` | `views/admin/service_detail.php` |
| `POST /admin/services/{id}/settings` هنگام پیش‌نمایش تغییر منابع | `views/admin/resource_preview.php` |
| `/admin/customers` | `views/admin/customers.php` |
| `/admin/tickets` | `views/admin/tickets.php` |
| `/admin/tickets/{id}` | `views/admin/ticket_detail.php` |
| `/admin/discounts` | `views/admin/discounts.php` |
| `/admin/departments` | `views/admin/departments.php` |
| `/admin/os-templates` | `views/admin/os_templates.php` |
| `/admin/news` | `views/admin/news.php` |

سربرگ، پابرگ و منوی مدیریت در `views/admin/layout/` هستند. فرم‌های محصول و گروه محصول در `views/admin/partials/products/` و فهرست سفارش‌ها در `views/admin/partials/service_orders.php` قرار دارند.

## پنل کاربری

| آدرس | قالب PHP |
|---|---|
| `/client` و `/client/dashboard` | `views/client/dashboard.php` |
| `/client/store` | `views/client/store.php` |
| `/client/store/custom` | `views/client/store_custom.php` |
| `/client/services` | `views/client/services.php` |
| `/client/services/{id}` | `views/client/service_detail.php` |
| `/client/tickets` | `views/client/tickets.php` |
| `/client/tickets/new` | `views/client/new_ticket.php` |
| `/client/tickets/{id}` | `views/client/ticket_detail.php` |
| `/client/invoices` | `views/client/invoices.php` |
| `/client/wallet/topup` | `views/client/wallet_topup.php` |
| `/client/news` | `views/client/news.php` |
| `/client/news/{id}` | `views/client/news_detail.php` |
| `/client/profile` | `views/client/profile.php` |
| `/order/checkout` | `views/client/checkout.php` |
| `/auth/login` | `views/client/login.php` |
| `/auth/register` | `views/client/register.php` |
| `/auth/forgot-password` | `views/client/forgot_password.php` |
| `POST /auth/login` یا `POST /auth/register` هنگام انتقال نشست به Venux Core | `views/client/core_handoff.php` |

سربرگ و پابرگ در `views/client/layout/` هستند. منوی موبایل و دسکتاپ لینک‌ها و زیرمنوها را از `views/client/layout/navigation.php` می‌خوانند. کارت‌های سرویس، پیگیری سفارش، نشان وضعیت تیکت و اجزای فرم ورود و ثبت‌نام در `views/client/partials/` قرار دارند.

## اجزای مشترک و مسیرهای عملیاتی

- هر دو پنل پیام موفقیت و خطا و دکمهٔ تغییر پوسته را از `views/layout/` و منطق تغییر پوسته را از `assets/js/panel-theme.js` می‌گیرند.
- بخش‌هایی مثل انتخاب سیستم‌عامل در پرداخت، مشخصات دسترسی و تب‌های سرویس و فرم بررسی تحویل از فایل‌های PHP داخل `modules/` فراخوانی می‌شوند. ماژول انتخاب‌شده مشخص می‌کند کدام بخش نمایش داده شود.
- دانلود پیوست، استعلام ماژول، بررسی نشست، مسیر قدیمی ورود مدیریت و بازگشت از پرداخت یا ورود متمرکز، صفحهٔ مستقلی در این فهرست ندارند. این مسیرها فایل، پاسخ داده یا تغییر مسیر برمی‌گردانند.
