                <?php if (!empty($order['custom_build'])): ?>
                <label class="service-check service-wide">
                  <input type="checkbox" name="refresh_group_config" value="1">
                  استفاده از تنظیمات فعلی تحویل گروه و پلن روی همان سرور با حفظ منابع و مبلغ سفارش
                </label>
                <?php endif; ?>
                <label class="block md:col-span-3">اصلاح متغیرهای Egg همین سفارش هنگام ساخت مجدد
                  <textarea class="panel-field mt-1 w-full font-mono" name="egg_corrections" dir="ltr" rows="2" maxlength="8192" placeholder="NAME=value"></textarea>
                </label>
