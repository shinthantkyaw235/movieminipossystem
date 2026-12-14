<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
api('Driver', ['POST' => function (array $in, array $u) {
    match (str_input($in, 'action')) {
        'update' => driver_update_expense($u, $in),
        'delete' => driver_delete_expense($u, $in),
        default => throw new AppError('လုပ်ဆောင်ချက် မမှန်ကန်ပါ။'),
    };
    return ['message' => str_input($in, 'action') === 'update' ? 'ကုန်ကျစရိတ် ပြင်ဆင်ပြီးပါပြီ။' : 'ကုန်ကျစရိတ် ဖျက်ပြီးပါပြီ။'];
}]);
