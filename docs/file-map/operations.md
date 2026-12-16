# استقرار و آزمون

[بازگشت به نقشه](README.md)

| فایل | نقش | فراخوانی یا مصرف |
|---|---|---|
| [`.github/workflows/checks.yml`](../../.github/workflows/checks.yml) | آزمون نحو، انتشار و آزمون یکپارچه در GitHub Actions | `GitHub Actions روی push و pull request` |
| [`deploy/operations.md`](../../deploy/operations.md) | رویهٔ انتشار، بازگردانی و دسترسی کارکنان | `docs/deployment.md و مسئول انتشار` |
| [`deploy/release.sh`](../../deploy/release.sh) | انتشار کنترل‌شده، مهاجرت و بازگردانی فایل‌ها | `.cpanel.yml و tests/release.sh` |
| [`tests/billing.php`](../../tests/billing.php) | راه‌اندازی دیتابیس موقت و آزمون سفارش، پرداخت و تحویل | `.github/workflows/checks.yml و اجرای دستی CLI` |
| [`tests/operations.php`](../../tests/operations.php) | آزمون عملیات، قالب‌ها و مسیرها روی دادهٔ آزمایشی | `tests/billing.php` |
| [`tests/provider.php`](../../tests/provider.php) | پاسخ‌های ساختگی API برای آزمون‌ها | `.github/workflows/checks.yml هنگام اجرای سرور آزمایشی PHP` |
| [`tests/release.sh`](../../tests/release.sh) | آزمون انتشار، پاک‌سازی فایل قدیمی و بازگردانی | `.github/workflows/checks.yml و اجرای دستی Bash` |
