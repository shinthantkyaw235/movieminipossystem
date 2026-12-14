<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
api('Driver', ['POST' => function (array $in, array $u) { driver_finish_trip($u, $in, 'Cancelled'); return ['message' => 'ခရီးစဉ် ပယ်ဖျက်ပြီးပါပြီ။']; }]);
