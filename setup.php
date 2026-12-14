<?php

/** One-time first Admin creation. Works only while SETUP_KEY is set and no Admin exists. */
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require __DIR__ . '/config/app.php';
send_security_headers();
if (SETUP_KEY === '' || q("SELECT COUNT(*) FROM users WHERE Role = 'Admin'")->fetchColumn() > 0) {
    http_response_code(404);
    exit('Not found.');
}
$error = '';
csrf_token(); // issue the guest cookie before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_verify($_POST['csrf'] ?? null);
        if (!hash_equals(SETUP_KEY, str_input($_POST, 'setup_key'))) { sleep(2); throw new AppError('တပ်ဆင်မှု သော့ချက် မှားယွင်းနေပါသည်။'); }
        create_admin(v_text($_POST, 'driver_name', 'အမည်အပြည့်အစုံ', 100), v_username($_POST), v_password($_POST));
        redirect('login.php');
    } catch (AppError $ex) { $error = $ex->getMessage(); }
}
$title = 'ပထမဆုံး စတင်ပြင်ဆင်ခြင်း'; $user = null; $page = 'setup';
require ROOT_PATH . '/includes/header.php';
?>
<section class="card login"><div class="login-head"><h1>စီမံခန့်ခွဲသူ အကောင့်ဖွင့်ရန်</h1></div>
<form method="post">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <label>တပ်ဆင်မှု သော့ချက်<input type="password" name="setup_key" required></label>
  <label>အမည်အပြည့်အစုံ<input name="driver_name" required maxlength="100" value="<?= e(str_input($_POST, 'driver_name')) ?>"></label>
  <label>အသုံးပြုသူအမည်<input name="username" required autocapitalize="none" value="<?= e(str_input($_POST, 'username')) ?>"></label>
  <label>စကားဝှက် (အနည်းဆုံး 8 လုံး)<input type="password" name="password" required minlength="8"></label>
  <label>စကားဝှက် ထပ်မံရိုက်ထည့်ပါ<input type="password" name="confirm_password" required minlength="8"></label>
  <?php if ($error): ?><p class="alert"><?= e($error) ?></p><?php endif ?>
  <button class="btn primary block">စီမံခန့်ခွဲသူ အကောင့်ဖွင့်ရန်</button>
</form></section>
<?php require ROOT_PATH . '/includes/footer.php';
