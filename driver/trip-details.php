<?php
declare(strict_types=1);
require __DIR__ . '/../config/app.php';
$user = require_role('Driver');
$title = 'ခရီးစဉ် အသေးစိတ်'; $page = 'my-trips';
require ROOT_PATH . '/includes/header.php';
?>
<a class="back" href="<?= e(url("driver/my-trips.php")) ?>"><i data-lucide="arrow-left"></i>ကျွန်ုပ်၏ ခရီးစဉ်များ</a>
<div id="trip"></div>
<?php require ROOT_PATH . '/includes/footer.php';
