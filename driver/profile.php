<?php
declare(strict_types=1);
require __DIR__ . '/../config/app.php';
$user = require_role('Driver');
$title = 'ကိုယ်ရေးအချက်အလက်'; $page = 'profile';
require ROOT_PATH . '/includes/header.php';
?>
<h1>ကျွန်ုပ်၏ ကိုယ်ရေးအချက်အလက်</h1>
<dl class="card details">
  <div><dt>ယာဉ်မောင်းအမည်</dt><dd><?= e($user["DriverName"]) ?></dd></div>
  <div><dt>အသုံးပြုသူအမည်</dt><dd><?= e($user["Username"]) ?></dd></div>
  <div><dt>အကောင့်အခြေအနေ</dt><dd><span class="badge success">အသုံးပြုနေသည်</span></dd></div>
  <div><dt>အကောင့်ဖွင့်သည့်ရက်</dt><dd><?= e(date("d/m/Y", strtotime($user["CreatedAt"]))) ?></dd></div>
</dl>
<form id="passwordForm" class="card">
  <h2>စကားဝှက် ပြောင်းရန်</h2>
  <label>လက်ရှိ စကားဝှက်<input type="password" name="current_password" autocomplete="current-password" required></label>
  <label>စကားဝှက်အသစ် (အနည်းဆုံး 8 လုံး)<input type="password" name="new_password" autocomplete="new-password" required minlength="8" maxlength="72"></label>
  <label>စကားဝှက်အသစ် ထပ်မံရိုက်ထည့်ပါ<input type="password" name="confirm_password" autocomplete="new-password" required minlength="8" maxlength="72"></label>
  <p class="alert" data-error hidden></p>
  <button class="btn primary block"><i data-lucide="key-round"></i>စကားဝှက် ပြောင်းရန်</button>
</form>
<button type="button" class="btn danger block" data-logout><i data-lucide="log-out"></i>အကောင့်ထွက်ရန်</button>
<?php require ROOT_PATH . '/includes/footer.php';
