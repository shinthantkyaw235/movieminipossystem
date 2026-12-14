<?php
/** Expects $title, $user (or null), $page (nav key), optional $bodyScript ('driver'|'admin'). */
declare(strict_types=1);
$role = $user['Role'] ?? null;
$area = $role === 'Admin' ? 'admin' : ($role === 'Driver' ? 'driver' : null);
$nav = [
    'driver' => [
        ['dashboard', 'ပင်မစာမျက်နှာ', 'house', 'dashboard.php'],
        ['my-trips', 'ကျွန်ုပ်၏ ခရီးစဉ်များ', 'truck', 'my-trips.php'],
        ['profile', 'ကိုယ်ရေးအချက်အလက်', 'user', 'profile.php']
    ],
    'admin'  => [
        ['dashboard', 'အကျဉ်းချုပ်', 'layout-dashboard', 'dashboard.php'],
        ['trips', 'ခရီးစဉ်များ', 'truck', 'trips.php'],
        ['cars', 'ကားများ', 'car', 'cars.php'],
        ['drivers', 'ယာဉ်မောင်းများ', 'users', 'drivers.php'],
        ['expenses', 'ကုန်ကျစရိတ်များ', 'receipt', 'expenses.php'],
        ['reports', 'အစီရင်ခံစာများ', 'chart-column', 'reports.php'],
        ['settings', 'ဆက်တင်များ', 'settings', 'settings.php'],
        ['expense-breakdown', 'သက်ဆိုင်ရာ ကုန်ကျစရိတ်', 'receipt-text', 'expense-breakdown.php'],
        ['car-repair-costs', 'ကားပြင်ဆင်စရိတ်', 'wrench', 'car-repair-costs.php'],
        ['labor-costs', 'အလုပ်သမားကုန်ကျစရိတ်', 'users-round', 'labor-costs.php']
    ],
];
?>
<!doctype html>
<html lang="my">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#2563EB">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="base-url" content="<?= e(BASE_URL) ?>">
<meta name="currency" content="<?= e(CURRENCY) ?>">
<title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
<?php if ($area): ?><link rel="stylesheet" href="<?= e(url("assets/css/$area.css?v=mobile-four-item-nav-20261214-1")) ?>"><?php endif ?>
<script src="<?= e(LUCIDE_URL) ?>" defer></script>
<script src="<?= e(url('assets/js/app.js?v=more-menu-fix-20261212-1')) ?>" defer></script>
<?php if ($area): ?><script src="<?= e(url("assets/js/$area.js?v=dashboard-header-nav-fix-20261214-3")) ?>" defer></script><?php endif ?>
</head>
<body class="<?= e($area ?? 'guest') ?>" data-page="<?= e($page) ?>">
<?php if ($area): ?>
<header class="topbar">
  <a class="brand" href="<?= e(url("$area/dashboard.php")) ?>"><i data-lucide="truck"></i><span><?= e(APP_NAME) ?></span></a>
  <div class="who"><span><?= e($user['DriverName']) ?></span>
    <button type="button" class="icon-btn" data-logout aria-label="အကောင့်ထွက်ရန်" title="အကောင့်ထွက်ရန်"><i data-lucide="log-out"></i><b>အကောင့်ထွက်ရန်</b></button></div>
</header>
<nav class="nav<?= $area === 'admin' ? ' admin-nav' : '' ?>" aria-label="အဓိက မီနူး">
<?php if ($area === 'admin'): ?>
  <a class="nav-primary<?= $page === 'dashboard' ? ' active' : '' ?>" href="<?= e(url('admin/dashboard.php')) ?>"<?= $page === 'dashboard' ? ' aria-current="page"' : '' ?>><i data-lucide="layout-dashboard"></i><span>အကျဉ်းချုပ်</span></a>
  <?php $pendingActive = $page === 'trips' && (($_GET['status'] ?? '') === 'Pending'); ?>
  <a class="nav-primary<?= $pendingActive ? ' active' : '' ?>" href="<?= e(url('admin/trips.php?status=Pending')) ?>"<?= $pendingActive ? ' aria-current="page"' : '' ?>><i data-lucide="clock-3"></i><span>စောင့်ဆိုင်းဆဲ</span></a>
  <?php $progressActive = $page === 'trips' && (($_GET['status'] ?? '') === 'In Progress'); ?>
  <a class="nav-primary<?= $progressActive ? ' active' : '' ?>" href="<?= e(url('admin/trips.php?status=In%20Progress')) ?>"<?= $progressActive ? ' aria-current="page"' : '' ?>><i data-lucide="route"></i><span>ပြေးဆွဲနေဆဲ</span></a>
  <button type="button" class="nav-more-toggle" aria-expanded="false" aria-controls="adminMoreMenu"><i data-lucide="grid-2x2"></i><span>နောက်ထပ်</span></button>
  <div class="nav-more-panel" id="adminMoreMenu" hidden>
    <?php foreach ($nav['admin'] as [$key, $label, $icon, $target]): if ($key === 'dashboard') continue; ?>
      <?php $itemActive = $page === $key && !isset($_GET['status']); ?>
      <a href="<?= e(url("admin/$target")) ?>"<?= $itemActive ? ' class="active" aria-current="page"' : '' ?>><i data-lucide="<?= e($icon) ?>"></i><span><?= e($label) ?></span></a>
    <?php endforeach ?>
  </div>
<?php else: ?>
  <?php foreach ($nav[$area] as [$key, $label, $icon, $target]): ?>
    <?php $active = $page === $key; ?>
    <a class="<?= $active ? 'active' : '' ?>" href="<?= e(url("$area/$target")) ?>"<?= $active ? ' aria-current="page"' : '' ?>><i data-lucide="<?= e($icon) ?>"></i><span><?= e($label) ?></span></a>
  <?php endforeach ?>
<?php endif ?>
</nav>
<?php endif ?>
<main class="main">
