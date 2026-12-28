<?php

$showPurchaseGuidance = false;

require __DIR__ . '/page-start.php';
?>

<ul class="vn-iran-intro" role="list" aria-label="معرفی پلن‌های سرور مجازی ایران">
  <li>
    <span class="vn-icon-chip"><?= $icon('server') ?></span>
    <p class="vn-iran-intro-title"><strong>دیتاسنتر آسیاتک</strong></p>
    <p>میزبانی در ایران با آپ‌تایم اعلام‌شدهٔ ۹۹ درصد.</p>
  </li>
  <li>
    <span class="vn-icon-chip"><?= $icon('cpu') ?></span>
    <p class="vn-iran-intro-title"><strong>منابع هر پلن</strong></p>
    <p>تعداد هسته، رم و فضای دیسک هر پلن را کنار هم مقایسه کنید.</p>
  </li>
  <li>
    <span class="vn-icon-chip"><?= $icon('receipt') ?></span>
    <p class="vn-iran-intro-title"><strong>هزینهٔ مشخص پیش از سفارش</strong></p>
    <p>قیمت ماهانه و سه‌ماهه را در کارت هر پلن ببینید.</p>
  </li>
</ul>

<?php
require __DIR__ . '/choices.php';
?>

<section class="vn-section vn-iran-features" aria-labelledby="iran-features-title">
  <div class="vn-section-head">
    <h2 id="iran-features-title">ویژگی‌های <?= $escape($displayName) ?> ونوکس</h2>
  </div>
  <div class="vn-guide-grid">
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('server') ?></span>
      <h3>میزبانی در ایران</h3>
      <p>سرور در دیتاسنتر آسیاتک میزبانی می‌شود. برای پروژه‌ای با کاربران داخل ایران، زمان پاسخ را از شبکهٔ کاربران خود بسنجید.</p>
    </div>
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('cpu') ?></span>
      <h3>انتخاب پردازنده</h3>
      <p><?= $escape($processorBenefit) ?></p>
    </div>
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('shield') ?></span>
      <h3>فایروال و ترافیک نامحدود</h3>
      <p>پلن‌ها با ترافیک نامحدود و فایروال چندلایه ارائه می‌شوند.</p>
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

<section class="vn-section vn-iran-service" aria-labelledby="iran-service-title">
  <div class="vn-section-head"><h2 id="iran-service-title">زیرساخت و مدیریت <?= $escape($displayName) ?></h2></div>
  <div class="vn-iran-service-grid">
    <section aria-labelledby="iran-network-title">
      <h3 id="iran-network-title"><span class="vn-icon-chip"><?= $icon('server') ?></span> دیتاسنتر، شبکه و پایداری</h3>
      <dl>
        <div>
          <dt>دیتاسنتر</dt>
          <dd>دیتاسنتر آسیاتک در ایران.</dd>
        </div>
        <div>
          <dt>شبکه و فایروال</dt>
          <dd>شبکهٔ <?= $slug === 'vps-iran-ryzen' ? '۱۰' : '۱' ?> گیگابیت‌برثانیه با فایروال چندلایه و ترافیک نامحدود.</dd>
        </div>
        <div>
          <dt>پایداری سرویس</dt>
          <dd>آپ‌تایم اعلام‌شده برای این سرویس ۹۹ درصد است.</dd>
        </div>
      </dl>
    </section>
    <section aria-labelledby="iran-management-title">
      <h3 id="iran-management-title"><span class="vn-icon-chip"><?= $icon('account') ?></span> مدیریت سرور پس از تحویل</h3>
      <dl>
        <div>
          <dt>تحویل و اتصال به سرور</dt>
          <dd>سرور پس از پرداخت به‌صورت آنی تحویل داده می‌شود. برای اتصال به لینوکس از SSH و برای ویندوز از دسکتاپ راه دور استفاده کنید.</dd>
        </div>
        <div>
          <dt>پنل مدیریت</dt>
          <dd>سرور مجازی خود را از طریق پنل مدیریتی حرفه‌ای مدیریت کنید.</dd>
        </div>
        <div>
          <dt>پشتیبان‌گیری و پشتیبانی</dt>
          <dd>پشتیبانی ونوکس ۲۴ ساعته در دسترس است. پیش از انتقال داده‌ها، روش تهیه و بازیابی نسخهٔ پشتیبان پروژه را مشخص کنید.</dd>
        </div>
      </dl>
    </section>
  </div>
</section>

<section class="vn-section vn-iran-buying" aria-labelledby="iran-buying-title">
  <div class="vn-section-head">
    <span class="vn-icon-chip"><?= $icon('book') ?></span>
    <h2 id="iran-buying-title">راهنمای خرید <?= $escape($displayName) ?></h2>
    <p>پیش از سفارش، سیستم‌عامل، منابع موردنیاز و شرایط سرویس را بررسی کنید.</p>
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
        <span><strong>تحویل سرور و بازگشت وجه چگونه است؟</strong><small>شرایط تحویل آنی، پشتیبانی و بازگشت وجه را پیش از خرید بررسی کنید.</small></span>
        <span class="vn-iran-topic-toggle" aria-hidden="true"></span>
      </summary>
      <p>سرور مجازی پس از پرداخت به‌صورت آنی تحویل داده می‌شود. برای راهنمایی دربارهٔ راه‌اندازی یا اتصال، ۲۴ ساعته می‌توانید با پشتیبانی ونوکس در تماس باشید.</p>
      <?php if ($slug === 'vps-iran-ryzen'): ?>
        <p>سرور مجازی رایزن شامل بازگشت وجه نمی‌شود.</p>
      <?php else: ?>
        <p>امکان بازگشت وجه طبق شرایط سرویس وجود دارد. برای اطلاع از مهلت و شرایط درخواست، پیش از سفارش از پشتیبانی بپرسید.</p>
      <?php endif; ?>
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
require __DIR__ . '/page-end.php';
