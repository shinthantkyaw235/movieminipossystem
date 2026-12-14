<?php
declare(strict_types=1);
require __DIR__ . '/../config/app.php';
$user = require_role('Admin');
$title = 'ယာဉ်မောင်းများ'; $page = 'drivers';
require ROOT_PATH . '/includes/header.php';
?>
<div class="head"><h1>ယာဉ်မောင်းများ</h1><button type="button" class="btn primary" id="addDriver"><i data-lucide="user-plus"></i>ယာဉ်မောင်း အသစ်ထည့်ရန်</button></div>
<form id="filters" class="card filters"><label>ရှာဖွေရန်<input name="search" type="search" placeholder="အမည် သို့မဟုတ် အသုံးပြုသူအမည်"></label></form>
<div id="drivers"></div>
<?php require ROOT_PATH . '/includes/footer.php';
