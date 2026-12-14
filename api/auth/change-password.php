<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
api('Any', ['POST' => function (array $in, array $u) {
    change_password($u, $in);
    return ['message' => 'စကားဝှက် ပြောင်းလဲပြီးပါပြီ။ အခြားစက်များမှ အကောင့်ထွက်ပြီးပါပြီ။'];
}]);
