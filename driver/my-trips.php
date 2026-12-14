<?php
declare(strict_types=1);
require __DIR__ . '/../config/app.php';
$user = require_role('Driver');
$title = 'ကျွန်ုပ်၏ ခရီးစဉ်များ'; $page = 'my-trips';
require ROOT_PATH . '/includes/header.php';
?>
<h1>ကျွန်ုပ်၏ ခရီးစဉ်များ</h1>
<div class="chips" id="chips">
  <button type="button" data-status="" class="active">အားလုံး</button><button type="button" data-status="In Progress">ပြေးဆွဲနေဆဲ</button><button type="button" data-status="Success">အောင်မြင်ပြီး</button>
  <button type="button" data-status="Cancelled">ပယ်ဖျက်ပြီး</button>
</div>
<form id="filters" class="card filters">
  <label>ခရီးစဉ်နံပါတ်<input name="code" type="search" placeholder="ရှာဖွေရန်"></label>
  <label>မှ (ရက်စွဲ)<input type="date" name="from"></label>
  <label>အထိ (ရက်စွဲ)<input type="date" name="to"></label>
  <input type="hidden" name="status">
  <button type="reset" class="btn ghost">ရှင်းလင်းရန်</button>
</form>
<div id="trips" class="list"></div>
<div id="pager"></div>
<?php require ROOT_PATH . '/includes/footer.php';
