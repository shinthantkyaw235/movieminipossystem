<?php
declare(strict_types=1);
require __DIR__ . '/../config/app.php';
$user = require_role('Admin');
$title = 'သက်ဆိုင်ရာ ကုန်ကျစရိတ်'; $page = 'expense-breakdown';
require ROOT_PATH . '/includes/header.php';
?>
<div class="analytics-heading">
  <div><h1>သက်ဆိုင်ရာ ကုန်ကျစရိတ်</h1><p class="muted">ယာဉ်မောင်းနှင့် စီမံခန့်ခွဲသူ ထည့်သွင်းထားသော ကုန်ကျစရိတ်များကို အမျိုးအစားအလိုက် စုစုပေါင်းကြည့်ရန်။</p></div>
</div>
<section class="card analytics-filter-card">
  <h2>ကြည့်ရှုမည့်ကာလ</h2>
  <div class="period-switch" data-period-group="expense-breakdown" role="group" aria-label="ကုန်ကျစရိတ်ကာလ">
    <button type="button" data-period="day" class="active" aria-pressed="true">ယနေ့</button>
    <button type="button" data-period="week" aria-pressed="false">ယခုအပတ်</button>
    <button type="button" data-period="month" aria-pressed="false">ယခုလ</button>
    <button type="button" data-period="halfyear" aria-pressed="false">၆ လ</button>
    <button type="button" data-period="year" aria-pressed="false">ယခုနှစ်</button>
    <button type="button" data-period="all" aria-pressed="false">အားလုံး</button>
  </div>
  <p class="muted analytics-period-note" id="expenseBreakdownRange">ယနေ့ မှတ်တမ်းတင်ထားသည့် ကုန်ကျစရိတ်များ</p>
</section>
<div id="expenseBreakdown" class="analytics-content"><div class="loading" role="status"></div></div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
