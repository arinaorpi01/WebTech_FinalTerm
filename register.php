<?php
$title = 'Sign up';
require 'includes/header.php';
if (is_logged_in()) redirect('index.php');
$errors = []; $v = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = ['name' => clean('name'), 'email' => strtolower(clean('email')), 'phone' => clean('phone')];
    $pass = $_POST['password'] ?? ''; $conf = $_POST['confirm'] ?? '';

    if (mb_strlen($v['name']) < 2 || mb_strlen($v['name']) > 80) $errors['name'] = 'Enter your name (2–80 characters).';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';
    if (!valid_phone($v['phone'])) $errors['phone'] = 'Phone must be 7–20 digits (you may use + and -).';
    if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass))
        $errors['password'] = 'Password needs 8+ characters with a letter and a number.';
    if ($pass !== $conf) $errors['confirm'] = 'Passwords do not match.';

    if (!$errors) {
        $s = $pdo->prepare('SELECT id FROM users WHERE email=?'); $s->execute([$v['email']]);
        if ($s->fetch()) $errors['email'] = 'This email is already registered. Try logging in.';
    }
    if (!$errors) {
        $pdo->prepare('INSERT INTO users (name,email,phone,password_hash) VALUES (?,?,?,?)')
            ->execute([$v['name'], $v['email'], $v['phone'] ?: null, password_hash($pass, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$pdo->lastInsertId();
        flash('success', 'Welcome! Your account is ready.');
        redirect('index.php');
    }
}
function err(array $e, string $k): string { return isset($e[$k]) ? '<small class="err">' . e($e[$k]) . '</small>' : ''; }
?>
<section class="page narrow">
  <h1>Create your account</h1>
  <form method="post" class="form" novalidate data-validate>
    <?= csrf_field() ?>
    <label>Full name <input name="name" value="<?= e($v['name']) ?>" required minlength="2" maxlength="80"></label><?= err($errors,'name') ?>
    <label>Email <input type="email" name="email" value="<?= e($v['email']) ?>" required></label><?= err($errors,'email') ?>
    <label>Phone (optional) <input name="phone" value="<?= e($v['phone']) ?>" pattern="\+?[0-9 \-]{7,20}"></label><?= err($errors,'phone') ?>
    <label>Password <input type="password" name="password" required minlength="8"></label><?= err($errors,'password') ?>
    <label>Confirm password <input type="password" name="confirm" required></label><?= err($errors,'confirm') ?>
    <button class="btn btn-teal" type="submit">Create account</button>
    <p class="note">Already registered? <a href="login.php">Log in</a></p>
  </form>
</section>
<?php require 'includes/footer.php'; ?>
