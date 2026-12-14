<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
require ROOT_PATH . '/includes/admin.php';
api('Admin', ['POST' => function (array $in, array $u) {
    $new = ['DriverName' => v_text($in, 'driver_name', 'Name', 100), 'Username' => v_username($in)];
    transaction(function () use ($u, $new) {
        if (q('SELECT ID FROM users WHERE Username = ? AND ID <> ?', [$new['Username'], $u['ID']])->fetch()) throw new AppError('ဤအသုံးပြုသူအမည်ကို အသုံးပြုပြီးဖြစ်ပါသည်။', 409);
        q('UPDATE users SET DriverName = ?, Username = ? WHERE ID = ?', [$new['DriverName'], $new['Username'], $u['ID']]);
        audit($u['ID'], 'Edit Admin Profile', 'users', $u['ID'], ['DriverName' => $u['DriverName'], 'Username' => $u['Username']], $new);
    });
    return ['message' => 'ကိုယ်ရေးအချက်အလက် သိမ်းဆည်းပြီးပါပြီ။'];
}]);
