<?php

$showPurchaseGuidance = false;
$productGuideAnchor = true;
$buyerFaq = $slug === 'vps-iran' ? [
    ['اگر رمز سرور را فراموش کنم چه کار کنم؟', 'از پنل اختصاصی مدیریت سرور مجازی ونوکس سرور می‌توانید رمز تازه‌ای تعیین کنید. برای تغییر رمز نیازی به نصب دوبارهٔ سیستم‌عامل ندارید.'],
    ['با عوض کردن سیستم‌عامل چه اتفاقی برای فایل‌ها می‌افتد؟', 'نصب دوباره می‌تواند فایل‌های روی دیسک را پاک کند. اول از فایل‌های بازی، تنظیمات و دیتابیس روی دستگاه دیگری بکاپ بگیرید.'],
] : [
    ['آیا برای اجرای ماینکرافت حتماً به VPS رایزن نیاز دارم؟', 'اگر فقط می‌خواهید دنیا، مودها و پلاگین‌ها را مدیریت کنید، گیم‌سرور ماینکرافت رایزن هم این امکانات را دارد. وقتی به نصب برنامه‌های دیگر یا مدیریت سیستم‌عامل نیاز دارید، VPS مناسب‌تر است.'],
    ['سرور مجازی رایزن چه زمانی آماده می‌شود؟', 'حداکثر یک ساعت پس از پرداخت، اطلاعات اتصال را در پنل کاربری می‌بینید.'],
];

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
      <p>سرور شما را در دیتاسنتر آسیاتک ایران میزبانی می‌کنیم تا بازیکنان داخل کشور با پینگ پایین به بازی وصل شوند.</p>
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
      <p>می‌توانید هزینهٔ سرور را ماهانه یا سه‌ماهه پرداخت کنید. قیمت هر دو دوره را کنار مشخصات پلن می‌بینید.</p>
    </div>
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('disk') ?></span>
      <?php if ($slug === 'vps-iran'): ?>
        <h3>پنل اختصاصی مدیریت سرور مجازی ونوکس سرور</h3>
        <p>از داخل پنل ونوکس می‌توانید رمز عبور سرور اینتل را عوض کنید، سیستم‌عامل را دوباره نصب کنید یا سیستم‌عامل دیگری انتخاب کنید.</p>
      <?php else: ?>
        <h3>فضای پرسرعت NVMe</h3>
        <p>فایل‌های بازی، نقشه‌ها و دیتابیس سرور رایزن روی دیسک NVMe ذخیره می‌شوند.</p>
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
          <dd>این سرویس با آپ‌تایم ۹۹ درصد ارائه می‌شود.</dd>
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
          <dd>از پنل ونوکس سرور به اطلاعات اتصال و تنظیمات سرورتان دسترسی دارید. با انتخاب پلن مدیریت حرفه‌ای می‌توانید راه‌اندازی و مدیریت سرور را به تیم ما بسپارید.</dd>
        </div>
        <div>
          <dt>پشتیبانی ۲۴ ساعته</dt>
          <dd>اگر برای اتصال به سرور یا انتقال فایل‌های بازی راهنمایی می‌خواهید، هر ساعت از شبانه‌روز تماس بگیرید یا تیکت بفرستید.</dd>
        </div>
      </dl>
    </section>
  </div>
</section>

