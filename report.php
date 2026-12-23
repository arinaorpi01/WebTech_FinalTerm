<?php
$title = 'Report an Item';
require 'includes/header.php';
require_login();

$cats = categories();
$errors = [];
$v = ['type' => in_array($_GET['type'] ?? '', ['lost','found'], true) ? $_GET['type'] : 'lost',
      'title'=>'','category'=>'','location'=>'','date'=>date('Y-m-d'),'description'=>'','phone'=>$user['phone'] ?? ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = ['type'=>clean('type'),'title'=>clean('title'),'category'=>clean('category'),'location'=>clean('location'),
          'date'=>clean('date'),'description'=>clean('description'),'phone'=>clean('phone')];

    if (!in_array($v['type'], ['lost','found'], true)) $errors['type'] = 'Choose lost or found.';
    if (mb_strlen($v['title']) < 3 || mb_strlen($v['title']) > 100) $errors['title'] = 'Title must be 3–100 characters.';
    if (!in_array((int)$v['category'], array_column($cats, 'id')))   $errors['category'] = 'Select a category.';
    if (mb_strlen($v['location']) < 2 || mb_strlen($v['location']) > 100) $errors['location'] = 'Enter where it was lost or found.';
    if (!valid_date($v['date'])) $errors['date'] = 'Enter a valid date that is not in the future.';
    if (mb_strlen($v['description']) < 10 || mb_strlen($v['description']) > 1000) $errors['description'] = 'Description must be 10–1000 characters.';
    if (!valid_phone($v['phone'])) $errors['phone'] = 'Phone must be 7–20 digits (you may use + and -).';

    // Optional image upload
    $image = null;
    if (!empty($_FILES['image']['name'])) {
        $f = $_FILES['image'];
        if ($f['error'] !== UPLOAD_ERR_OK) {
            $errors['image'] = 'Upload failed. Try another file.';
        } elseif ($f['size'] > 2 * 1024 * 1024) {
            $errors['image'] = 'Image must be 2 MB or smaller.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime] ?? null;
            if (!$ext) $errors['image'] = 'Only JPG, PNG or WEBP images are allowed.';
            else $image = bin2hex(random_bytes(12)) . '.' . $ext;
        }
    }

    if (!$errors) {
        if ($image) move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/uploads/' . $image);
        $pdo->prepare('INSERT INTO items (user_id,type,title,category_id,location,item_date,description,image,contact_phone)
                       VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([$_SESSION['user_id'],$v['type'],$v['title'],(int)$v['category'],$v['location'],$v['date'],
                       $v['description'],$image,$v['phone'] ?: null]);
        flash('success', 'Your ' . $v['type'] . ' item report was posted.');
        redirect('my_reports.php');
    }
}
function err(array $e, string $k): string { return isset($e[$k]) ? '<small class="err">' . e($e[$k]) . '</small>' : ''; }
?>
<section class="page narrow">
  <h1>Report an item</h1>
  <form method="post" enctype="multipart/form-data" class="form" novalidate data-validate>
    <?= csrf_field() ?>
    <div class="seg">
      <label><input type="radio" name="type" value="lost" <?= $v['type']==='lost'?'checked':'' ?>> 🔴 I lost something</label>
      <label><input type="radio" name="type" value="found" <?= $v['type']==='found'?'checked':'' ?>> 🟢 I found something</label>
    </div><?= err($errors,'type') ?>
    <label>Item name <input name="title" value="<?= e($v['title']) ?>" required minlength="3" maxlength="100" placeholder="e.g. Black iPhone 13"></label><?= err($errors,'title') ?>
    <label>Category
      <select name="category" required><option value="">Select…</option>
        <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$v['category']===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
      </select></label><?= err($errors,'category') ?>
    <label>Location <input name="location" value="<?= e($v['location']) ?>" required maxlength="100" placeholder="e.g. Library, Cafeteria"></label><?= err($errors,'location') ?>
    <label>Date <input type="date" name="date" value="<?= e($v['date']) ?>" max="<?= date('Y-m-d') ?>" required></label><?= err($errors,'date') ?>
    <label>Description <textarea name="description" rows="4" required minlength="10" maxlength="1000" placeholder="Colour, brand, marks, where exactly…"><?= e($v['description']) ?></textarea></label><?= err($errors,'description') ?>
    <label>Contact phone (optional) <input name="phone" value="<?= e($v['phone']) ?>" pattern="\+?[0-9 \-]{7,20}"></label><?= err($errors,'phone') ?>
    <label>Photo (optional, JPG/PNG/WEBP, max 2 MB) <input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label><?= err($errors,'image') ?>
    <button class="btn btn-teal" type="submit">Post report</button>
  </form>
</section>
<?php require 'includes/footer.php'; ?>
