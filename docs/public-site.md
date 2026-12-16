# سایت عمومی

[مسیرهای عمومی](../routes/public.php) از [کاتالوگ خدمات](../catalog/services.php) ساخته می‌شوند. [PublicSite](../core/PublicSite.php) همان فهرست را برای sitemap استفاده می‌کند و robots.txt را هم تولید می‌کند.

- صفحهٔ اصلی در `views/landing/index.php` است.
- هر دسته و خدمت فایل هم‌نام با بخش پایانی آدرس دارد. برای نمونه `/minecraft-ryzen` از `views/landing/minecraft-ryzen.php` رندر می‌شود.
- عنوان و توضیح اختصاصی در فایل صفحه قرار دارد. راهنما، کارت‌ها و بخش‌های مشترک در `views/landing/partials/` هستند.
- دادهٔ پلن نمایشی در [plans.json](../catalog/plans.json) است. انتخاب محصول، قیمت سفارش و موجودی در مسیر خرید بررسی می‌شوند.
- سه صفحهٔ `/configure`، `/configure/vps` و `/configure/minecraft` در `views/configure/` هستند. استعلام قیمت زنده از `POST /api/pricing/calculate` انجام می‌شود.

برای افزودن لندینگ، کاتالوگ و قالب هم‌نام را با هم به‌روز کنید و لینک‌ها، canonical و sitemap را بررسی کنید.
