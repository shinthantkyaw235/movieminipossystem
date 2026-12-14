<?php
declare(strict_types=1);
require __DIR__ . '/../config/app.php';
$user = require_role('Admin');
$title = 'ကားပြင်ဆင်စရိတ်'; $page = 'car-repair-costs';
require ROOT_PATH . '/includes/header.php';
?>
<div class="analytics-heading">
  <div><h1>ကားပြင်ဆင်စရိတ်</h1><p class="muted">ရွေးချယ်ထားသော ကား၏ ခရီးစဉ်များထဲမှ ကားပြင်ဆင်စရိတ် (ယာဉ်မောင်း ထည့်သွင်းသော ပြင်ဆင်စရိတ်) ကိုသာ ပေါင်းပြထားသည်။</p></div>
</div>
<section class="card analytics-filter-card">
  <label class="analytics-car-select">ကားရွေးချယ်ရန်<select id="repairCarSelect"><option value="">ကားရွေးချယ်ပါ</option></select></label>
  <h2>ကြည့်ရှုမည့်ကာလ</h2>
  <div class="period-switch" data-period-group="car-repair-costs" role="group" aria-label="ကားပြင်ဆင်စရိတ်ကာလ">
    <button type="button" data-period="day" class="active" aria-pressed="true">ယနေ့</button>
    <button type="button" data-period="week" aria-pressed="false">ယခုအပတ်</button>
    <button type="button" data-period="month" aria-pressed="false">ယခုလ</button>
    <button type="button" data-period="halfyear" aria-pressed="false">၆ လ</button>
    <button type="button" data-period="year" aria-pressed="false">ယခုနှစ်</button>
    <button type="button" data-period="all" aria-pressed="false">အားလုံး</button>
  </div>
  <p class="muted analytics-period-note" id="repairRange">ကုန်ကျစရိတ် မှတ်တမ်းတင်သည့်ရက်အလိုက် တွက်ချက်သည်။</p>
</section>
<div id="carRepairAnalytics" class="analytics-content"><div class="empty">ကားတစ်စီးကို အရင်ရွေးချယ်ပါ။</div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
