# آزمون و کنترل کیفیت

[گردش کار GitHub Actions](../.github/workflows/checks.yml) نحو PHP و JavaScript، انتشار آزمایشی و آزمون‌های یکپارچه را بررسی می‌کند. خط فرمان PHP 8.3 با افزونه‌های MySQL، cURL و mbstring، Node.js و Bash در گردش کار استفاده می‌شوند.

برای آزمون یکپارچه، از یک MariaDB موقت استفاده کنید که کاربر آن بتواند دیتابیس آزمون بسازد و حذف کند. آزمون را به دیتابیس عملیاتی متصل نکنید.

```bash
# ترمینال اول
php -S 127.0.0.1:34928 tests/provider.php

# ترمینال دوم، با MariaDB موقت روی پورت 34927
php tests/billing.php 34927
bash tests/release.sh
```

[آزمون صورتحساب](../tests/billing.php) [آزمون‌های صفحات و عملیات](../tests/operations.php) را نیز اجرا می‌کند. [آزمون انتشار](../tests/release.sh) به rsync و ابزارهای معمول لینوکس نیاز دارد و انتشار و بازگردانی را در مسیر موقت بررسی می‌کند.
