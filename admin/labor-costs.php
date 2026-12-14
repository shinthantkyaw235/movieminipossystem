<?php
declare(strict_types=1);
require __DIR__ . '/../config/app.php';
$user = require_role('Admin');
$title = 'အလုပ်သမားကုန်ကျစရိတ်'; $page = 'labor-costs';
require ROOT_PATH . '/includes/header.php';
?>
<div class="analytics-heading">
  <div><h1>အလုပ်သမားကုန်ကျစရိတ်</h1><p class="muted">စီမံခန့်ခွဲသူ မှ ထည့်သွင်းထားသော ယာဉ်မောင်း၊ စပယ်ယာနှင့် ကုန်တင်ကုန်ချ စရိတ်များကို သီးခြားပေါင်းပြထားသည်။</p></div>
</div>
<section class="card analytics-filter-card">
  <h2>ကြည့်ရှုမည့်ကာလ</h2>
  <div class="period-switch" data-period-group="labor-costs" role="group" aria-label="အလုပ်သမားကုန်ကျစရိတ်ကာလ">
    <button type="button" data-period="month" class="active" aria-pressed="true">ယခုလ</button>
    <button type="button" data-period="halfyear" aria-pressed="false">၆ လ</button>
    <button type="button" data-period="year" aria-pressed="false">ယခုနှစ်</button>
    <button type="button" data-period="all" aria-pressed="false">အားလုံး</button>
  </div>
  <p class="muted analytics-period-note" id="laborRange">လက်ရှိလအတွင်း မှတ်တမ်းတင်ထားသော အလုပ်သမားကုန်ကျစရိတ်များ</p>
</section>
<div id="laborAnalytics" class="analytics-content"><div class="loading" role="status"></div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
