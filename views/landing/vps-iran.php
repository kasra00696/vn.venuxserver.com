<?php

$title = 'خرید سرور مجازی ایران';
$landingDescription = 'پلن‌های سرور مجازی ایران ونوکس با پردازنده Intel Xeon را برای سایت، برنامه و محیط توسعه مقایسه کنید. مشخصات هر پلن و لینک سفارش را ببینید.';
$showPurchaseGuidance = false;
$showCustomBuildInPageEnd = false;

require __DIR__ . '/partials/page-start.php';
?>

<section class="vn-iran-intro" aria-label="معرفی پلن‌های سرور مجازی ایران">
  <div>
    <span class="vn-icon-chip"><?= $icon('server') ?></span>
    <h2>میزبانی روی زیرساخت ایران</h2>
    <p>سایت، برنامه یا محیط آزمایشی خود را در ایران میزبانی کنید.</p>
  </div>
  <div>
    <span class="vn-icon-chip"><?= $icon('cpu') ?></span>
    <h2>پردازندهٔ Intel Xeon</h2>
    <p>تعداد هسته، رم و فضای دیسک هر پلن را کنار هم مقایسه کنید.</p>
  </div>
  <div>
    <span class="vn-icon-chip"><?= $icon('receipt') ?></span>
    <h2>هزینهٔ مشخص پیش از سفارش</h2>
    <p>قیمت ماهانه و سه‌ماهه را در کارت هر پلن ببینید.</p>
  </div>
</section>

<section class="vn-section vn-iran-specs" aria-labelledby="iran-specs-title">
  <div class="vn-section-head"><h2 id="iran-specs-title">مشخصات مشترک سرویس در یک نگاه</h2></div>
  <dl>
    <div><dt>محل میزبانی</dt><dd>ایران</dd></div>
    <div><dt>خانوادهٔ پردازنده</dt><dd><bdi>Intel Xeon</bdi></dd></div>
    <div><dt>ترافیک</dt><dd>نامحدود</dd></div>
    <div><dt>دورهٔ پرداخت</dt><dd>ماهانه یا سه‌ماهه</dd></div>
  </dl>
</section>

<?php
require __DIR__ . '/partials/choices.php';
require __DIR__ . '/partials/custom-build.php';
?>

<section class="vn-section vn-iran-features" aria-labelledby="iran-features-title">
  <div class="vn-section-head">
    <h2 id="iran-features-title">ویژگی‌های سرور مجازی ایران ونوکس</h2>
  </div>
  <div class="vn-guide-grid">
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('server') ?></span>
      <h3>میزبانی در ایران</h3>
      <p>سایت یا برنامهٔ خود را برای مخاطبانی که عمدتاً داخل ایران هستند روی زیرساخت داخلی میزبانی کنید.</p>
    </div>
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('cpu') ?></span>
      <h3>پردازندهٔ Intel Xeon</h3>
      <p>تعداد هسته‌ها و رم پلن را براساس بار پردازشی و تعداد سرویس‌های هم‌زمان انتخاب کنید.</p>
    </div>
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('shield') ?></span>
      <h3>فایروال و ترافیک نامحدود</h3>
      <p>در مشخصات پلن‌های این صفحه، فایروال و ترافیک نامحدود درج شده است.</p>
    </div>
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('receipt') ?></span>
      <h3>پرداخت ماهانه یا سه‌ماهه</h3>
      <p>هزینهٔ دو دوره را در هر کارت مقایسه کنید و دورهٔ پرداخت را در سفارش انتخاب کنید.</p>
    </div>
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('disk') ?></span>
      <h3>فضا برای فایل و داده</h3>
      <p>فضای موردنیاز فایل‌های برنامه و پایگاه داده را در انتخاب پلن در نظر بگیرید.</p>
    </div>
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('memory') ?></span>
      <h3>چند سطح منابع</h3>
      <p>برای یک پروژهٔ تازه یا یک سرویس پرمصرف، پلن‌ها را با نیاز واقعی مقایسه کنید.</p>
    </div>
  </div>
</section>

