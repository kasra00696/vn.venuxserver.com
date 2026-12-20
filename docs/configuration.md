# نصب و تنظیمات

[تنظیم اتصال](../config/database.php) مقادیر `DB_HOST`، `DB_PORT`، `DB_NAME`، `DB_USER` و `DB_PASS` را از محیط یا فایل محلی می‌خواند. [تنظیمات Venux Core](../config/core_config.php) نشانی سایت و Core را از `VNSERVER_BASE_URL` و `VENUX_CORE_URL` می‌گیرد و کلید Core را از `VENUX_API_SECRET` یا فایل محلی بارگذاری می‌کند.

- `VNSERVER_CONFIG_DIR` مسیر فایل‌های ویژهٔ محیط را تعیین می‌کند.
- `database_credentials.php`، `core_secrets.local.php`، `service_credentials.local.php` و `installed.lock` فایل‌های محلی هستند. مقادیر واقعی را وارد Git نکنید.
- در نصب تازه، `/setup` ویزارد اتصال و ایجاد ساختار پایگاه داده را باز می‌کند. در محیط راه‌اندازی‌شده، ویزارد وضعیت نصب را نمایش می‌دهد.
- ایجاد مدیر اولیه از طریق [راهنمای اجرای CLI](../deploy/operations.md#staff-access) انجام می‌شود.
