# ورودی، پیکربندی و مسیرها

[بازگشت به نقشه](README.md)

| فایل | نقش | فراخوانی یا مصرف |
|---|---|---|
| [`.cpanel.yml`](../../.cpanel.yml) | فرمان انتشار cPanel | `cPanel هنگام Deploy HEAD Commit` |
| [`.gitignore`](../../.gitignore) | قواعد خارج‌کردن فایل‌های محلی و تولیدی از Git | `Git هنگام بررسی فایل‌های محلی` |
| [`.htaccess`](../../.htaccess) | بازنویسی مسیرها و محدودیت دسترسی وب | `Apache یا LiteSpeed برای درخواست وب` |
| [`config/core_config.php`](../../config/core_config.php) | بارگذاری تنظیمات Venux Core و آدرس سایت | `core/VenuxCoreBridge.php`، `core/bootstrap.php` |
| [`config/database.php`](../../config/database.php) | تنظیمات اتصال و ساخت PDO | `core/Database.php`، `core/bootstrap.php` |
| [`index.php`](../../index.php) | ورودی وب و ثبت مسیرها | `.htaccess و ورودی وب`، `controllers/LandingController.php`، `modules/virtualizor/Admin.php`، `modules/virtualizor/VirtualizorModule.php`، `setup.php`، `tests/operations.php`، `tests/provider.php`، `tests/release.sh` |
| [`routes/admin.php`](../../routes/admin.php) | ثبت مسیرهای مدیریت | `index.php` |
| [`routes/auth.php`](../../routes/auth.php) | ثبت مسیرهای حساب و ورود | `index.php`، `tests/operations.php` |
| [`routes/client.php`](../../routes/client.php) | ثبت مسیرهای پنل مشتری | `index.php` |
| [`routes/orders.php`](../../routes/orders.php) | ثبت مسیرهای سفارش و پرداخت | `index.php` |
| [`routes/public.php`](../../routes/public.php) | ثبت مسیرهای سایت عمومی و قیمت زنده | `index.php`، `tests/operations.php`، `tests/release.sh` |
| [`setup.php`](../../setup.php) | پردازش ویزارد اتصال و نصب | `.htaccess و routes/public.php`، `config/database.php`، `routes/public.php`، `views/errors/500.php` |