<div class="vn-section vn-iran-service">
  <section class="vn-guide-copy" aria-labelledby="iran-network-title">
    <span class="vn-icon-chip"><?= $icon('server') ?></span>
    <h2 id="iran-network-title">دیتاسنتر، شبکه و پایداری</h2>
    <dl>
      <div>
        <dt>دیتاسنتر</dt>
        <dd>سرورها در ایران میزبانی می‌شوند. اگر نام دیتاسنتر یا شهر برای پروژهٔ شما مهم است، پیش از خرید استعلام بگیرید.</dd>
      </div>
      <div>
        <dt>شبکه و فایروال</dt>
        <dd>ترافیک نامحدود و فایروال در مشخصات پلن‌ها درج شده‌اند. برای نیازهای خاص شبکه، سرعت پورت و نوع IP را استعلام کنید.</dd>
      </div>
      <div>
        <dt>پایداری سرویس</dt>
        <dd>مقدار آپ‌تایم اعلام‌شده در «تمام مشخصات فنی» هر پلن آمده است.</dd>
      </div>
    </dl>
  </section>
  <section class="vn-guide-copy" aria-labelledby="iran-management-title">
    <span class="vn-icon-chip"><?= $icon('account') ?></span>
    <h2 id="iran-management-title">مدیریت سرور پس از تحویل</h2>
    <dl>
      <div>
        <dt>اتصال به سرور</dt>
        <dd>روش اتصال را بر اساس سیستم‌عامل انتخاب کنید، مانند SSH برای لینوکس یا دسکتاپ راه دور برای ویندوز.</dd>
      </div>
      <div>
        <dt>پنل مدیریت</dt>
        <dd>اگر به کنسول، راه‌اندازی مجدد یا نصب دوبارهٔ سیستم‌عامل نیاز دارید، دسترسی به این امکانات را برای پلن انتخابی استعلام کنید.</dd>
      </div>
      <div>
        <dt>پشتیبان‌گیری و پشتیبانی</dt>
        <dd>پیش از انتقال داده‌ها، مسئولیت بکاپ و روش دریافت پشتیبانی فنی را مشخص کنید.</dd>
      </div>
    </dl>
  </section>
</div>

