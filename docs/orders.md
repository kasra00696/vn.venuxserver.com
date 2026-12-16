# سفارش، پرداخت و تحویل

1. [SalesCatalog](../core/SalesCatalog.php) محصول قابل سفارش را تعیین می‌کند و [OrderQuote](../core/OrderQuote.php) همراه با [PricingEngine](../core/PricingEngine.php) قیمت را محاسبه می‌کند.
2. [OrderController](../controllers/OrderController.php) صفحهٔ تسویه، ثبت سفارش، ادامهٔ پرداخت و بازگشت از درگاه را مدیریت می‌کند. ثبت سفارش در [OrderPlacement](../core/OrderPlacement.php) انجام می‌شود.
3. [OrderDelivery](../core/OrderDelivery.php) تحویل را هماهنگ می‌کند. [ManualDelivery](../core/ManualDelivery.php) تحویل دستی را پوشش می‌دهد.
4. مشتری فاکتور و وضعیت سفارش را در `/client/invoices` و سرویس را در `/client/services` می‌بیند. مدیر جریان بررسی و تحویل را در `/admin/services` پیگیری می‌کند.
5. [RenewalPayment](../core/RenewalPayment.php) و [billing_runner.php](../cron/billing_runner.php) بخش‌هایی از جریان تمدید و تسویه را اجرا می‌کنند.

در بررسی خطا، وضعیت پرداخت، وضعیت تحویل و وضعیت منابع ارائه‌دهنده را جداگانه بررسی کنید.
