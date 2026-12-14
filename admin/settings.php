<?php
declare(strict_types=1);
require __DIR__ . '/../config/app.php';
$user = require_role('Admin');
$title = 'ဆက်တင်များ'; $page = 'settings';
require ROOT_PATH . '/includes/header.php';
?>
<h1>ဆက်တင်များ</h1>
<form id="profileForm" class="card">
  <h2>စီမံခန့်ခွဲသူ အချက်အလက်</h2>
  <label>အမည်<input name="driver_name" required maxlength="100" value="<?= e($user["DriverName"]) ?>"></label>
  <label>အသုံးပြုသူအမည်<input name="username" required maxlength="50" autocapitalize="none" value="<?= e($user["Username"]) ?>"></label>
  <p class="alert" data-error hidden></p>
  <button class="btn primary block"><i data-lucide="save"></i>အချက်အလက် သိမ်းရန်</button>
</form>
<form id="passwordForm" class="card">
  <h2>စကားဝှက် ပြောင်းရန်</h2>
  <label>လက်ရှိ စကားဝှက်<input type="password" name="current_password" autocomplete="current-password" required></label>
  <label>စကားဝှက်အသစ် (အနည်းဆုံး 8 လုံး)<input type="password" name="new_password" autocomplete="new-password" required minlength="8" maxlength="72"></label>
  <label>စကားဝှက်အသစ် ထပ်မံရိုက်ထည့်ပါ<input type="password" name="confirm_password" autocomplete="new-password" required minlength="8" maxlength="72"></label>
  <p class="alert" data-error hidden></p>
  <button class="btn primary block"><i data-lucide="key-round"></i>စကားဝှက် ပြောင်းရန်</button>
</form>
<section class="card"><h2>အကောင့်</h2>
  <dl class="details"><div><dt>အခန်းကဏ္ဍ</dt><dd>စီမံခန့်ခွဲသူ</dd></div><div><dt>ဖန်တီးသည့်ရက်</dt><dd><?= e(date("d/m/Y", strtotime($user["CreatedAt"]))) ?></dd></div></dl>
  <button type="button" class="btn danger block" data-logout><i data-lucide="log-out"></i>အကောင့်ထွက်ရန်</button>
</section>
<?php require ROOT_PATH . '/includes/footer.php';
