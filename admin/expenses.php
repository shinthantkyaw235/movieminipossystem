<?php
declare(strict_types=1);
require __DIR__ . '/../config/app.php';
$user = require_role('Admin');
$title = 'ကုန်ကျစရိတ်များ'; $page = 'expenses';
require ROOT_PATH . '/includes/header.php';
?>
<div class="head"><h1>ကုန်ကျစရိတ်များ</h1></div>
<p class="muted">ကုန်ကျစရိတ် ထည့်ရန် ခရီးစဉ်ကို ဖွင့်ပြီး "ကုန်ကျစရိတ် ထည့်ရန်" ကို နှိပ်ပါ။</p>
<form id="filters" class="card filters">
  <label>ရှာဖွေရန်<input name="search" type="search" placeholder="အကြောင်းအရင်း သို့မဟုတ် ယာဉ်မောင်း"></label>
  <label>ခရီးစဉ်အမှတ်<input name="code" type="search"></label>
  <label>မှ (ရက်စွဲ)<input type="date" name="from"></label>
  <label>အထိ (ရက်စွဲ)<input type="date" name="to"></label>
  <label>ထည့်သွင်းသူ<select name="source"><option value="">အားလုံး</option><option value="Driver">ယာဉ်မောင်း</option><option value="Admin">စီမံခန့်ခွဲသူ</option></select></label>
  <label>အမျိုးအစား<select name="category"><option value="">အားလုံး</option>
    <optgroup label="ယာဉ်မောင်း"><?php foreach (DRIVER_EXPENSE_CATEGORIES as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach ?></optgroup>
    <optgroup label="စီမံခန့်ခွဲသူ"><?php foreach (ADMIN_EXPENSE_CATEGORIES as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach ?></optgroup>
  </select></label>
  <button type="reset" class="btn ghost">ရှင်းလင်းရန်</button>
</form>
<div id="expenses"></div><div id="pager"></div>
<?php require ROOT_PATH . '/includes/footer.php';
