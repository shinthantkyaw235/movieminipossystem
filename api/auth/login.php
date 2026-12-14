<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
api(null, ['POST' => function (array $in) {
    $u = attempt_login(str_input($in, 'username'), (string) (is_scalar($in['password'] ?? '') ? ($in['password'] ?? '') : ''), $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return ['redirect' => url(home_for($u['Role']))];
}]);
