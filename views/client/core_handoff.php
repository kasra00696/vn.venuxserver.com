<!doctype html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><title>تکمیل ورود ونوکس</title></head>
<body>
  <form id="core-handoff" method="post" action="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="handoff_code" value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="redirect_uri" value="<?= htmlspecialchars($callback, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="state" value="<?= htmlspecialchars($state, ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit">تکمیل ورود ونوکس</button>
  </form>
  <script nonce="<?= htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') ?>">document.getElementById('core-handoff').submit();</script>
</body>
</html>
