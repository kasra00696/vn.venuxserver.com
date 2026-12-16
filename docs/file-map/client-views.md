# قالب‌های مشتری

[بازگشت به نقشه](README.md)

| فایل | نقش | فراخوانی یا مصرف |
|---|---|---|
| [`views/client/checkout.php`](../../views/client/checkout.php) | تکمیل سفارش | `controllers/OrderController.php`، `tests/release.sh` |
| [`views/client/core_handoff.php`](../../views/client/core_handoff.php) | فرم انتقال نشست به Venux Core | `controllers/Client/AuthController.php` |
| [`views/client/dashboard.php`](../../views/client/dashboard.php) | پیشخوان | `controllers/Client/DashboardController.php` |
| [`views/client/forgot_password.php`](../../views/client/forgot_password.php) | فرم بازیابی رمز | `controllers/Client/AuthController.php` |
| [`views/client/invoices.php`](../../views/client/invoices.php) | فاکتورها و وضعیت پرداخت | `controllers/Client/BillingController.php` |
| [`views/client/layout/desktop-navigation.php`](../../views/client/layout/desktop-navigation.php) | ظرف منوی دسکتاپ | `views/client/layout/header.php` |
| [`views/client/layout/footer.php`](../../views/client/layout/footer.php) | پابرگ و پایان چیدمان | `views/client/checkout.php`، `views/client/dashboard.php`، `views/client/invoices.php`، `views/client/new_ticket.php`، `views/client/news.php`، `views/client/news_detail.php`، `views/client/profile.php`، `views/client/service_detail.php`، `views/client/services.php`، `views/client/store.php`، `views/client/store_custom.php`، `views/client/ticket_detail.php`، `views/client/tickets.php` |
| [`views/client/layout/header.php`](../../views/client/layout/header.php) | سربرگ و شروع چیدمان | `views/client/checkout.php`، `views/client/dashboard.php`، `views/client/invoices.php`، `views/client/new_ticket.php`، `views/client/news.php`، `views/client/news_detail.php`، `views/client/profile.php`، `views/client/service_detail.php`، `views/client/services.php`، `views/client/store.php`، `views/client/store_custom.php`، `views/client/ticket_detail.php`، `views/client/tickets.php` |
| [`views/client/layout/mobile-navigation.php`](../../views/client/layout/mobile-navigation.php) | ظرف کشویی منوی موبایل | `views/client/layout/header.php` |
| [`views/client/layout/navigation.php`](../../views/client/layout/navigation.php) | لینک‌های منو | `views/client/layout/desktop-navigation.php`، `views/client/layout/mobile-navigation.php` |
| [`views/client/login.php`](../../views/client/login.php) | فرم ورود | `controllers/Client/AuthController.php (انتخاب قالب ورود)` |
| [`views/client/new_ticket.php`](../../views/client/new_ticket.php) | فرم تیکت تازه | `controllers/Client/TicketController.php` |
| [`views/client/news.php`](../../views/client/news.php) | اخبار و اطلاعیه‌ها | `controllers/Client/NewsController.php` |
| [`views/client/news_detail.php`](../../views/client/news_detail.php) | متن خبر | `controllers/Client/NewsController.php` |
| [`views/client/partials/auth-captcha.php`](../../views/client/partials/auth-captcha.php) | کنترل‌های تصویر و پاسخ کپچا | `views/client/login.php`، `views/client/register.php` |
| [`views/client/partials/auth-form-start.php`](../../views/client/partials/auth-form-start.php) | شروع فرم ورود و ثبت‌نام و پیام‌ها | `views/client/login.php`، `views/client/register.php` |
| [`views/client/partials/order-tracking.php`](../../views/client/partials/order-tracking.php) | نمایش وضعیت سفارش | `views/client/invoices.php` |
| [`views/client/partials/service_cards.php`](../../views/client/partials/service_cards.php) | کارت‌های سرویس مشتری | `views/client/dashboard.php`، `views/client/services.php` |
| [`views/client/partials/ticket-status.php`](../../views/client/partials/ticket-status.php) | نشان وضعیت تیکت | `views/client/ticket_detail.php`، `views/client/tickets.php` |
| [`views/client/profile.php`](../../views/client/profile.php) | مشخصات حساب | `controllers/Client/ProfileController.php` |
| [`views/client/register.php`](../../views/client/register.php) | فرم ثبت‌نام | `controllers/Client/AuthController.php (انتخاب قالب ثبت‌نام)` |
| [`views/client/service_detail.php`](../../views/client/service_detail.php) | جزئیات سرویس | `controllers/Client/ServiceController.php` |
| [`views/client/services.php`](../../views/client/services.php) | فهرست سرویس‌ها | `controllers/Client/ServiceController.php` |
| [`views/client/store.php`](../../views/client/store.php) | فهرست محصولات فروشگاه | `controllers/Client/StoreController.php` |
| [`views/client/store_custom.php`](../../views/client/store_custom.php) | پیکربندی سرویس دلخواه در فروشگاه | `controllers/Client/StoreController.php` |
| [`views/client/ticket_detail.php`](../../views/client/ticket_detail.php) | جزئیات و پاسخ‌های تیکت | `controllers/Client/TicketController.php` |
| [`views/client/tickets.php`](../../views/client/tickets.php) | فهرست تیکت‌ها | `controllers/Client/TicketController.php` |
| [`views/client/wallet_topup.php`](../../views/client/wallet_topup.php) | فرم شارژ کیف پول | `controllers/Client/BillingController.php` |
