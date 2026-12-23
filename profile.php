<?php
$title = 'Profile';
require 'includes/header.php';
require_login();
$errors = [];
$name = $user['name']; $phone = $user['phone'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = clean('name'); $phone = clean('phone');
    $cur = $_POST['current'] ?? ''; $new = $_POST['new'] ?? '';

    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) $errors['name'] = 'Enter your name (2–80 characters).';
    if (!valid_phone($phone)) $errors['phone'] = 'Phone must be 7–20 digits (you may use + and -).';

    $changePass = $new !== '' || $cur !== '';
    if ($changePass) {
        $h = $pdo->prepare('SELECT password_hash FROM users WHERE id=?'); $h->execute([$user['id']]);
        if (!password_verify($cur, $h->fetchColumn())) $errors['current'] = 'Current password is incorrect.';
        if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new))
            $errors['new'] = 'New password needs 8+ characters with a letter and a number.';
    }
    if (!$errors) {
        $pdo->prepare('UPDATE users SET name=?, phone=? WHERE id=?')->execute([$name, $phone ?: null, $user['id']]);
        if ($changePass) $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')
                             ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        flash('success', 'Profile updated.');
        redirect('profile.php');
    }
}
function err(array $e, string $k): string { return isset($e[$k]) ? '<small class="err">' . e($e[$k]) . '</small>' : ''; }
?>
<section class="page narrow">
  <h1>Your profile</h1>
  <form method="post" class="form" novalidate data-validate>
    <?= csrf_field() ?>
    <label>Email <input value="<?= e($user['email']) ?>" disabled></label>
    <label>Full name <input name="name" value="<?= e($name) ?>" required minlength="2" maxlength="80"></label><?= err($errors,'name') ?>
    <label>Phone <input name="phone" value="<?= e($phone) ?>" pattern="\+?[0-9 \-]{7,20}"></label><?= err($errors,'phone') ?>
    <h2>Change password <small>(leave blank to keep current)</small></h2>
    <label>Current password <input type="password" name="current"></label><?= err($errors,'current') ?>
    <label>New password <input type="password" name="new" minlength="8"></label><?= err($errors,'new') ?>
    <button class="btn btn-teal" type="submit">Save changes</button>
  </form>
</section>
<?php require 'includes/footer.php'; ?>