<section class="vn-section vn-iran-buying" aria-labelledby="iran-buying-title">
  <div class="vn-section-head">
    <h2 id="iran-buying-title">پیش از خرید سرور مجازی ایران ونوکس سرور</h2>
  </div>
  <div class="vn-iran-topics">
    <details>
      <summary>
        <span class="vn-icon-chip"><?= $icon('transfer') ?></span>
        <span><strong>ویندوز یا لینوکس؟</strong><small>ببینید کدام سیستم‌عامل با نرم‌افزار و شیوهٔ مدیریت شما سازگار است.</small></span>
        <span class="vn-iran-topic-toggle" aria-hidden="true"></span>
      </summary>
      <div class="vn-iran-os">
        <div><h3>لینوکس</h3><p>برای وردپرس، برنامه‌های PHP و سرویس‌هایی که با ابزارهایی مثل Nginx یا Docker روی لینوکس اجرا می‌شوند، لینوکس را بررسی کنید. اگر مدیریت سرور را با SSH انجام می‌دهید، توزیع و نسخه‌ای را انتخاب کنید که نرم‌افزار و ابزارهای تیم شما از آن پشتیبانی می‌کنند.</p></div>
        <div><h3>ویندوز سرور</h3><p>اگر نرم‌افزارتان به محیط ویندوز، دسکتاپ راه دور یا نسخه‌ای از .NET Framework وابسته است، ویندوز سرور را بررسی کنید. حداقل رم و فضای دیسک را از مستندات همان برنامه و نسخهٔ سیستم‌عامل مشخص کنید.</p></div>
      </div>
      <p>پیش از سفارش، نسخهٔ قابل ارائه، نیاز منابع و هزینهٔ احتمالی مجوز را بررسی کنید.</p>
    </details>
    <details>
      <summary>
        <span class="vn-icon-chip"><?= $icon('server') ?></span>
        <span><strong>سرور مجازی ونوکس سرور چیست؟</strong><small>ببینید در یک VPS چه چیزی در اختیار دارید و چه بخش‌هایی را خودتان مدیریت می‌کنید.</small></span>
        <span class="vn-iran-topic-toggle" aria-hidden="true"></span>
      </summary>
      <p>سرور مجازی یا VPS محیطی با سیستم‌عامل مستقل روی یک سرور فیزیکی است. برای اجرای سایت، برنامه یا محیط آزمایشی، پلنی با تعداد هسته، میزان رم و فضای دیسک مشخص انتخاب می‌کنید.</p>
      <p>برای نمونه، می‌توانید وب‌سرور و برنامهٔ خود را در یک محیط نصب کنید و تنظیمات آن را متناسب با پروژه انجام دهید. اگر از هاست اشتراکی مهاجرت می‌کنید، پیش از انتقال مشخص کنید چه کسی به‌روزرسانی سیستم‌عامل، پشتیبان‌گیری و پایش سرویس را انجام می‌دهد.</p>
    </details>
    <details>
      <summary>
        <span class="vn-icon-chip"><?= $icon('check') ?></span>
        <span><strong>چرا سرور مجازی ونوکس سرور؟</strong><small>سه معیار برای مقایسهٔ پلن‌های ونوکس پیش از سفارش.</small></span>
        <span class="vn-iran-topic-toggle" aria-hidden="true"></span>
      </summary>
      <p>اگر محل میزبانی در ایران برای پروژه‌تان اهمیت دارد، می‌توانید مدل پردازنده، منابع و تعرفهٔ هر پلن ونوکس را پیش از ورود به سفارش یک‌جا مقایسه کنید.</p>
      <p>با پلن‌های مجهز به Intel Xeon، مقایسه را از نیاز برنامه به پردازنده و حافظه شروع کنید. سپس شرایط دورهٔ پرداخت و مشخصات شبکه را در کارت پلن و صفحهٔ سفارش ببینید تا گزینه‌ای متناسب با بودجهٔ پروژه انتخاب کنید.</p>
    </details>
    <details>
      <summary>
        <span class="vn-icon-chip"><?= $icon('shield') ?></span>
        <span><strong>مزایای سرور مجازی ونوکس سرور</strong><small>ببینید محیط مستقل و انتخاب منابع چه کمکی به پروژه می‌کند.</small></span>
        <span class="vn-iran-topic-toggle" aria-hidden="true"></span>
      </summary>
      <p>از یک محیط مستقل برای نصب نرم‌افزار و تنظیم سرویس‌های پروژه استفاده می‌کنید. چند سطح منابع و دو دورهٔ پرداخت کمک می‌کنند انتخابتان را با مصرف و بودجهٔ پروژه هماهنگ کنید.</p>
      <p>این انعطاف برای تیمی مفید است که افزونه یا نسخهٔ مشخصی از یک نرم‌افزار لازم دارد، یا می‌خواهد تنظیمات محیط آزمایش را نزدیک به محیط اصلی نگه دارد. پیش از خرید، فهرست سرویس‌هایی را که باید هم‌زمان اجرا شوند آماده کنید.</p>
    </details>
    <details>
      <summary>
        <span class="vn-icon-chip"><?= $icon('cpu') ?></span>
        <span><strong>چقدر پردازنده، رم و فضای دیسک لازم دارم؟</strong><small>منابع موردنیاز را با توجه به مصرف واقعی پروژه برآورد کنید.</small></span>
        <span class="vn-iran-topic-toggle" aria-hidden="true"></span>
      </summary>
      <p>اگر سرویس فعال دارید، مصرف پردازنده و رم را در ساعات پرترافیک بررسی کنید. رم موردنیاز وب‌سرور، پایگاه داده و پردازش‌های پس‌زمینه را با هم در نظر بگیرید. اگر پروژه تازه است، از نیاز اعلام‌شدهٔ برنامه شروع کنید و چند کار هم‌زمان را در محیط آزمایشی بسنجید.</p>
      <p>برای دیسک، فضای سیستم‌عامل، فایل‌های برنامه، پایگاه داده و گزارش‌ها را جمع کنید و جایی برای رشد داده در نظر بگیرید. اگر نسخهٔ پشتیبان را روی همان سرور نگه می‌دارید، حجم آن را هم در برآورد حساب کنید.</p>
    </details>
    <details>
      <summary>
        <span class="vn-icon-chip"><?= $icon('home') ?></span>
        <span><strong>چه وقت سرور مجازی ایران انتخاب مناسبی است؟</strong><small>محل کاربران و دسترسی به سرویس‌های موردنیاز را بسنجید.</small></span>
        <span class="vn-iran-topic-toggle" aria-hidden="true"></span>
      </summary>
      <p>اگر بیشتر کاربران یا سامانه‌های همکار شما در ایران هستند، سرور مجازی ایران را در فهرست گزینه‌ها قرار دهید. مسیر شبکه میان کاربران و سرور به اپراتور و محل اتصال بستگی دارد. زمان پاسخ را از شبکه‌هایی بسنجید که کاربران واقعاً از آن‌ها استفاده می‌کنند.</p>
      <p>اگر برنامه به API، مخزن نرم‌افزار یا سرویس خارجی وابسته است، دسترسی به همان مقصدها را هم بررسی کنید. این بررسی به‌ویژه پیش از انتقال یک سایت فعال یا خرید دورهٔ طولانی‌تر اهمیت دارد.</p>
    </details>
  </div>
</section>

<?php
require __DIR__ . '/partials/page-end.php';