<section class="vn-section vn-iran-buying" id="buying-guide" aria-labelledby="iran-buying-title">
  <div class="vn-section-head">
    <span class="vn-icon-chip"><?= $icon('book') ?></span>
    <h2 id="iran-buying-title">راهنمای خرید <?= $escape($displayName) ?></h2>
    <p>برای انتخاب پلن، از نوع بازی و تعداد بازیکنان هم‌زمان شروع کنید.</p>
  </div>
  <div class="vn-iran-topics">
    <details>
      <summary>
        <span class="vn-icon-chip"><?= $icon('transfer') ?></span>
        <span><strong>ویندوز یا لینوکس؟</strong><small>انتخاب سیستم‌عامل به بازی و افزونه‌هایی که نصب می‌کنید بستگی دارد.</small></span>
        <span class="vn-iran-topic-toggle" aria-hidden="true"></span>
      </summary>
      <div class="vn-iran-os">
        <div><h3>لینوکس</h3><p>اگر نرم‌افزار سرور بازی و افزونه‌ها از لینوکس پشتیبانی می‌کنند، توزیع و نسخهٔ سازگار را انتخاب کنید. مدیریت از راه دور در لینوکس معمولاً از طریق SSH انجام می‌شود.</p></div>
        <div><h3>ویندوز سرور</h3><p>اگر بازی یا ابزار مدیریت آن فقط روی ویندوز اجرا می‌شود، ویندوز سرور را انتخاب کنید. با Remote Desktop به محیط گرافیکی سرورتان وصل می‌شوید.</p></div>
      </div>
      <p>برای راهنمایی دربارهٔ نسخه‌های موجود و هزینهٔ احتمالی مجوز، نام بازی و افزونه‌ها را برای ما بفرستید.</p>
    </details>
    <details>
      <summary>
        <span class="vn-icon-chip"><?= $icon('server') ?></span>
        <span><strong>روی سرور مجازی چه چیزهایی می‌توانم نصب کنم؟</strong><small>سیستم‌عامل، بازی و ابزارهای جانبی را خودتان انتخاب می‌کنید.</small></span>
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
        <span><strong>اگر تعداد بازیکنان تغییر کرد، چه کار کنم؟</strong><small>می‌توانید منابع سرور را بیشتر یا کمتر کنید.</small></span>
        <span class="vn-iran-topic-toggle" aria-hidden="true"></span>
      </summary>
      <p>اگر بعد از اضافه کردن مود یا ورود بازیکنان بیشتر، رم یا پردازنده کم می‌آورید، می‌توانید منابع سرور را افزایش دهید. اگر مصرف کمتر شد، امکان کاهش منابع هم دارید.</p>
    </details>
    <details>
      <summary>
        <span class="vn-icon-chip"><?= $icon('cpu') ?></span>
        <span><strong>چقدر پردازنده، رم و فضای دیسک لازم دارم؟</strong><small>تعداد بازیکنان، مودها و حجم نقشه‌ها روی انتخاب پلن اثر می‌گذارند.</small></span>
        <span class="vn-iran-topic-toggle" aria-hidden="true"></span>
      </summary>
      <p>اگر سرور بازی فعال دارید، مصرف پردازنده و رم را در ساعات اوج بسنجید. برای یک سرور تازه، از پیش‌نیازهای بازی شروع کنید و بار مودها، افزونه‌ها و سرویس‌های جانبی را در نظر بگیرید.</p>
      <p>برای دیسک، فضای سیستم‌عامل، نقشه‌ها، فایل‌های بازی، دیتابیس و گزارش‌ها را جمع کنید. برای رشد فایل‌ها و ذخیرهٔ نسخه‌های پشتیبان هم فضای آزاد بگذارید.</p>
    </details>
    <details>
      <summary>
        <span class="vn-icon-chip"><?= $icon('home') ?></span>
        <span><strong>پینگ سرور برای بازیکنان چقدر است؟</strong><small>پینگ به موقعیت بازیکن و مسیر اتصال او بستگی دارد.</small></span>
        <span class="vn-iran-topic-toggle" aria-hidden="true"></span>
      </summary>
      <p>سرورهای ما در دیتاسنتر آسیاتک ایران قرار دارند. برای سنجش پینگ، اتصال را با همان اینترنتی امتحان کنید که هنگام بازی از آن استفاده می‌کنید.</p>
    </details>
  </div>
</section>

<?php
require __DIR__ . '/page-end.php';
