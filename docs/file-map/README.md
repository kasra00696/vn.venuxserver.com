# نقشهٔ فایل‌ها و پوشه‌ها

برای هر فایل ثبت‌شده در Git، نقش و محل فراخوانی یا مصرف آمده است. در فایل‌های کلاس، ستون مصرف شامل محل ارجاع به کلاس هم می‌شود. در دارایی‌ها، مصرف‌کننده قالب یا فایل داده است.

| بخش | تعداد فایل |
|---|---:|
| [ورودی، پیکربندی و مسیرها](project.md) | 12 |
| [کنترلرهای عمومی و پنل‌ها](controllers.md) | 22 |
| [کلاس‌ها و منطق مشترک](core.md) | 28 |
| [کاتالوگ، دیتابیس و کارهای دوره‌ای](data.md) | 6 |
| [ماژول‌های زیرساخت](modules.md) | 19 |
| [قالب‌های مدیریت](admin-views.md) | 25 |
| [قالب‌های مشتری](client-views.md) | 28 |
| [قالب‌های عمومی و مشترک](public-views.md) | 41 |
| [دارایی‌های رابط](assets.md) | 37 |
| [استقرار و آزمون](operations.md) | 7 |
| [مستندات](documentation.md) | 24 |

[فهرست راهنماهای پروژه](../README.md)

## شاخه‌های پوشه‌ها

```text
.github/
  workflows/
assets/
  css/
  fonts/
  images/
  js/
  services/
catalog/
config/
controllers/
  Admin/
  Client/
core/
cron/
database/
deploy/
docs/
  file-map/
modules/
  pterodactyl/
  virtualizor/
routes/
tests/
views/
  admin/
    layout/
    partials/
      products/
  client/
    layout/
    partials/
  configure/
    partials/
  errors/
  landing/
    partials/
  layout/
  setup/
```

پوشهٔ محلی `.git/` و فایل‌های پشتیبان، آپلودها و تنظیمات خصوصی خارج از این فهرست‌اند.
