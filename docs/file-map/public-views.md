# قالب‌های عمومی و مشترک

[بازگشت به نقشه](README.md)

| فایل | نقش | فراخوانی یا مصرف |
|---|---|---|
| [`views/configure/index.php`](../../views/configure/index.php) | صفحهٔ پیکربندی عمومی | `controllers/LandingController.php` |
| [`views/configure/minecraft.php`](../../views/configure/minecraft.php) | صفحهٔ پیکربندی minecraft | `controllers/LandingController.php`، `tests/release.sh` |
| [`views/configure/partials/hero.php`](../../views/configure/partials/hero.php) | بنر اصلی صفحهٔ پیکربندی | `views/configure/index.php`، `views/configure/minecraft.php`، `views/configure/vps.php` |
| [`views/configure/partials/live-catalog.php`](../../views/configure/partials/live-catalog.php) | نتایج زندهٔ پلن‌های قابل سفارش | `views/configure/index.php`، `views/configure/minecraft.php`، `views/configure/vps.php` |
| [`views/configure/vps.php`](../../views/configure/vps.php) | صفحهٔ پیکربندی vps | `controllers/LandingController.php` |
| [`views/errors/404.php`](../../views/errors/404.php) | صفحهٔ مسیر پیدا نشده | `core/Router.php` |
| [`views/errors/500.php`](../../views/errors/500.php) | صفحهٔ خطای پردازش | `index.php` |
| [`views/landing/cs-1.6.php`](../../views/landing/cs-1.6.php) | صفحهٔ عمومی cs-1.6 | `controllers/LandingController.php از مسیر routes/public.php` |
| [`views/landing/cs2.php`](../../views/landing/cs2.php) | صفحهٔ عمومی cs2 | `controllers/LandingController.php از مسیر routes/public.php` |
| [`views/landing/database.php`](../../views/landing/database.php) | صفحهٔ عمومی database | `controllers/LandingController.php از مسیر routes/public.php` |
| [`views/landing/games.php`](../../views/landing/games.php) | صفحهٔ عمومی games | `controllers/LandingController.php از مسیر routes/public.php` |
| [`views/landing/hosting.php`](../../views/landing/hosting.php) | صفحهٔ عمومی hosting | `controllers/LandingController.php از مسیر routes/public.php` |
| [`views/landing/index.php`](../../views/landing/index.php) | صفحهٔ عمومی خانه | `controllers/LandingController.php از مسیر routes/public.php` |
| [`views/landing/minecraft-ryzen.php`](../../views/landing/minecraft-ryzen.php) | صفحهٔ عمومی minecraft-ryzen | `controllers/LandingController.php از مسیر routes/public.php` |
| [`views/landing/minecraft.php`](../../views/landing/minecraft.php) | صفحهٔ عمومی minecraft | `tests/release.sh`، `controllers/LandingController.php از مسیر routes/public.php` |
| [`views/landing/partials/after-plans.php`](../../views/landing/partials/after-plans.php) | راهنمای بعد از انتخاب پلن | `views/landing/partials/page-end.php` |
| [`views/landing/partials/choices.php`](../../views/landing/partials/choices.php) | کارت خدمات و انتخاب پلن | `views/landing/cs-1.6.php`، `views/landing/cs2.php`، `views/landing/database.php`، `views/landing/games.php`، `views/landing/hosting.php`، `views/landing/minecraft-ryzen.php`، `views/landing/minecraft.php`، `views/landing/rust-ryzen.php`، `views/landing/sinusbot.php`، `views/landing/teamspeak.php`، `views/landing/vmp.php`، `views/landing/vps-iran-ryzen.php`، `views/landing/vps-iran.php`، `views/landing/vps.php` |
| [`views/landing/partials/guide.php`](../../views/landing/partials/guide.php) | راهنمای انتخاب سرویس | `views/landing/cs-1.6.php`، `views/landing/cs2.php`، `views/landing/database.php`، `views/landing/games.php`، `views/landing/hosting.php`، `views/landing/index.php`، `views/landing/minecraft-ryzen.php`، `views/landing/minecraft.php`، `views/landing/rust-ryzen.php`، `views/landing/sinusbot.php`، `views/landing/teamspeak.php`، `views/landing/vmp.php`، `views/landing/vps-iran-ryzen.php`، `views/landing/vps-iran.php`، `views/landing/vps.php` |
| [`views/landing/partials/page-end.php`](../../views/landing/partials/page-end.php) | پرسش‌ها، دادهٔ ساختاریافته و پایان لندینگ | `views/landing/cs-1.6.php`، `views/landing/cs2.php`، `views/landing/database.php`، `views/landing/games.php`، `views/landing/hosting.php`، `views/landing/index.php`، `views/landing/minecraft-ryzen.php`، `views/landing/minecraft.php`، `views/landing/rust-ryzen.php`، `views/landing/sinusbot.php`، `views/landing/teamspeak.php`، `views/landing/vmp.php`، `views/landing/vps-iran-ryzen.php`، `views/landing/vps-iran.php`، `views/landing/vps.php` |
| [`views/landing/partials/page-start.php`](../../views/landing/partials/page-start.php) | متادیتا، سربرگ و بنر مشترک لندینگ | `views/landing/cs-1.6.php`، `views/landing/cs2.php`، `views/landing/database.php`، `views/landing/games.php`، `views/landing/hosting.php`، `views/landing/index.php`، `views/landing/minecraft-ryzen.php`، `views/landing/minecraft.php`، `views/landing/rust-ryzen.php`، `views/landing/sinusbot.php`، `views/landing/teamspeak.php`، `views/landing/vmp.php`، `views/landing/vps-iran-ryzen.php`، `views/landing/vps-iran.php`، `views/landing/vps.php` |
| [`views/landing/partials/plan-cards.php`](../../views/landing/partials/plan-cards.php) | کارت مشترک پلن | `views/landing/partials/choices.php`، `views/landing/partials/purchase-plans.php` |
| [`views/landing/partials/purchase-plans.php`](../../views/landing/partials/purchase-plans.php) | نمایش پلن‌های قابل سفارش در خانه و دسته‌ها | `views/landing/games.php`، `views/landing/hosting.php`، `views/landing/index.php`، `views/landing/vps.php` |
| [`views/landing/rust-ryzen.php`](../../views/landing/rust-ryzen.php) | صفحهٔ عمومی rust-ryzen | `controllers/LandingController.php از مسیر routes/public.php` |
| [`views/landing/sinusbot.php`](../../views/landing/sinusbot.php) | صفحهٔ عمومی sinusbot | `controllers/LandingController.php از مسیر routes/public.php` |
| [`views/landing/teamspeak.php`](../../views/landing/teamspeak.php) | صفحهٔ عمومی teamspeak | `controllers/LandingController.php از مسیر routes/public.php` |
| [`views/landing/vmp.php`](../../views/landing/vmp.php) | صفحهٔ عمومی vmp | `controllers/LandingController.php از مسیر routes/public.php` |
| [`views/landing/vps-iran-ryzen.php`](../../views/landing/vps-iran-ryzen.php) | صفحهٔ عمومی vps-iran-ryzen | `controllers/LandingController.php از مسیر routes/public.php` |
| [`views/landing/vps-iran.php`](../../views/landing/vps-iran.php) | صفحهٔ عمومی vps-iran | `controllers/LandingController.php از مسیر routes/public.php` |
| [`views/landing/vps.php`](../../views/landing/vps.php) | صفحهٔ عمومی vps | `controllers/LandingController.php از مسیر routes/public.php` |
| [`views/layout/flash-messages.php`](../../views/layout/flash-messages.php) | پیام‌های یک‌بارمصرف موفقیت و خطا | `views/admin/layout/header.php`، `views/client/layout/header.php` |
| [`views/layout/footer.php`](../../views/layout/footer.php) | پابرگ و پایان چیدمان | `views/configure/index.php`، `views/configure/minecraft.php`، `views/configure/vps.php`، `views/landing/partials/page-end.php` |
| [`views/layout/header.php`](../../views/layout/header.php) | سربرگ و شروع چیدمان | `views/configure/index.php`، `views/configure/minecraft.php`، `views/configure/vps.php`، `views/landing/partials/page-start.php` |
| [`views/layout/icons.php`](../../views/layout/icons.php) | آیکن‌های مشترک | `views/layout/header.php` |
| [`views/layout/pagination.php`](../../views/layout/pagination.php) | پیوندهای صفحه‌بندی | `views/admin/partials/service_orders.php`، `views/admin/services.php`، `views/admin/ticket_detail.php`، `views/admin/tickets.php`، `views/client/invoices.php`، `views/client/partials/order-tracking.php`، `views/client/services.php`، `views/client/ticket_detail.php`، `views/client/tickets.php` |
| [`views/layout/resource-quote.php`](../../views/layout/resource-quote.php) | فرم استعلام منابع | `views/client/store_custom.php`، `views/configure/index.php` |
| [`views/layout/standalone.php`](../../views/layout/standalone.php) | آغاز چیدمان صفحهٔ مستقل | `views/admin/login.php`، `views/client/forgot_password.php`، `views/client/partials/auth-form-start.php`، `views/client/wallet_topup.php`، `views/layout/status.php`، `views/setup/index.php` |
| [`views/layout/status.php`](../../views/layout/status.php) | قالب پیام وضعیت و لینک‌های ادامه | `views/errors/404.php`، `views/errors/500.php`، `views/setup/already-configured.php` |
| [`views/layout/theme-init.php`](../../views/layout/theme-init.php) | اعمال پوسته در شروع رندر | `views/admin/layout/header.php`، `views/client/layout/header.php`، `views/layout/header.php`، `views/layout/standalone.php` |
| [`views/layout/theme-toggle.php`](../../views/layout/theme-toggle.php) | دکمه تغییر پوسته | `views/admin/layout/header.php`، `views/client/layout/header.php` |
| [`views/setup/already-configured.php`](../../views/setup/already-configured.php) | وضعیت نصب انجام‌شده | `setup.php` |
| [`views/setup/index.php`](../../views/setup/index.php) | قالب ویزارد نصب | `setup.php` |
