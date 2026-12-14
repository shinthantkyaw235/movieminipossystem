<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
// Active cars and drivers for the "choose car and driver" dialog
api('Admin', ['GET' => fn() => [
    'cars'    => q('SELECT ID, CarNumber, CarType FROM cars WHERE IsActive = 1 ORDER BY CarNumber')->fetchAll(),
    'drivers' => q("SELECT ID, DriverName, Username FROM users WHERE Role = 'Driver' AND IsActive = 1 ORDER BY DriverName")->fetchAll(),
]]);
