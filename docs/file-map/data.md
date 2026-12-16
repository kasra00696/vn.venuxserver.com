# کاتالوگ، دیتابیس و کارهای دوره‌ای

[بازگشت به نقشه](README.md)

| فایل | نقش | فراخوانی یا مصرف |
|---|---|---|
| [`catalog/plans.json`](../../catalog/plans.json) | دادهٔ پلن‌های نمایشی لندینگ | `tests/release.sh`، `views/landing/partials/page-start.php` |
| [`catalog/services.php`](../../catalog/services.php) | دسته‌ها و خدمات عمومی، عنوان و توضیح | `core/PublicSite.php` |
| [`cron/billing_runner.php`](../../cron/billing_runner.php) | اجرای دوره‌ای تمدید و تغییر وضعیت سرویس‌ها | `زمان‌بندی سرور یا اجرای دستی CLI`، `views/admin/config.php` |
| [`cron/first_admin.php`](../../cron/first_admin.php) | آماده‌سازی حساب مدیر اولیه | `اجرای دستی طبق deploy/operations.md` |
| [`cron/migrate.php`](../../cron/migrate.php) | اجرای مهاجرت دیتابیس از CLI | `deploy/release.sh و اجرای دستی CLI` |
| [`database/schema.sql`](../../database/schema.sql) | ساختار پایهٔ دیتابیس | `core/SchemaMigrations.php`، `tests/release.sh` |
