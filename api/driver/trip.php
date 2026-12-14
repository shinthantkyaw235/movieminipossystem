<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
api('Driver', ['GET' => fn(array $in, array $u) => ['trip' => get_trip(v_id($in), $u['ID'])]]);
