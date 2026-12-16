<?php
$catalog = \VnServer\Core\PublicSite::catalog();
$slug = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$home = $slug === '';
$category = $catalog[$slug] ?? null;
$product = $parent = null;
foreach ($catalog as $key => $group) {
    if (isset($group[3][$slug])) {
        $product = $group[3][$slug];
        $parent = $key;
        break;
    }
}
if (!$home && !$category && !$product) {
    http_response_code(404);
    return;
}

$allPlans = json_decode(file_get_contents(dirname(__DIR__, 2) . '/catalog/plans.json'), true);
$plans = $allPlans[$slug] ?? [];
$family = $parent ?? $slug;
$publicPath = '/' . $slug;
$displayName = $product[0] ?? $category[0] ?? 'ونوکس سرور';
$headlines = [
    'vps' => 'خرید سرور مجازی (VPS)',
    'games' => 'خرید گیم‌سرور',
    'hosting' => 'میزبانی صوت و داده',
    'vps-iran' => 'خرید سرور مجازی ایران',
    'vps-iran-ryzen' => 'خرید سرور مجازی رایزن ایران',
    'minecraft' => 'خرید سرور ماینکرافت (Minecraft)',
    'minecraft-ryzen' => 'خرید سرور ماینکرافت رایزن',
    'cs2' => 'خرید سرور کانتر استرایک ۲ (CS2)',
    'cs-1.6' => 'خرید سرور کانتر ۱.۶',
    'vmp' => 'خرید سرور VMP',
    'teamspeak' => 'ساخت سرور تیم‌اسپیک رایگان',
    'rust-ryzen' => 'سرور راست رایزن (RUST)',
    'sinusbot' => 'میزبانی سینوس بات',
    'database' => 'میزبانی سرور دیتابیس',
];
$title = $headlines[$slug] ?? 'خرید سرور مجازی و گیم‌سرور';
$searchTitles = [
    'cs2' => 'خرید سرور CS2 (کانتر ۲) و قیمت پلن‌ها',
    'minecraft' => 'خرید سرور ماینکرافت و مقایسه قیمت پلن‌ها',
    'minecraft-ryzen' => 'خرید سرور ماینکرافت رایزن با Ryzen 9',
    'teamspeak' => 'ساخت سرور تیم‌اسپیک رایگان با ۳۲ اسلات',
];
$pageTitle = ($searchTitles[$slug] ?? $title) . ' | ونوکس سرور';
$descriptions = [
    '' => 'در ونوکس سرور، پلن‌های سرور مجازی ایران، هاست ماینکرفت، سرور VMP، کانتر و تیم‌اسپیک را مقایسه کنید و سرویس متناسب با پروژه یا بازی‌تان را سفارش دهید.',
    'vps' => 'برای خرید سرور مجازی ایران، پلن‌های VPS زئون و رایزن ونوکس را از نظر پردازنده، رم و فضای دیسک مقایسه کنید و منابع متناسب با پروژه‌تان را انتخاب کنید.',
    'vps-iran' => 'پلن‌های سرور مجازی ایران ونوکس با پردازنده Intel Xeon را برای سایت، برنامه و محیط توسعه مقایسه کنید. مشخصات هر پلن و لینک سفارش را ببینید.',
    'vps-iran-ryzen' => 'برای خرید VPS رایزن ایران از ونوکس، مشخصات پردازنده، حافظه و دیسک هر پلن را ببینید و گزینه متناسب با بار پردازشی پروژه‌تان را انتخاب کنید.',
    'games' => 'برای خرید گیم‌سرور از ونوکس، سرور بازی ماینکرفت، VMP، کانتر استرایک ۲ و کانتر ۱.۶ را بررسی کنید. منابع و امکانات مدیریتی هر سرویس را ببینید.',
    'minecraft' => 'برای خرید سرور ماینکرافت، قیمت ماهانه و سه‌ماهه پلن‌های زئون با ۳ تا ۱۸ گیگابایت رم، پنل مدیریت و بکاپ را مقایسه کنید و برای دنیای خود پلن بگیرید.',
    'minecraft-ryzen' => 'قیمت و مشخصات سرور ماینکرافت رایزن ونوکس با پردازنده Ryzen 9 7950X، حافظه DDR5 و دیسک NVMe را برای دنیاهای مودشده و پرترافیک مقایسه کنید.',
    'cs2' => 'برای خرید سرور CS2، قیمت ماهانه و سه‌ماهه پلن‌های ۳ و ۸ گیگابایتی کانتر استرایک ۲ را مقایسه کنید و برای تمرین تیمی یا بازی خصوصی سفارش دهید.',
    'cs-1.6' => 'برای خرید سرور کانتر ۱.۶ از ونوکس، رم، فضای فایل، امکانات بکاپ و دیتابیس پلن‌ها را برای بازی دوستانه یا سرور عمومی مقایسه کنید.',
    'vmp' => 'پلن‌های سرور VMP ونوکس را برای شهر رول‌پلی مقایسه کنید. منابع پردازنده، حافظه و فضای فایل‌ها را ببینید و وارد صفحه سفارش شوید.',
    'hosting' => 'سرویس‌های میزبانی صوت و داده ونوکس را بررسی کنید. پلن سرور تیم‌اسپیک برای گفت‌وگوی گروهی و شرایط عرضه سینوس بات و سرور دیتابیس را ببینید.',
    'teamspeak' => 'برای ساخت سرور تیم‌اسپیک رایگان، پلن ۳۲ اسلات ونوکس را با پنل مدیریتی بررسی کنید و برای گفت‌وگوی صوتی تیم خود سفارش ثبت کنید.',
    'rust-ryzen' => 'برای استعلام سرور راست رایزن ونوکس، تعداد بازیکنان، ابعاد نقشه، مودها و برنامه وایپ را مشخص کنید و درباره زمان عرضه بپرسید.',
    'sinusbot' => 'شرایط عرضه سرویس میزبانی سینوس بات ونوکس برای پخش موسیقی در کانال صوتی را بررسی کنید و تعداد بات‌ها و مقصد اتصال را برای استعلام اعلام کنید.',
    'database' => 'برای استعلام میزبانی سرور دیتابیس ونوکس، موتور پایگاه داده، حجم ذخیره‌سازی، تعداد اتصال هم‌زمان و نیازهای بکاپ پروژه را مشخص کنید.',
];
$landingDescription = $descriptions[$slug];
$media = [
    '' => 'cloud', 'vps' => 'cloud', 'vps-iran' => 'cloud', 'vps-iran-ryzen' => 'ryzen',
    'games' => 'minecraft', 'minecraft' => 'minecraft', 'minecraft-ryzen' => 'minecraft',
    'cs2' => 'cs2', 'cs-1.6' => 'cs16', 'vmp' => 'vmp', 'rust-ryzen' => 'ryzen',
    'hosting' => 'voice', 'teamspeak' => 'voice', 'sinusbot' => 'voice', 'database' => 'cloud',
];
$cover = $media[$slug];
$asset = static fn(string $image, int $width): string => '/assets/services/landing-' . $image . '-' . $width . '.jpg';
$heroSmall = $asset($cover, 480);
$heroLarge = $cover === 'voice' ? $heroSmall : $asset($cover, 960);
$shareImagePath = $cover === 'voice' ? '/assets/images/logo.png' : $heroLarge;
$fa = static fn($value): string => strtr((string) $value, [
    '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
    '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
]);
$configurePath = in_array($slug, ['vps', 'minecraft'], true) ? '/configure/' . $slug : null;
$primary = $home ? 'دیدن سرویس‌ها' : ($category ? 'مشاهده سرویس‌ها' : ($plans ? 'مقایسه پلن‌ها' : 'استعلام عرضه'));
$priorityProduct = in_array($slug, ['cs2', 'minecraft', 'minecraft-ryzen'], true);
$monthlyPrices = $priorityProduct ? array_column($plans, 'monthly_toman') : [];
$buyerFaq = [
    'cs2' => [
        ['فرق دو پلن سرور CS2 چیست؟', 'پلن اول ۲ هسته و ۳ گیگابایت رم دارد. پلن دوم ۳ هسته و ۸ گیگابایت رم دارد. هر دو ۶۵ گیگابایت فضا دارند. برای نقشه‌ها و افزونه‌های سنگین‌تر، منابع پلن دوم را بررسی کنید.'],
        ['برای تمرین تیمی چند اسلات نیاز دارم؟', 'تعداد بازیکنان و ناظرانی را که هم‌زمان وصل می‌شوند حساب کنید. اگر محدودیت مشخصی برای اسلات یا افزونه‌های مسابقه دارید، ظرفیت پلن را پیش از سفارش از پشتیبانی بپرسید.'],
    ],
    'minecraft' => [
        ['برای سرور ماینکرافت جاوا یا بدراک چه چیزی را بررسی کنم؟', 'نسخه‌ای را که بازیکنان با آن وارد می‌شوند و نرم‌افزاری را که قصد نصبش را دارید مشخص کنید. اگر بازیکنان دو نسخه را دارید، امکان اتصال مشترک و سازگاری افزونه‌ها را پیش از خرید با پشتیبانی بررسی کنید.'],
        ['برای انتقال دنیای فعلی چه مقدار فضا لازم دارم؟', 'حجم فایل دنیا، افزونه‌ها و نسخه‌های پشتیبان را جمع کنید و برای رشد نقشه فضای آزاد در نظر بگیرید. اگر رم کافی دارید ولی دنیا زیر بار کند می‌شود، پلن‌های رایزن را هم مقایسه کنید.'],
    ],
    'minecraft-ryzen' => [
        ['فرق سرور ماینکرافت رایزن با پلن زئون چیست؟', 'پلن رایزن از Ryzen 9 7950X، حافظه DDR5 و دیسک NVMe استفاده می‌کند. اگر مصرف اصلی از مودپک یا پردازش تیک‌های سنگین می‌آید، مشخصات و قیمت را با پلن زئون مقایسه کنید.'],
    ],
    'teamspeak' => [
        ['آیا پلن پایه تیم‌اسپیک رایگان است؟', 'پلن پایهٔ ۳۲ اسلات در این صفحه رایگان است. برای بررسی موجودی و شرایط فعال‌سازی، از کارت پلن وارد صفحه سفارش شوید.'],
    ],
];
$faq = [
    ['تفاوت سرور مجازی با گیم‌سرور چیست؟', 'با سرور مجازی برای اجرای برنامه‌ها و سرویس‌های مختلف به محیط سرور دسترسی دارید. گیم‌سرور برای یک بازی مشخص ارائه می‌شود و امکانات مدیریتی هر محصول در صفحه آن آمده است.'],
    ['هزینه نهایی سفارش را کجا ببینم؟', 'از صفحه محصول، یک پلن را انتخاب کنید. صفحه سفارش مبلغ دوره و شرایط همان پلن را نمایش می‌دهد.'],
    ['چطور برای انتخاب سرویس راهنمایی بگیرم؟', 'در بخش پشتیبانی، کاربرد سرویس، تعداد کاربران و منابع مورد نیازتان را بنویسید تا تیم ونوکس راهنمایی‌تان کند.'],
];
if ($product) {
    $availabilityFaq = $plans ? $faq[1] : ['چطور از زمان عرضه مطلع شوم؟', 'برای اطلاع از ظرفیت، تعرفه و زمان ارائه سرویس از طریق پشتیبانی استعلام بگیرید.'];
    $faq = array_merge(
        [[$product[2], $product[3]]],
        $buyerFaq[$slug] ?? [],
        [$availabilityFaq, $faq[2]]
    );
}
require __DIR__ . '/../layout/header.php';
?>
<div class="vn-wrap vn-landing" data-family="<?= $escape($family) ?>">
  <?php if (!$home): ?>
    <nav class="vn-crumb" aria-label="مسیر صفحه">
      <ol>
        <li><a href="/">خانه</a></li>
        <?php if ($parent): ?><li><a href="/<?= $escape($parent) ?>"><?= $escape($catalog[$parent][0]) ?></a></li><?php endif; ?>
        <li aria-current="page"><?= $escape($displayName) ?></li>
      </ol>
    </nav>
  <?php endif; ?>

  <header class="vn-hero <?= $home ? 'vn-hero-home' : '' ?>">
    <img class="vn-hero-photo" src="<?= $heroSmall ?>" <?php if ($heroLarge !== $heroSmall): ?>srcset="<?= $heroSmall ?> 480w, <?= $heroLarge ?> 960w" sizes="(max-width: 700px) 100vw, 1280px"<?php endif; ?> alt="" fetchpriority="high">
    <div class="vn-hero-content">
      <?php if ($home): ?><p class="vn-eyebrow"><span aria-hidden="true"></span> زیرساخت و میزبانی ونوکس</p><?php endif; ?>
      <h1><?= $home ? 'سرور مجازی و <br><em>گیم‌سرور</em> ونوکس' : $escape($title) ?></h1>
      <p class="vn-hero-text"><?= $escape($home ? 'برای اجرای پروژه‌هایتان سرور مجازی بگیرید، یا دنیای ماینکرافت و سرور بازی خودتان را راه بیندازید. پلن‌ها را کنار هم ببینید و سرویس مناسب را انتخاب کنید.' : ($product[1] ?? $category[1])) ?></p>
      <?php if ($monthlyPrices): ?>
        <p>شروع قیمت ماهانه از <strong><?= $fa(number_format(min($monthlyPrices), 0, '', '٬')) ?> تومان</strong></p>
      <?php endif; ?>
      <div class="vn-hero-actions">
        <a class="vn-btn vn-btn-primary" href="<?= $home ? '#purchase-plans' : '#choices' ?>"><?= $home ? 'مشاهده پلن‌ها' : $primary ?> <?= $icon('arrow') ?></a>
        <?php if ($home): ?><a class="vn-btn vn-btn-outline" href="/minecraft">پلن‌های ماینکرافت <?= $icon('arrow') ?></a>
          <a class="vn-btn vn-btn-outline" href="/cs2">پلن‌های سرور CS2 <?= $icon('arrow') ?></a>
        <?php elseif ($category): ?><a class="vn-btn vn-btn-outline" href="#purchase-plans">پلن‌های قابل سفارش <?= $icon('arrow') ?></a>
        <?php elseif ($slug === 'minecraft'): ?><a class="vn-btn vn-btn-outline" href="/minecraft-ryzen">مقایسه با ماینکرافت رایزن <?= $icon('arrow') ?></a>
        <?php elseif ($slug === 'minecraft-ryzen'): ?><a class="vn-btn vn-btn-outline" href="/minecraft">مقایسه با پلن‌های زئون <?= $icon('arrow') ?></a>
        <?php else: ?><a class="vn-btn vn-btn-outline" href="/client/tickets/new">راهنمای خرید <?= $icon('external') ?></a><?php endif; ?>
      </div>
    </div>
    <?php if ($home): ?>
      <div class="vn-rack" aria-hidden="true"><div class="vn-rack-top"></div><div class="vn-rack-unit"></div><div class="vn-rack-unit"></div><div class="vn-rack-unit"></div></div>
    <?php endif; ?>
  </header>

  <?php if (!$priorityProduct): ?>
    <?php require __DIR__ . '/partials/guide.php'; ?>
  <?php endif; ?>

  <?php if (!$home): ?>
  <section class="vn-section" id="choices" aria-labelledby="choices-title">
    <div class="vn-section-head">
      <div>
        <h2 id="choices-title"><?= $escape($category ? 'سرویس‌های ' . $category[0] : ($plans ? 'پلن‌های ' . $displayName : 'وضعیت عرضه')) ?></h2>
        <?php if ($plans): ?><p>منابع و امکانات هر پلن را مقایسه کنید. مبلغ نهایی و موجودی در صفحه سفارش تأیید می‌شود.</p>
        <?php endif; ?>
      </div>
      <?php if ($configurePath): ?><a class="vn-text-link" href="<?= $configurePath ?>">پیکربندی سرور دلخواه <?= $icon('external') ?></a><?php endif; ?>
    </div>

    <?php if (!$product): ?>
      <div class="vn-card-grid">
        <?php foreach ($category[3] as $path => $entry): ?>
          <?php $cardImage = $media[$path]; ?>
          <a class="vn-service-card" href="/<?= $escape($path) ?>" data-family="<?= $escape($slug) ?>">
            <div class="vn-card-media">
              <img src="<?= $asset($cardImage, 480) ?>" width="480" height="245" loading="lazy" decoding="async" alt="">
            </div>
            <div class="vn-card-body">
              <h3><span class="vn-icon-chip"><?= $icon($familyIcons[$slug]) ?></span><?= $escape($entry[0]) ?></h3>
              <p><?= $escape($entry[1]) ?></p>
              <span class="vn-card-link"><?= empty($allPlans[$path]) ? 'استعلام عرضه' : 'مقایسه ' . $fa(count($allPlans[$path])) . ' پلن' ?> <?= $icon('arrow') ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php elseif ($plans): ?>
      <?php $planCards = $plans; require __DIR__ . '/partials/plan-cards.php'; ?>
    <?php else: ?>
      <div class="vn-notice">
        <div><strong>در حال آماده‌سازی</strong><p>منابع، تعرفه و تاریخ عرضه هنوز اعلام نشده‌اند.</p></div>
        <a class="vn-btn vn-btn-primary" href="/client/tickets/new">استعلام از پشتیبانی <?= $icon('arrow') ?></a>
      </div>
    <?php endif; ?>
  </section>

  <?php endif; ?>

  <?php if ($priorityProduct): ?>
    <?php require __DIR__ . '/partials/guide.php'; ?>
  <?php endif; ?>

  <?php if (!$product): ?>
    <?php
    $planCards = [];
    $groups = $home ? $catalog : [$slug => $category];
    foreach ($groups as $group) {
        foreach ($group[3] as $path => $entry) {
            if (empty($allPlans[$path])) {
                continue;
            }
            $planCards[] = $allPlans[$path][0] + ['service_path' => $path, 'service_name' => $entry[0]];
            if ($home) {
                break;
            }
        }
    }
    ?>
    <?php if ($planCards): ?>
      <section class="vn-section vn-shop" id="purchase-plans" aria-labelledby="purchase-title">
        <div class="vn-section-head">
          <div><h2 id="purchase-title">پلن‌های قابل سفارش</h2><p>یک پلن از هر سرویس را مقایسه کنید. مبلغ نهایی در صفحه سفارش تأیید می‌شود.</p></div>
        </div>
        <?php if ($home): ?>
          <nav class="vn-shop-links" aria-label="دسته‌های سرویس">
            <?php foreach ($catalog as $path => $group): ?>
              <a class="vn-btn vn-btn-neutral" href="/<?= $escape($path) ?>"><?= $icon($familyIcons[$path]) ?><?= $escape($group[0]) ?></a>
            <?php endforeach; ?>
            <a class="vn-text-link" href="/configure"><?= $icon('cpu') ?> پیکربندی دلخواه</a>
          </nav>
        <?php endif; ?>
        <?php require __DIR__ . '/partials/plan-cards.php'; ?>
      </section>
    <?php endif; ?>
  <?php endif; ?>

  <section class="vn-custom-build" aria-labelledby="custom-build-title">
    <span class="vn-icon-chip"><?= $icon('cpu') ?></span>
    <div><h2 id="custom-build-title">سرور شخصی خودتان را بسازید</h2><p>پردازنده، رم و فضای ذخیره‌سازی را متناسب با پروژه در پنل کاربری انتخاب کنید.</p></div>
    <a class="vn-btn vn-btn-primary" href="/client/store/custom">ساخت سرور شخصی <?= $icon('arrow') ?></a>
  </section>

  <?php require __DIR__ . '/partials/after-plans.php'; ?>

  <aside class="vn-focus">
    <h2>پلن‌های آمادهٔ خرید در پنل جدید</h2>
    <p>پلن‌هایی که با برچسب «پنل قبلی» مشخص شده‌اند همچنان در همان پنل سفارش و پشتیبانی می‌شوند.</p>
    <a href="<?= $configurePath ?? '/configure' ?>#<?= $configurePath ? 'config-plans' : 'servers' ?>">مقایسه بر اساس منابع و هزینه</a>
  </aside>

  <section class="vn-faq vn-section" aria-labelledby="faq-title">
    <div><h2 id="faq-title">پرسش‌های متداول</h2><p><?= $escape($displayName) ?></p></div>
    <div>
      <?php foreach ($faq as [$question, $answer]): ?>
        <details><summary><?= $escape($question) ?></summary><p><?= $escape($answer) ?></p></details>
      <?php endforeach; ?>
    </div>
  </section>

  <aside class="vn-help">
    <div><h2>برای انتخاب سرور راهنمایی می‌خواهید؟</h2><p>درباره منابع، پلن‌ها و شرایط سفارش با تیم ونوکس صحبت کنید.</p></div>
    <div class="vn-hero-actions">
      <a class="vn-btn vn-btn-primary" href="/client/tickets/new">ارسال تیکت <?= $icon('external') ?></a>
      <a class="vn-btn vn-btn-neutral" href="tel:+989120604597"><bdi>۰۹۱۲ ۰۶۰ ۴۵۹۷</bdi></a>
    </div>
  </aside>
