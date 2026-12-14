<?php
declare(strict_types=1);
require __DIR__ . '/../config/app.php';
$user = require_role('Admin');
$title = 'ခရီးစဉ်အားလုံး'; $page = 'trips';
require ROOT_PATH . '/includes/header.php';
?>
<div class="head"><h1>ခရီးစဉ်အားလုံး</h1><button type="button" class="btn primary" id="addTrip"><i data-lucide="circle-plus"></i>ခရီးစဉ်အသစ် ဖန်တီးရန်</button></div>
<form id="filters" class="card filters">
  <label>ခရီးစဉ်အမှတ်<input name="code" type="search"></label>
  <?php $drivers = q("SELECT ID, DriverName, Username FROM users WHERE Role = 'Driver' ORDER BY DriverName")->fetchAll(); ?>
  <label>ယာဉ်မောင်း<select name="driver_id"><option value="">ယာဉ်မောင်းအားလုံး</option>
  <?php foreach ($drivers as $d): ?><option value="<?= (int) $d["ID"] ?>"><?= e($d["DriverName"] . " (" . $d["Username"] . ")") ?></option><?php endforeach ?></select></label>
  <label>ကားနံပါတ်<input name="car" type="search"></label>
  <label>မှ (ရက်စွဲ)<input type="date" name="from"></label>
  <label>အထိ (ရက်စွဲ)<input type="date" name="to"></label>
  <label>ခရီးစဉ်အခြေအနေ<select name="status"><option value=""<?= (($_GET["status"] ?? "") === "") ? " selected" : "" ?>>အားလုံး</option><?php foreach (STATUSES as $s): ?><option value="<?= e($s) ?>"<?= (($_GET["status"] ?? "") === $s) ? " selected" : "" ?>><?= e(['Pending' => 'စောင့်ဆိုင်းဆဲ (ကားမသတ်မှတ်ရသေး)', 'In Progress' => 'ပြေးဆွဲနေဆဲ', 'Success' => 'အောင်မြင်ပြီး', 'Cancelled' => 'ပယ်ဖျက်ပြီး'][$s] ?? $s) ?></option><?php endforeach ?></select></label>
  <button type="reset" class="btn ghost">ရှင်းလင်းရန်</button>
</form>
<div id="trips"></div><div id="pager"></div>
<?php require ROOT_PATH . '/includes/footer.php';
