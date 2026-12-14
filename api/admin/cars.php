<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
require ROOT_PATH . '/includes/admin.php';
api('Admin', [
    'GET' => function (array $in) {
        $w = '1=1'; $p = [];
        if (($v = str_input($in, 'search')) !== '') { $w .= " AND (c.CarNumber LIKE ? ESCAPE '!' OR c.CarType LIKE ? ESCAPE '!')"; $p = [like($v), like($v)]; }
        return ['rows' => q("SELECT c.ID, c.CarNumber, c.CarType, c.IsActive, c.CreatedAt,
            (SELECT COUNT(*) FROM wavedata w WHERE w.CarID = c.ID) AS Trips FROM cars c WHERE $w ORDER BY c.CarNumber", $p)->fetchAll()];
    },
    'POST' => function (array $in, array $u) {
        [$fn, $msg] = match (str_input($in, 'action')) {
            'create' => ['admin_create_car', 'ကား ထည့်သွင်းပြီးပါပြီ။'],
            'update' => ['admin_update_car', 'ကား အချက်အလက် ပြင်ဆင်ပြီးပါပြီ။'],
            'active' => ['admin_set_car_active', 'ကား အခြေအနေ ပြောင်းလဲပြီးပါပြီ။'],
            default  => throw new AppError('လုပ်ဆောင်ချက် မမှန်ကန်ပါ။'),
        };
        $fn($u, $in);
        return ['message' => $msg];
    },
]);