</div>
<?php
if ($home) {
    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', '@id' => $siteUrl . '/#organization', 'name' => 'ونوکس سرور', 'alternateName' => 'VenuxServer', 'url' => $siteUrl . '/', 'logo' => $siteUrl . '/assets/images/logo.png', 'telephone' => '+989120604597'],
            ['@type' => 'WebSite', 'name' => 'ونوکس سرور', 'url' => $siteUrl . '/', 'inLanguage' => 'fa-IR', 'publisher' => ['@id' => $siteUrl . '/#organization']],
        ],
    ];
} else {
    $crumbs = [['name' => 'خانه', 'item' => $siteUrl . '/']];
    if ($parent) {
        $crumbs[] = ['name' => $catalog[$parent][0], 'item' => $siteUrl . '/' . $parent];
    }
    $crumbs[] = ['name' => $displayName, 'item' => $canonical];
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => array_map(static fn($index, $crumb) => ['@type' => 'ListItem', 'position' => $index + 1] + $crumb, array_keys($crumbs), $crumbs),
    ];
}
if ($plans) {
    $items = [];
    foreach ($plans as $position => $plan) {
        $items[] = ['@type'=>'ListItem', 'position'=>$position + 1, 'name'=>$plan['name'],
            'url'=>str_starts_with($plan['url'], '/') ? $siteUrl . $plan['url'] : $plan['url']];
    }
    $schema = [$schema, ['@context'=>'https://schema.org', '@type'=>'ItemList',
        'name'=>$displayName, 'itemListElement'=>$items]];
}
?>
<script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
