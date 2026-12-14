<?php
declare(strict_types=1);
require __DIR__ . '/../config/app.php';
$user = require_role('Admin');
$title = 'ကားများ'; $page = 'cars';
require ROOT_PATH . '/includes/header.php';
?>
<div class="head"><h1>ကားများ</h1><button type="button" class="btn primary" id="addCar"><i data-lucide="plus"></i>ကား အသစ်ထည့်ရန်</button></div>
<form id="filters" class="card filters"><label>ရှာဖွေရန်<input name="search" type="search" placeholder="ကားနံပါတ် သို့မဟုတ် အမျိုးအစား"></label></form>
<div id="cars"></div>
<?php require ROOT_PATH . '/includes/footer.php';
