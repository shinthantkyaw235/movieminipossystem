<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
require ROOT_PATH . '/includes/admin.php';
api('Admin', [
    'GET' => function (array $in) {
        $w = "Role = 'Driver'"; $p = [];
        if (($v = str_input($in, 'search')) !== '') { $w .= " AND (DriverName LIKE ? ESCAPE '!' OR Username LIKE ? ESCAPE '!')"; $p = [like($v), like($v)]; }
        return ['rows' => q("SELECT u.ID, u.DriverName, u.Username, u.IsActive, u.CreatedAt,
            (SELECT COUNT(*) FROM wavedata w WHERE w.DriverID = u.ID) AS Trips FROM users u WHERE $w ORDER BY u.DriverName", $p)->fetchAll()];
    },
    'POST' => function (array $in, array $u) {
        [$fn, $msg] = match (str_input($in, 'action')) {
            'create' => ['admin_create_driver', 'ယာဉ်မောင်းအကောင့် ဖန်တီးပြီးပါပြီ။'],
            'update' => ['admin_update_driver', 'ယာဉ်မောင်းအချက်အလက် ပြင်ဆင်ပြီးပါပြီ။'],
            'reset'  => ['admin_reset_password', 'စကားဝှက် ပြန်လည်သတ်မှတ်ပြီးပါပြီ။'],
            'active' => ['admin_set_active', 'အကောင့်အခြေအနေ ပြောင်းလဲပြီးပါပြီ။'],
            default  => throw new AppError('လုပ်ဆောင်ချက် မမှန်ကန်ပါ။'),
        };
        $fn($u, $in);
        return ['message' => $msg];
    },
]);
