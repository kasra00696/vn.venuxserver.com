<?php

$showPurchaseGuidance = false;

require __DIR__ . '/page-start.php';
?>

<ul class="vn-iran-intro" role="list" aria-label="معرفی پلن‌های سرور مجازی ایران">
  <li>
    <span class="vn-icon-chip"><?= $icon('cpu') ?></span>
    <?php if ($slug === 'vps-iran-ryzen'): ?>
      <p class="vn-iran-intro-title"><strong>قدرت تک‌هسته‌ای بالا</strong></p>
      <p>با Ryzen 9 7950X، حافظهٔ DDR5 و دیسک NVMe بازی‌های سنگین را میزبانی کنید.</p>
    <?php else: ?>
      <p class="vn-iran-intro-title"><strong>سرور سفارشی اینتل زئون</strong></p>
      <p>تعداد هسته‌های اینتل، ظرفیت رم DDR4 و فضای SSD را انتخاب کنید و قیمت را ببینید.</p>
    <?php endif; ?>
  </li>
  <li>
    <span class="vn-icon-chip"><?= $icon('support') ?></span>
    <p class="vn-iran-intro-title"><strong>پشتیبانی ۲۴ ساعته</strong></p>
    <p>برای راه‌اندازی و مدیریت سرور، شبانه‌روز به تیکت و تماس تلفنی پاسخ می‌دهیم.</p>
  </li>
  <li>
    <span class="vn-icon-chip"><?= $icon('clock') ?></span>
    <?php if ($slug === 'vps-iran-ryzen'): ?>
      <p class="vn-iran-intro-title"><strong>تحویل یک‌ساعته</strong></p>
      <p>سرور مجازی رایزن را ظرف یک ساعت با ترافیک نامحدود تحویل بگیرید.</p>
    <?php else: ?>
      <p class="vn-iran-intro-title"><strong>تحویل آنی و امکان بازگشت وجه</strong></p>
      <p>سرور بلافاصله پس از پرداخت فعال می‌شود. بازگشت وجه طبق شرایط سرویس امکان‌پذیر است.</p>
    <?php endif; ?>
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
      <h3>محافظت قدرتمند Anti-DDoS</h3>
      <p>پلن‌ها با فایروال چندلایه، محافظت در برابر حملات DDoS و ترافیک نامحدود ارائه می‌شوند.</p>
    </div>
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('receipt') ?></span>
      <h3>پرداخت ماهانه یا سه‌ماهه</h3>
      <p>هزینهٔ دو دوره را در هر کارت مقایسه کنید و دورهٔ پرداخت را در سفارش انتخاب کنید.</p>
    </div>
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('disk') ?></span>
      <?php if ($slug === 'vps-iran'): ?>
        <h3>پنل مدیریت Virtualizor</h3>
        <p>برای تغییر رمز عبور و نصب مجدد یا تغییر سیستم‌عامل، از پنل مدیریت سرور مجازی اینتل استفاده کنید.</p>
      <?php else: ?>
        <h3>فضا برای فایل و داده</h3>
        <p>حجم فایل‌های بازی، نقشه‌ها و دیتابیس را در انتخاب پلن در نظر بگیرید.</p>
      <?php endif; ?>
    </div>
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('memory') ?></span>
      <h3>افزایش و کاهش منابع</h3>
      <p>اگر تعداد بازیکنان یا بار سرور تغییر کند، می‌توانید منابع سرور مجازی را افزایش یا کاهش دهید.</p>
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
          <dd><?= $escape($deliveryText) ?> برای اتصال به لینوکس از SSH و برای ویندوز از دسکتاپ راه دور استفاده کنید.</dd>
        </div>
        <div>
          <dt>پنل مدیریت</dt>
          <dd>سرور مجازی را از پنل کاربری مدیریت کنید. برای راه‌اندازی و ادارهٔ سرور، پلن مدیریت حرفه‌ای هم در دسترس است.</dd>
        </div>
        <div>
          <dt>پشتیبان‌گیری و پشتیبانی</dt>
          <dd>پشتیبانی ونوکس شبانه‌روز از طریق تیکت و تماس تلفنی پاسخ می‌دهد. پیش از انتقال داده‌ها، روش تهیه و بازیابی نسخهٔ پشتیبان را مشخص کنید.</dd>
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
        <div><h3>لینوکس</h3><p>اگر نرم‌افزار سرور بازی و افزونه‌ها از لینوکس پشتیبانی می‌کنند، توزیع و نسخهٔ سازگار را انتخاب کنید. مدیریت از راه دور در لینوکس معمولاً از طریق SSH انجام می‌شود.</p></div>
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
      <p>سرور مجازی یا VPS محیطی با سیستم‌عامل مستقل روی یک سرور فیزیکی است. می‌توانید نرم‌افزار سرور بازی، دیتابیس و ابزارهای مدیریت را روی آن نصب کنید. برای راه‌اندازی سریع یک بازی مشخص، <a class="vn-text-link" href="/games">گیم‌سرورهای آماده</a> را هم ببینید.</p>
    </details>
    <details>
      <summary>
        <span class="vn-icon-chip"><?= $icon('check') ?></span>
        <span><strong>تحویل سرور و بازگشت وجه چگونه است؟</strong><small>زمان تحویل و شرایط بازگشت وجه همین سرویس را ببینید.</small></span>
        <span class="vn-iran-topic-toggle" aria-hidden="true"></span>
      </summary>
      <p><?= $escape($deliveryText) ?> برای راهنمایی دربارهٔ راه‌اندازی یا اتصال، ۲۴ ساعته می‌توانید با پشتیبانی ونوکس در تماس باشید.</p>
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
      <p>اگر سرور بازی فعال دارید، مصرف پردازنده و رم را در ساعات اوج بسنجید. برای یک سرور تازه، از پیش‌نیازهای بازی شروع کنید و بار مودها، افزونه‌ها و سرویس‌های جانبی را در نظر بگیرید.</p>
      <p>برای دیسک، فضای سیستم‌عامل، نقشه‌ها، فایل‌های بازی، دیتابیس و گزارش‌ها را جمع کنید. برای رشد فایل‌ها و ذخیرهٔ نسخه‌های پشتیبان هم فضای آزاد بگذارید.</p>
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
