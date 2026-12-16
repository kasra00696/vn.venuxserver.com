<?php

$standaloneTitle = 'راه‌اندازی پایگاه داده';
require dirname(__DIR__) . '/layout/standalone.php';
?>
<main class="login-card setup-card">
    <img src="/assets/images/logo.png" width="56" height="56" alt="ونوکس سرور">
    <h1>راه‌اندازی پایگاه داده</h1>
    <p>مشخصات اتصال MySQL را وارد کنید. در cPanel، نام پایگاه داده و نام کاربری معمولاً پیشوند حساب هاست دارند.</p>

    <?php if ($errorMessage): ?>
        <div class="login-error" role="alert">
            <strong>خطا:</strong> <?= htmlspecialchars($errorMessage) ?>
        </div>
    <?php endif; ?>

    <?php if ($successMessage): ?>
        <div class="setup-success" role="status">
            <h3 style="font-size: 1rem; margin-bottom: 6px;">راه‌اندازی کامل شد</h3>
            <p><?= htmlspecialchars($successMessage) ?></p>
            <a href="/" class="panel-button">
                ورود به صفحه اصلی vnserver &larr;
            </a>
        </div>
    <?php else: ?>
        <form method="POST">
            <div class="setup-grid">
                <div class="form-group">
                    <label for="db_host">آدرس سرور MySQL (Host):</label>
                    <input type="text" name="db_host" id="db_host" class="panel-field" dir="ltr" value="<?= htmlspecialchars($host) ?>" required>
                </div>
                <div class="form-group">
                    <label for="db_port">پورت:</label>
                    <input type="text" name="db_port" id="db_port" class="panel-field" dir="ltr" value="<?= htmlspecialchars($port) ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="db_name">نام دیتابیس (Database Name):</label>
                <input type="text" name="db_name" id="db_name" class="panel-field" dir="ltr" placeholder="مثال: venux_vnserver" value="<?= htmlspecialchars($dbName) ?>" required>
            </div>

            <div class="form-group">
                <label for="db_user">نام کاربری دیتابیس (Username):</label>
                <input type="text" name="db_user" id="db_user" class="panel-field" dir="ltr" placeholder="مثال: venux_user" value="<?= htmlspecialchars($dbUser) ?>" required>
            </div>

            <div class="form-group">
                <label for="db_pass">رمز عبور کاربر دیتابیس (Password):</label>
                <input type="password" name="db_pass" id="db_pass" class="panel-field" dir="ltr" placeholder="رمز عبور دیتابیس در cPanel">
            </div>

            <button type="submit" class="panel-button">
                تست اتصال و نصب خودکار دیتابیس
            </button>
        </form>
    <?php endif; ?>
</main>

</body>
</html>
