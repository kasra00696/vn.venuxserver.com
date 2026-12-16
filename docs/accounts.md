# حساب‌ها و دسترسی

[مسیرهای حساب](../routes/auth.php) شامل ورود، ثبت‌نام، فراموشی رمز، بررسی نشست و بازگشت از Core هستند. [AuthController](../controllers/Client/AuthController.php) فرم‌های حساب و انتقال نشست را هماهنگ می‌کند و [VenuxCoreBridge](../core/VenuxCoreBridge.php) ارتباط با Core را انجام می‌دهد.

ورود کارکنان از `/admin/login` انجام می‌شود. [StaffAccess](../core/StaffAccess.php) نشست و نقش‌های دسترسی کارکنان را مدیریت می‌کند. برای ورود اولیه و تنظیم عامل دوم به [راهنمای عملیات](../deploy/operations.md#staff-access) مراجعه کنید.

توکن‌های نشست، کلیدهای Core و اطلاعات حساب را در مستندات، گزارش خطا یا نمونهٔ پیکربندی واقعی ثبت نکنید.
