<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
// Drivers can only look at the trips Admin assigned to them
api('Driver', ['GET' => fn(array $in, array $u) => list_trips($in, $u['ID'])]);
