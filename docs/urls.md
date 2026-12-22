# فهرست URLهای سایت

این فهرست مسیرهای ثبت‌شدهٔ برنامه را نسبت به دامنهٔ سایت نشان می‌دهد. مقدارهایی مانند `{id}` و `{action}` جای‌نگهدارند. مسیرهای پنل و عملیات مربوط به حساب یا سرویس، طبق کنترل دسترسی برنامه در دسترس‌اند. فایل‌های استاتیک مانند تصاویر و CSS در [نقشهٔ دارایی‌ها](file-map/assets.md) آمده‌اند.

## عمومی

| URL | روش HTTP | کاربرد |
|---|---|---|
| `/` | `GET` | صفحهٔ اصلی و معرفی خدمات |
| `/vps` | `GET` | دستهٔ سرورهای مجازی |
| `/vps-iran` | `GET` | پلن‌های سرور مجازی ایران |
| `/vps-iran-ryzen` | `GET` | پلن‌های سرور مجازی رایزن ایران |
| `/games` | `GET` | دستهٔ گیم‌سرورها |
| `/vmp` | `GET` | پلن‌های سرور VMP |
| `/minecraft` | `GET` | پلن‌های سرور ماینکرافت |
| `/minecraft-ryzen` | `GET` | پلن‌های ماینکرافت رایزن |
| `/cs-1.6` | `GET` | پلن‌های کانتر ۱.۶ |
| `/rust-ryzen` | `GET` | معرفی و استعلام سرور راست رایزن |
| `/cs2` | `GET` | پلن‌های کانتر استرایک ۲ |
| `/app-servers` | `GET` | دستهٔ آپ سرورها |
| `/hosting` | `GET` / `HEAD` | انتقال دائمی به `/app-servers` |
| `/sinusbot` | `GET` | معرفی و استعلام میزبانی سینوس بات |
| `/database` | `GET` | معرفی و استعلام میزبانی دیتابیس |
| `/teamspeak` | `GET` | پلن‌های سرور تیم‌اسپیک |
| `/robots.txt` | `GET` | راهنمای خزنده‌های وب |
| `/sitemap.xml` | `GET` | نقشهٔ XML صفحات عمومی |

## استعلام قیمت

| URL | روش HTTP | کاربرد |
|---|---|---|
| `/api/pricing/calculate` | `POST` | محاسبهٔ قیمت انتخاب کاربر و ساخت لینک تسویه |

## حساب و ورود

| URL | روش HTTP | کاربرد |
|---|---|---|
| `/auth/login` | `GET`، `POST` | نمایش فرم و پردازش ورود مشتری |
| `/auth/register` | `GET`، `POST` | نمایش فرم و ساخت حساب مشتری |
| `/auth/forgot-password` | `GET`، `POST` | نمایش و ارسال درخواست بازیابی رمز |
| `/auth/session` | `GET` | بررسی نشست مرورگر |
| `/auth/start` | `GET` | شروع دوبارهٔ بررسی نشست |
| `/auth/login/sms` | `GET` | فرم ورود با شمارهٔ تأییدشده |
| `/auth/login/sms/request` | `POST` | درخواست کد ورود پیامکی |
| `/auth/login/sms/verify` | `POST` | بررسی کد پیامک و عامل دوم |
| `/auth/callback` | `GET` | دریافت نتیجهٔ ورود متمرکز Venux Core |
| `/auth/logout` | `POST` | پایان نشست مشتری |

## فروشگاه، سفارش و مالی

| URL | روش HTTP | کاربرد |
|---|---|---|
| `/client/store` | `GET` | فهرست محصولات فروشگاه |
| `/client/store/custom` | `GET` | انتقال نشانی قدیمی به فروشگاه |
| `/client/store/custom/{group}` | `GET` | فرم سفارش سفارشی با تنظیمات گروه |
| `/client/store/custom/{group}/{server}` | `GET` | ساخت سرویس اختصاصی روی سرور مشخص |
| `/order/checkout` | `GET` | نمایش تسویه و اطلاعات سفارش |
| `/order/custom-quote` | `POST` | قیمت نهایی، گزینه‌های تحویل و کلید خرید در فرم سفارش سفارشی |
| `/order/process` | `POST` | ثبت سفارش و شروع جریان پرداخت یا تحویل |
| `/order/callback` | `GET` | بازگشت از درگاه و بررسی نتیجهٔ پرداخت |
| `/client/orders/{id}/pay` | `POST` | ادامهٔ پرداخت سفارش موجود |
| `/client/invoices` | `GET` | فاکتورها و وضعیت پرداخت و تحویل |
| `/client/invoices/{id}/pay` | `POST` | پرداخت فاکتور تمدید |
| `/client/wallet/topup` | `GET`، `POST` | فرم و درخواست شارژ کیف پول |

## پنل مشتری و پشتیبانی

| URL | روش HTTP | کاربرد |
|---|---|---|
| `/client` | `GET` | پیشخوان مشتری |
| `/client/services` | `GET` | فهرست سرویس‌های مشتری |
| `/client/services/{id}` | `GET` | جزئیات یک سرویس |
| `/client/services/{id}/action/{action}` | `POST` | درخواست اجرای عملیات روی سرویس |
| `/client/tickets` | `GET` | فهرست تیکت‌های مشتری |
| `/client/tickets/new` | `GET`، `POST` | فرم و ثبت تیکت جدید |
| `/client/tickets/{id}` | `GET` | جزئیات و گفتگوهای تیکت |
| `/client/tickets/{id}/reply` | `POST` | ثبت پاسخ مشتری به تیکت |
| `/ticket-attachments/{id}` | `GET` | دانلود پیوست با بررسی دسترسی |
| `/client/news` | `GET` | فهرست اطلاعیه‌ها |
| `/client/news/{id}` | `GET` | نمایش یک خبر یا اطلاعیه |
| `/client/profile` | `GET`، `POST` | نمایش و به‌روزرسانی حساب مشتری |

