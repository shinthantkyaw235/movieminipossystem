<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
require ROOT_PATH . '/includes/admin.php';
api('Admin', [
    'GET'  => fn(array $in) => list_expenses($in),
    'POST' => function (array $in, array $u) {
        [$fn, $msg] = match (str_input($in, 'action')) {
            'create' => ['admin_add_expense', 'ကုန်ကျစရိတ် ထည့်သွင်းပြီးပါပြီ။'],
            'update' => ['admin_update_expense', 'ကုန်ကျစရိတ် ပြင်ဆင်ပြီးပါပြီ။'],
            'delete' => ['admin_delete_expense', 'ကုန်ကျစရိတ် ဖျက်ပြီးပါပြီ။'],
            default  => throw new AppError('လုပ်ဆောင်ချက် မမှန်ကန်ပါ။'),
        };
        $fn($u, $in);
        return ['message' => $msg];
    },
]);
