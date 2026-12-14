<?php
/** Shared login screen. Expects $isAdmin. */
declare(strict_types=1);
send_security_headers();
if ($u = current_user()) redirect(home_for($u['Role']));
csrf_token(); // issue the guest cookie before any output
$title = $isAdmin ? 'စီမံခန့်ခွဲသူ ဝင်ရန်' : 'အကောင့်ဝင်ရန်';
$user = null;
$page = 'login';
require ROOT_PATH . '/includes/header.php';
?>
<section class="card login">
  <div class="login-head"><i data-lucide="<?= $isAdmin ? 'shield-check' : 'truck' ?>"></i>
    <h1><?= e($title) ?></h1><p class="muted"><?= e(APP_NAME) ?></p></div>
  <form id="loginForm" autocomplete="on">
    <label>အသုံးပြုသူအမည်<input name="username" autocomplete="username" autocapitalize="none" required maxlength="50"></label>
    <label>စကားဝှက်<input name="password" type="password" autocomplete="current-password" required maxlength="72"></label>
    <p class="alert" data-error hidden></p>
    <button class="btn primary block"><i data-lucide="log-in"></i>အကောင့်ဝင်ရန်</button>
  </form>
  <p class="center"><a href="<?= e(url($isAdmin ? 'login.php' : 'admin/login.php')) ?>"><?= $isAdmin ? 'ယာဉ်မောင်း ဝင်ရန်' : 'စီမံခန့်ခွဲသူ ဝင်ရန်' ?></a></p>
</section>
<?php require ROOT_PATH . '/includes/footer.php';
