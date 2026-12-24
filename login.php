<?php
$title = 'Log in';
define('AUTH_PAGE', true);
require __DIR__ . '/dashboard.php';
if (is_logged_in()) redirect('dashboard.php');
$error = ''; $email = is_string($_COOKIE['campus_email'] ?? null) ? $_COOKIE['campus_email'] : '';
$remember = $email !== '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $remember = isset($_POST['remember']);
    $email = strtolower(clean('email')); $pass = $_POST['password'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120 || $pass === '' || strlen($pass) > 72) {
        $error = 'Enter your email and password.';
    } else {
        $s = $pdo->prepare('SELECT id,password_hash FROM users WHERE email=?'); $s->execute([$email]);
        $u = $s->fetch();
        if ($u && password_verify($pass, $u['password_hash'])) {
            sign_in((int)$u['id']);
            setcookie('campus_email', $remember ? $email : '', [
                'expires' => $remember ? time() + 30 * 86400 : 1,
            ] + $cookieOptions);
            $next = $_GET['next'] ?? '';
            // Accept only known dashboard destinations after login.
            if (!preg_match('/^dashboard\.php\?page=(dashboard|profile|report(&type=(lost|found))?|item&id=\d+)$/D', $next)) {
                $next = 'dashboard.php';
            }
            redirect($next);
        }
        $error = 'Email or password is incorrect.';
    }
}
show_header($title);
?>
<section class="page narrow">
  <h1>Log in</h1>
  <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <label>Email <input type="email" name="email" autocomplete="username" maxlength="120" value="<?= e($email) ?>" required></label>
    <label>Password <input type="password" name="password" autocomplete="current-password" required></label>
    <label class="check"><input type="checkbox" name="remember" <?= $remember ? 'checked' : '' ?>> Remember my email on this device for 30 days</label>
    <button class="btn btn-teal" type="submit">Log in</button>
    <p class="note">New here? <a href="dashboard.php?page=register">Create an account</a></p>
  </form>
</section>
<?php show_footer(); ?>
