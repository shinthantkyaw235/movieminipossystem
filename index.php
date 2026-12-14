<?php
declare(strict_types=1);
require __DIR__ . '/config/app.php';
$u = current_user();
redirect($u ? home_for($u['Role']) : 'login.php');