## مدیریت دسترسی و سلامت

| URL | روش HTTP | کاربرد |
|---|---|---|
| `/admin` | `GET` | پیشخوان مدیریت |
| `/admin/login` | `GET`، `POST` | فرم و پردازش ورود کارکنان |
| `/admin/accounts` | `GET`، `POST` | نمایش و مدیریت حساب‌های کارکنان |
| `/admin/logout` | `POST` | پایان نشست مدیریت |
| `/admin/config` | `GET` | صفحهٔ تنظیمات |
| `/admin/config/save` | `POST` | ذخیرهٔ تنظیمات |
| `/admin/logs` | `GET` | مشاهدهٔ گزارش‌ها |
| `/admin/logs/clear` | `POST` | پاک‌کردن گزارش‌ها |
| `/admin/health` | `GET` | نمایش سلامت و وضعیت رسیدگی |

## مدیریت زیرساخت و سرویس

| URL | روش HTTP | کاربرد |
|---|---|---|
| `/admin/servers` | `GET` | فهرست سرورهای ارائه‌دهنده |
| `/admin/servers/save` | `POST` | ثبت یا ویرایش سرور |
| `/admin/servers/delete` | `POST` | حذف تعریف سرور |
| `/admin/servers/test-connection` | `POST` | بررسی اتصال ارائه‌دهنده |
| `/admin/modules/{module}/{endpoint}` | `GET` | دریافت دادهٔ زندهٔ ماژول انتخاب‌شده |
| `/admin/os-templates` | `GET` | فهرست الگوهای سیستم‌عامل |
| `/admin/os-templates/save` | `POST` | ثبت یا ویرایش الگو |
| `/admin/os-templates/delete` | `POST` | حذف الگوی سیستم‌عامل |
| `/admin/services` | `GET` | فهرست سرویس‌ها و صف سفارش |
| `/admin/services/{id}` | `GET` | جزئیات سرویس برای مدیر |
| `/admin/services/{id}/settings` | `POST` | پیش‌نمایش یا ذخیرهٔ تنظیمات سرویس |
| `/admin/services/{id}/action/{action}` | `POST` | درخواست عملیات مدیریتی روی سرویس |
| `/admin/orders/{id}/deliver` | `POST` | تحویل سفارش |
| `/admin/orders/{id}/review` | `POST` | ثبت نتیجهٔ بررسی سفارش |

## مدیریت کاتالوگ و قیمت

| URL | روش HTTP | کاربرد |
|---|---|---|
| `/admin/rates` | `GET` | نرخ منابع و الگوهای قیمت |
| `/admin/pricing-templates/save` | `POST` | ثبت یا ویرایش الگوی قیمت |
| `/admin/pricing-templates/delete` | `POST` | حذف الگوی قیمت |
| `/admin/products` | `GET` | فهرست محصول‌ها و گروه‌ها |
| `/admin/products/save` | `POST` | ثبت یا ویرایش محصول |
| `/admin/products/delete` | `POST` | حذف محصول |
| `/admin/products/groups/save` | `POST` | ثبت یا ویرایش گروه محصول |
| `/admin/products/groups/delete` | `POST` | حذف گروه محصول |
| `/admin/discounts` | `GET` | فهرست کدهای تخفیف |
| `/admin/discounts/save` | `POST` | ثبت یا ویرایش تخفیف |
| `/admin/discounts/delete` | `POST` | حذف تخفیف |

## مدیریت مشتریان، پشتیبانی و اخبار

| URL | روش HTTP | کاربرد |
|---|---|---|
| `/admin/customers` | `GET` | فهرست مشتریان |
| `/admin/tickets` | `GET` | فهرست تیکت‌ها |
| `/admin/tickets/{id}` | `GET` | جزئیات تیکت در مدیریت |
| `/admin/tickets/{id}/reply` | `POST` | ثبت پاسخ کارکنان |
| `/admin/departments` | `GET` | فهرست دپارتمان‌های پشتیبانی |
| `/admin/departments/save` | `POST` | ثبت یا ویرایش دپارتمان |
| `/admin/departments/delete` | `POST` | حذف دپارتمان |
| `/admin/news` | `GET` | فهرست اخبار در مدیریت |
| `/admin/news/save` | `POST` | ثبت یا ویرایش خبر |
| `/admin/news/delete` | `POST` | حذف خبر |

## نصب

| URL | روش HTTP | کاربرد |
|---|---|---|
| `/setup` | `GET`، `POST` | نمایش و ارسال فرم نصب دیتابیس |
| `/setup.php` | `GET`، `POST` | آدرس مستقیم همان ویزارد نصب |

مسیر قدیمی `/index.html` در تنظیمات وب‌سرور به صفحهٔ اصلی هدایت می‌شود. برای ارتباط هر صفحهٔ پنل با قالب PHP، [نقشهٔ قالب‌های پنل](panel-pages.md) را ببینید.
