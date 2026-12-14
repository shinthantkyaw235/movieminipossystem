<?php
declare(strict_types=1);
require __DIR__ . '/../config/app.php';
$user = require_role('Admin');
$title = 'ခရီးစဉ် အသေးစိတ်'; $page = 'trips';
require ROOT_PATH . '/includes/header.php';
?>
<a class="back" href="<?= e(url("admin/trips.php")) ?>"><i data-lucide="arrow-left"></i>ခရီးစဉ်အားလုံး</a>
<div id="trip"></div>
<?php require ROOT_PATH . '/includes/footer.php';
