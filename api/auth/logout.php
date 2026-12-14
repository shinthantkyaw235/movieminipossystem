<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
api('Any', ['POST' => function () { logout(); return ['redirect' => url('login.php')]; }]);
