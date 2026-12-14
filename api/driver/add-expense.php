<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
api('Driver', ['POST' => function (array $in, array $u) { driver_add_expense($u, $in); return ['message' => 'ကုန်ကျစရိတ် ထည့်သွင်းပြီးပါပြီ။']; }]);
