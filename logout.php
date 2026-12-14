<?php
declare(strict_types=1);
require __DIR__ . '/config/app.php';
send_security_headers();
// Logging out requires a POST with a valid CSRF token, so other sites cannot force it
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try { csrf_verify($_POST['csrf'] ?? null); logout(); redirect('login.php'); } catch (AppError) { }
}
$user = current_user();
if (!$user) redirect('login.php');
$title = 'အကောင့်ထွက်ရန်'; $page = 'logout';
require ROOT_PATH . '/includes/header.php';
?>
<section class="card login"><h1>Log out?</h1>
<form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<button class="btn danger block">အကောင့်ထွက်ရန်</button></form></section>
<?php require ROOT_PATH . '/includes/footer.php';
