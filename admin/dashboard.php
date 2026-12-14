<?php
declare(strict_types=1);
require __DIR__ . '/../config/app.php';
$user = require_role('Admin');
$title = 'လုပ်ငန်း အကျဉ်းချုပ်'; $page = 'dashboard';
require ROOT_PATH . '/includes/header.php';
?>
<div class="admin-dashboard">
  <section class="dashboard-heading">
    <div>
      <p class="eyebrow">စီမံခန့်ခွဲမှု ဗဟိုဌာန</p>
      <h1>မင်္ဂလာပါ၊ <?= e($user['DriverName']) ?></h1>
      <p class="muted">ယနေ့ လုပ်ငန်းအခြေအနေကို တစ်နေရာတည်းတွင် စောင့်ကြည့်နိုင်ပါသည်။</p>
    </div>
    <a class="btn ghost" href="<?= e(url('admin/reports.php')) ?>"><i data-lucide="chart-no-axes-combined"></i> အစီရင်ခံစာ</a>
  </section>

  <section class="dashboard-section" aria-labelledby="quickTitle">
    <div class="section-heading"><div><h2 id="quickTitle">အမြန်လုပ်ဆောင်ရန်</h2><p class="muted">နေ့စဉ် အသုံးများသော စာမျက်နှာများ</p></div></div>
    <div class="admin-quick-grid">
      <a class="admin-quick-action" href="<?= e(url('admin/trips.php')) ?>"><span class="quick-icon"><i data-lucide="plus-circle"></i></span><span><strong>ခရီးစဉ်အသစ်</strong><small>ဖန်တီး / သတ်မှတ်</small></span><i class="quick-arrow" data-lucide="chevron-right"></i></a>
      <a class="admin-quick-action" href="<?= e(url('admin/expenses.php')) ?>"><span class="quick-icon"><i data-lucide="receipt"></i></span><span><strong>ကုန်ကျစရိတ်</strong><small>မှတ်တမ်းကြည့်ရန်</small></span><i class="quick-arrow" data-lucide="chevron-right"></i></a>
      <a class="admin-quick-action" href="<?= e(url('admin/drivers.php')) ?>"><span class="quick-icon"><i data-lucide="users"></i></span><span><strong>ယာဉ်မောင်းများ</strong><small>စာရင်း / အခြေအနေ</small></span><i class="quick-arrow" data-lucide="chevron-right"></i></a>
      <a class="admin-quick-action" href="<?= e(url('admin/cars.php')) ?>"><span class="quick-icon"><i data-lucide="car-front"></i></span><span><strong>ကားများ</strong><small>ယာဉ်စာရင်း</small></span><i class="quick-arrow" data-lucide="chevron-right"></i></a>
    </div>
  </section>

  <section class="dashboard-section" aria-labelledby="overviewTitle">
    <div class="section-heading"><div><h2 id="overviewTitle">လုပ်ငန်း အခြေအနေ</h2><p class="muted">ခရီးစဉ်နှင့် ယာဉ်မောင်း အနှစ်ချုပ်</p></div><a class="text-link" href="<?= e(url('admin/trips.php')) ?>">အားလုံးကြည့်ရန် <i data-lucide="arrow-up-right"></i></a></div>
    <div id="stats" class="dashboard-stats"><div class="loading" role="status" aria-label="ဖွင့်နေသည်"></div></div>
    <div class="trip-status-block">
      <div class="finance-group-heading"><h3>ခရီးစဉ်အခြေအနေအလိုက် ပမာဏ</h3><p>စောင့်ဆိုင်းဆဲ၊ ပြေးဆွဲနေဆဲနှင့် ပယ်ဖျက်ပြီး</p></div>
      <div id="tripStatusAmounts" class="dashboard-stats trip-status-grid"><div class="loading" role="status" aria-label="ဖွင့်နေသည်"></div></div>
    </div>
    <div class="trip-count-block">
      <div class="finance-group-heading"><h3>ခရီးစဉ်အရေအတွက်</h3><p>အခြေအနေအလိုက် စုစုပေါင်း</p></div>
      <div id="tripStatusCounts" class="dashboard-stats trip-status-grid"><div class="loading" role="status" aria-label="ဖွင့်နေသည်"></div></div>
    </div>
  </section>

  <section class="dashboard-section" aria-labelledby="financeTitle">
    <div class="section-heading"><div><h2 id="financeTitle">ငွေကြေး အခြေအနေ</h2><p class="muted">ဝင်ငွေ၊ ကုန်ကျစရိတ်နှင့် အသားတင်</p></div><a class="text-link" href="<?= e(url('admin/reports.php')) ?>">အသေးစိတ် <i data-lucide="arrow-up-right"></i></a></div>
    <div class="finance-group">
      <div class="finance-group-heading"><h3>ကုန်ကျစရိတ် အမျိုးအစား</h3><p>ယာဉ်မောင်းနှင့် စီမံခန့်ခွဲသူ ထည့်သွင်းထားသော ကုန်ကျစရိတ်</p></div>
      <div id="paymentFinance" class="payment-finance-grid" aria-label="ကုန်ကျစရိတ် အမျိုးအစား"><div class="loading" role="status" aria-label="ဖွင့်နေသည်"></div></div>
    </div>
    <div id="finance" class="finance-groups"><div class="loading" role="status" aria-label="ဖွင့်နေသည်"></div></div>
    <p class="dashboard-note"><i data-lucide="info"></i><span>ဝင်ငွေကို အောင်မြင်ပြီးခရီးစဉ်များ၏ မူလပမာဏဖြင့် တွက်ချက်ထားပြီး ကုန်ကျစရိတ်တွင် ယာဉ်မောင်း နှင့် စီမံခန့်ခွဲသူ ထည့်သွင်းထားသမျှ ပါဝင်ပါသည်။</span></p>
  </section>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
