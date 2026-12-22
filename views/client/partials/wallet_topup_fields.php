<?= \VnServer\Core\Csrf::field() ?>
<input type="hidden" name="request_key" value="<?= htmlspecialchars($form['key']) ?>">
<label>مبلغ شارژ (تومان)
  <input class="panel-field" name="amount" value="<?= htmlspecialchars($form['amount']) ?>"
    inputmode="numeric" required maxlength="18" dir="ltr" aria-describedby="wallet-topup-amount-help">
</label>
<small id="wallet-topup-amount-help">حداقل مبلغ شارژ ۱٬۰۰۰ تومان است.</small>
