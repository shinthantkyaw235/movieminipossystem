<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
require ROOT_PATH . '/includes/admin.php';
api('Admin', [
    'GET'  => fn(array $in) => isset($in['id']) ? ['trip' => get_trip(v_id($in))] : list_trips($in),
    'POST' => function (array $in, array $u) {
        switch (str_input($in, 'action')) {
            case 'create':
                $id = admin_create_trip($u, $in);
                return ['id' => $id, 'message' => 'ခရီးစဉ်အသစ် ဖန်တီးပြီးပါပြီ။ ကားနှင့် ယာဉ်မောင်းကို ဆက်ရွေးပါ။', 'redirect' => url("admin/trip-details.php?id=$id")];
            case 'update':
                admin_update_trip($u, $in);
                return ['message' => 'ခရီးစဉ် အချက်အလက် ပြင်ဆင်ပြီးပါပြီ။'];
            case 'assign':
                admin_assign_trip($u, $in);
                return ['message' => 'ကားနှင့် ယာဉ်မောင်း သတ်မှတ်ပြီး ခရီးစဉ်ကို ပေးပို့ပြီးပါပြီ။'];
            case 'unassign':
                admin_unassign_trip($u, $in);
                return ['message' => 'ကားနှင့် ယာဉ်မောင်း သတ်မှတ်ချက်ကို ပယ်ဖျက်ပြီးပါပြီ။'];
            case 'complete':
                admin_finish_trip($u, $in, 'Success');
                return ['message' => 'ခရီးစဉ် ပြီးဆုံးကြောင်း မှတ်ပြီးပါပြီ။'];
            case 'cancel':
                admin_finish_trip($u, $in, 'Cancelled');
                return ['message' => 'ခရီးစဉ် ပယ်ဖျက်ပြီးပါပြီ။'];
            case 'reopen':
                admin_reopen_trip($u, $in);
                return ['message' => 'ခရီးစဉ်ကို ပြန်ဖွင့်ပြီးပါပြီ။'];
        }
        throw new AppError('လုပ်ဆောင်ချက် မမှန်ကန်ပါ။');
    },
]);
