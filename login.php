<?php
$title = 'Log in';
require 'includes/header.php';
if (is_logged_in()) redirect('index.php');
$error = ''; $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(clean('email')); $pass = $_POST['password'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
        $error = 'Enter your email and password.';
    } else {
        $s = $pdo->prepare('SELECT id,password_hash FROM users WHERE email=?'); $s->execute([$email]);
        $u = $s->fetch();
        if ($u && password_verify($pass, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$u['id'];
            $next = $_GET['next'] ?? 'index.php';
            // only allow local file names to prevent open redirects
            if (!preg_match('/^[a-z_]+\.php(\?[a-z0-9=&_]*)?$/i', $next)) $next = 'index.php';
            redirect($next);
        }
        $error = 'Email or password is incorrect.';
    }
}
?>
<section class="page narrow">
  <h1>Log in</h1>
  <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="form" novalidate data-validate>
    <?= csrf_field() ?>
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" required></label>
    <label>Password <input type="password" name="password" required></label>
    <button class="btn btn-teal" type="submit">Log in</button>
    <p class="note">New here? <a href="register.php">Create an account</a></p>
  </form>
</section>
<?php require 'includes/footer.php'; ?>
