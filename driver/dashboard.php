<?php
declare(strict_types=1);
require __DIR__ . '/../config/app.php';
$user = require_role('Driver');
$title = 'အကျဉ်းချုပ်'; $page = 'dashboard';
require ROOT_PATH . '/includes/header.php';
?>
<h1>မင်္ဂလာပါ၊ <?= e($user["DriverName"]) ?></h1>
<h2>လက်ရှိ သွားရမည့် ခရီးစဉ်များ</h2>
<div id="activeTrips" class="list"></div>
<h2>ကျွန်ုပ်၏ စာရင်းအင်းများ</h2>
<div id="stats" class="stats"></div>
<?php require ROOT_PATH . '/includes/footer.php';
