<?php
declare(strict_types=1);
require __DIR__ . '/../config/app.php';
$user = require_role('Admin');
$title = 'အစီရင်ခံစာများ'; $page = 'reports';
require ROOT_PATH . '/includes/header.php';
?>
<h1>အစီရင်ခံစာများ</h1>
<form id="filters" class="card filters">
  <label>အစီရင်ခံစာ အမျိုးအစား<select name="type">
    <option value="daily">နေ့စဉ် ခရီးစဉ်များ</option><option value="monthly">လစဉ် ခရီးစဉ်များ</option><option value="driver">ယာဉ်မောင်းအလိုက်</option><option value="car">ကားအလိုက်</option>
    <option value="success">အောင်မြင်သော ခရီးစဉ်များ</option><option value="cancelled">ပယ်ဖျက်ထားသော ခရီးစဉ်များ</option><option value="expense">အသုံးစရိတ်များ</option>
    <option value="financial">ငွေကြေး အနှစ်ချုပ်</option></select></label>
  <label>မှ (ရက်စွဲ)<input type="date" name="from" value="<?= e(date("Y-m-01")) ?>"></label>
  <label>အထိ (ရက်စွဲ)<input type="date" name="to" value="<?= e(date("Y-m-d")) ?>"></label>
  <?php $drivers = q("SELECT ID, DriverName, Username FROM users WHERE Role = 'Driver' ORDER BY DriverName")->fetchAll(); ?>
  <label>ယာဉ်မောင်း<select name="driver_id"><option value="">ယာဉ်မောင်းအားလုံး</option>
  <?php foreach ($drivers as $d): ?><option value="<?= (int) $d["ID"] ?>"><?= e($d["DriverName"] . " (" . $d["Username"] . ")") ?></option><?php endforeach ?></select></label>
  <a class="btn ghost" id="csv" href="#"><i data-lucide="download"></i>CSV ဖိုင် ထုတ်ယူရန်</a>
</form>
<p class="muted">ရက်စွဲအလိုက် စစ်ထုတ်မှုသည် ခရီးစဉ် စတင်ရက်ကို အခြေခံပါသည်။ ကုန်ကျစရိတ်အစီရင်ခံစာတွင် ကုန်ကျစရိတ် မှတ်တမ်းတင်သည့်ရက်ကို အသုံးပြုပါသည်။ ယာဉ်မောင်း/ကားအလိုက် နှင့် နေ့စဉ်/လစဉ် စုစုပေါင်းတွင် အောင်မြင်ပြီး ခရီးစဉ်များ၏ ဝင်ငွေကိုသာ ထည့်သွင်းပါသည်။</p>
<div id="report"></div>
<?php require ROOT_PATH . '/includes/footer.php';
