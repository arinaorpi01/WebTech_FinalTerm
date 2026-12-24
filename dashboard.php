<?php
// Defaults for a local XAMPP installation.
$host = getenv('DB_HOST') ?: 'localhost';
$db = getenv('DB_NAME') ?: 'dashboard_db';
try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        getenv('DB_USER') ?: 'root',
        (string)getenv('DB_PASS'),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Check dashboard.php and import dashboard_db.sql.');
}

// Session and shared helpers

date_default_timezone_set('Asia/Dhaka');

$cookieOptions = [
    'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/',
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
];
session_name('campus_session');
session_set_cookie_params($cookieOptions);
session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1]);
header('X-Content-Type-Options: nosniff');

// The forms and filters only accept scalar UTF-8 values.
foreach (array_merge(array_values($_POST), array_values($_GET)) as $value) {
    if (!is_string($value) || str_contains($value, "\0") || !mb_check_encoding($value, 'UTF-8')) {
        http_response_code(400);
        exit('Invalid request.');
    }
}

$user = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare('SELECT id, name, email, phone FROM users WHERE id=?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) unset($_SESSION['user_id']);
}

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function clean(string $key): string {
    return trim($_POST[$key] ?? '');
}

function redirect(string $url): never {
    header('Location: ' . $url, true, 303);
    exit;
}

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function require_login(string $page): void {
    if (is_logged_in()) return;

    $next = 'dashboard.php?page=' . $page;
    if ($page === 'report' && in_array($_GET['type'] ?? '', ['lost', 'found'], true)) {
        $next .= '&type=' . $_GET['type'];
    }
    redirect('login.php?next=' . urlencode($next));
}

function sign_in(int $id): void {
    session_regenerate_id(true);
    $_SESSION = ['user_id' => $id];
}

function csrf_field(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function csrf_check(): void {
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Your session expired. Reload the page and try again.');
    }
}

function flash(string $kind, string $message): void {
    $_SESSION['flash'] = [$kind, $message];
}

function err(array $errors, string $key): string {
    return isset($errors[$key]) ? '<small class="err">' . e($errors[$key]) . '</small>' : '';
}

function valid_date(string $value): bool {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value && $value >= '1000-01-01' && $value <= date('Y-m-d');
}

function valid_phone(string $phone): bool {
    return $phone === '' || (strlen($phone) <= 20 && preg_match('/^\+?[0-9 -]+$/D', $phone)
        && strlen(preg_replace('/\D/', '', $phone)) >= 7);
}

function valid_password(string $password): bool {
    return mb_strlen($password) >= 8 && strlen($password) <= 72
        && preg_match('/[A-Za-z]/', $password) && preg_match('/[0-9]/', $password);
}

function categories(): array {
    global $pdo;
    return $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
}

function category_icon(string $name): string {
    return ['Electronics'=>'🎧', 'Bags'=>'🎒', 'Bottles'=>'🧴', 'Keys'=>'🔑',
            'Books'=>'📚', 'Clothing'=>'🧥', 'ID & Cards'=>'🪪'][$name] ?? '📦';
}

function item_card(array $item): string {
    $photo = $item['image'] ? '<img alt="" src="uploads/' . e($item['image']) . '">' : category_icon($item['category']);
    return '<a class="card" href="dashboard.php?page=item&id=' . (int)$item['id'] . '">
        <div class="thumb">' . $photo . '</div>
        <span class="badge ' . e($item['type']) . '">' . ucfirst(e($item['type'])) . '</span>
        <strong>' . e($item['title']) . '</strong>
        <span class="muted">' . e($item['location']) . ' · ' . date('d M Y', strtotime($item['item_date'])) . '</span></a>';
}

// Shared layout for all pages, including login.
function show_header(string $title): void {
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · Campus Lost &amp; Found</title>
  <link rel="stylesheet" href="assets/dashboard.css">
  <script src="assets/dashboard.js" defer></script>
</head>
<body>
<header>
  <nav aria-label="Main">
    <a class="brand" href="dashboard.php?page=home">
      <svg width="36" height="36" viewBox="0 0 36 36" aria-hidden="true">
        <rect width="36" height="36" rx="11" fill="#086653"/>
        <path d="M18 29Q8 18 9 14a9 9 0 1 1 18 0Q28 18 18 29" fill="#c9f592"/>
        <path d="m14 15 3 3 5-6" stroke="#085746" stroke-width="2.4" fill="none"/>
      </svg>Campus Lost &amp; Found</a>
    <a href="dashboard.php?page=items">Browse items</a>
    <?php if (is_logged_in()): ?>
      <a href="dashboard.php">Dashboard</a>
      <a href="dashboard.php?page=profile">Profile</a>
      <form method="post" action="logout.php"><?= csrf_field() ?><button class="btn outline">Log out</button></form>
    <?php else: ?>
      <a href="login.php">Log in</a>
      <a class="btn btn-teal" href="dashboard.php?page=register">Sign up</a>
    <?php endif; ?>
  </nav>
</header>
<main>
<?php if (isset($_SESSION['flash'])):
    [$kind, $message] = $_SESSION['flash'];
    unset($_SESSION['flash']); ?>
  <p role="status" class="alert <?= e($kind) ?>"><?= e($message) ?></p>
<?php endif; ?>
<?php
}

function show_footer(): void {
?>
</main>
<footer>Campus Lost &amp; Found</footer>
</body>
</html>
<?php
}

// Login and logout only need the database, session and shared functions above.
if (defined('AUTH_PAGE')) return;

// Choose a page. Only the named sections below can run.
$page = $_GET['page'] ?? (is_logged_in() ? 'dashboard' : 'home');

// Public homepage
if ($page === 'home') {
    $title = 'Home';
    $recent = $pdo->query(
        "SELECT i.*, c.name AS category FROM items i
         JOIN categories c ON c.id=i.category_id
         WHERE i.status='open' ORDER BY i.created_at DESC, i.id DESC LIMIT 4"
    )->fetchAll();
    show_header($title);
?>
    <section class="hero">
      <div>
        <p class="eyebrow">Campus lost &amp; found</p>
        <h1>Lost something?<br><em>Find it here.</em></h1>
        <p>Search campus reports or help someone get their belongings back.</p>
        <div class="hero-actions">
          <a class="btn btn-teal" href="dashboard.php?page=report&amp;type=lost">I lost something</a>
          <a class="btn outline" href="dashboard.php?page=report&amp;type=found">I found something</a>
        </div>
      </div>
      <img src="assets/dashboard.svg" alt="" width="460" height="310">
    </section>
    <form action="dashboard.php" class="searchbar home" role="search">
        <input type="hidden" name="page" value="items">
      <input type="search" name="q" aria-label="Search items" placeholder="Search by item or description" maxlength="100">
      <select name="category" aria-label="Category"><option value="">All categories</option>
        <?php foreach (categories() as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
      </select>
      <select name="location" aria-label="Location"><option value="">All locations</option>
        <?php foreach ($pdo->query("SELECT DISTINCT location FROM items WHERE status='open' ORDER BY location") as $row): ?>
          <option><?= e($row['location']) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="date" name="date" max="<?= date('Y-m-d') ?>" aria-label="Date">
      <button class="btn btn-teal">Search</button>
    </form>
    <section>
      <div class="row"><h2>Recent items</h2><a href="dashboard.php?page=items">View all →</a></div>
      <?php if (!$recent): ?>
        <p class="empty">No open reports yet. <a href="dashboard.php?page=report">Report an item</a></p>
      <?php else: ?>
        <div class="grid"><?php foreach ($recent as $it) echo item_card($it); ?></div>
      <?php endif; ?>
    </section>
<?php
    show_footer();
    return;
}

// Create an account
if ($page === 'register') {
    $title = 'Sign up';
    if (is_logged_in()) redirect('dashboard.php');
    $errors = []; $v = ['name' => '', 'email' => '', 'phone' => ''];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $v = ['name' => clean('name'), 'email' => strtolower(clean('email')), 'phone' => clean('phone')];
        $pass = $_POST['password'] ?? ''; $conf = $_POST['confirm'] ?? '';

        if (mb_strlen($v['name']) < 2 || mb_strlen($v['name']) > 80) $errors['name'] = 'Enter your name (2–80 characters).';
        if (strlen($v['email']) > 120 || !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';
        if (!valid_phone($v['phone'])) $errors['phone'] = 'Phone must be 7–20 digits (you may use + and -).';
        if (!valid_password($pass))
            $errors['password'] = 'Use at least 8 characters with a letter and a number (72 bytes maximum).';
        if ($pass !== $conf) $errors['confirm'] = 'Passwords do not match.';

        if (!$errors) {
            try {
                $pdo->prepare('INSERT INTO users (name,email,phone,password_hash) VALUES (?,?,?,?)')
                    ->execute([$v['name'], $v['email'], $v['phone'] ?: null, password_hash($pass, PASSWORD_DEFAULT)]);
                sign_in((int)$pdo->lastInsertId());
                flash('success', 'Welcome! Your account is ready.');
                redirect('dashboard.php');
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? null) != 1062) throw $e;
                $errors['email'] = 'This email is already registered. Try logging in.';
            }
        }
    }
    show_header($title);
?>
    <section class="page narrow">
      <h1>Create your account</h1>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Full name <input name="name" value="<?= e($v['name']) ?>" required minlength="2" maxlength="80"></label><?= err($errors,'name') ?>
        <label>Email <input type="email" name="email" maxlength="120" value="<?= e($v['email']) ?>" required></label><?= err($errors,'email') ?>
        <label>Phone (optional) <input name="phone" value="<?= e($v['phone']) ?>" pattern="\+?[0-9 \-]{7,20}"></label><?= err($errors,'phone') ?>
        <label>Password <input type="password" name="password" required minlength="8" autocomplete="new-password"></label><small>Use at least 8 characters including a letter and a number.</small><?= err($errors,'password') ?>
        <label>Confirm password <input type="password" name="confirm" required></label><?= err($errors,'confirm') ?>
        <button class="btn btn-teal" type="submit">Create account</button>
        <p class="note">Already registered? <a href="login.php">Log in</a></p>
      </form>
    </section>
<?php
    show_footer();
    return;
}

// Browse items and handle AJAX search
if ($page === 'items') {
    $title = 'Browse Items';

    $type = in_array($_GET['type'] ?? '', ['lost', 'found'], true) ? $_GET['type'] : '';
    $q    = trim($_GET['q'] ?? '');
    $cat  = filter_var($_GET['category'] ?? '', FILTER_VALIDATE_INT) ?: 0;
    $loc  = trim($_GET['location'] ?? '');
    $date = trim($_GET['date'] ?? '');

    $json = ($_GET['format'] ?? '') === 'json';
    if ($json) header('Content-Type: application/json; charset=utf-8');
    if (mb_strlen($q) > 100 || mb_strlen($loc) > 100 || ($date !== '' && !valid_date($date))
        || (($_GET['category'] ?? '') !== '' && $cat < 1) || ($type === '' && ($_GET['type'] ?? '') !== '')) {
        http_response_code(422);
        exit($json ? json_encode(['error' => 'Invalid search filters.']) : 'Invalid search filters.');
    }

    $where = ["i.status='open'"]; $args = [];
    if ($type)  { $where[] = 'i.type=?'; $args[] = $type; }
    if ($q !== '') { $where[] = '(i.title LIKE ? OR i.description LIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; }
    if ($cat)   { $where[] = 'i.category_id=?'; $args[] = $cat; }
    if ($loc !== '') { $where[] = 'i.location=?'; $args[] = $loc; }
    if ($date !== '') { $where[] = 'i.item_date=?'; $args[] = $date; }

    $sql = 'SELECT i.id, i.type, i.title, i.location, i.item_date, i.image, c.name AS category FROM items i JOIN categories c ON c.id=i.category_id
            WHERE ' . implode(' AND ', $where) . ' ORDER BY i.item_date DESC, i.id DESC LIMIT 60';
    $st = $pdo->prepare($sql); $st->execute($args);
    $items = $st->fetchAll();
    if ($json) {
        foreach ($items as $index => $item) {
            $items[$index]['icon'] = category_icon($item['category']);
        }
        echo json_encode(['count' => count($items), 'items' => $items], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        exit;
    }
    $cats = categories();
    $locs = $pdo->query("SELECT DISTINCT location FROM items WHERE status='open' ORDER BY location")->fetchAll(PDO::FETCH_COLUMN);
    $heading = $type === 'lost' ? 'Lost Items' : ($type === 'found' ? 'Found Items' : 'All Items');
    show_header($title);
?>
    <section class="page">
      <h1><?= $heading ?></h1>
      <form class="searchbar" id="filters" role="search" method="get">
        <input type="hidden" name="page" value="items">
        <select name="type" aria-label="Report type">
          <option value="">Lost &amp; found</option>
          <option value="lost" <?= $type === 'lost' ? 'selected' : '' ?>>Lost</option>
          <option value="found" <?= $type === 'found' ? 'selected' : '' ?>>Found</option>
        </select>
        <input type="search" aria-label="Search" name="q" value="<?= e($q) ?>" placeholder="Search..." maxlength="100">
        <select aria-label="Category" name="category"><option value="">Category</option>
          <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <select aria-label="Location" name="location"><option value="">Location</option>
          <?php foreach ($locs as $l): ?><option <?= $loc === $l ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
        <input type="date" aria-label="Date" name="date" value="<?= e($date) ?>" max="<?= date('Y-m-d') ?>">
        <button class="btn btn-teal" type="submit">Search</button>
      </form>

      <p class="muted" role="status" id="count"><?= count($items) === 60 ? 'Showing the latest 60 reports' : count($items) . ' matching ' . (count($items) === 1 ? 'report' : 'reports') ?></p>
      <div id="results" class="grid"><?php foreach ($items as $item) echo item_card($item); ?></div>
      <p id="empty-results" class="empty" <?= $items ? 'hidden' : '' ?>>No matches. Try fewer filters or <a href="dashboard.php?page=report">report an item</a>.</p>
    </section>
<?php
    show_footer();
    return;
}

// Item details
if ($page === 'item') {
    $title = 'Item Details';
    $id = (int)($_GET['id'] ?? 0);
    $st = $pdo->prepare('SELECT i.*, c.name AS category, u.name AS reporter, u.email AS reporter_email
                         FROM items i JOIN categories c ON c.id=i.category_id JOIN users u ON u.id=i.user_id WHERE i.id=?');
    $st->execute([$id]);
    $it = $st->fetch();
    if (!$it) { http_response_code(404); show_header($title); echo '<section class="page"><p class="empty">Item not found. <a href="dashboard.php?page=items">Back to items</a></p></section>'; show_footer(); exit; }
    show_header($title);
?>
    <section class="page detail">
      <a href="dashboard.php?page=items" class="muted">← Back</a>
      <div class="detail-grid">
        <div class="thumb big">
          <?php if ($it['image']): ?><img src="uploads/<?= e($it['image']) ?>" alt="<?= e($it['title']) ?>">
          <?php else: ?><span class="icon"><?= category_icon($it['category']) ?></span><?php endif; ?>
        </div>
        <div>
          <span class="badge <?= e($it['type']) ?>"><?= ucfirst(e($it['type'])) ?></span>
          <?php if ($it['status'] === 'resolved'): ?><span class="badge resolved">Resolved</span><?php endif; ?>
          <h1><?= e($it['title']) ?></h1>
          <dl>
            <dt>Category</dt><dd><?= e($it['category']) ?></dd>
            <dt>Location</dt><dd><?= e($it['location']) ?></dd>
            <dt>Date</dt><dd><?= date('d M Y', strtotime($it['item_date'])) ?></dd>
            <dt>Description</dt><dd><?= nl2br(e($it['description'])) ?></dd>
            <dt>Reported by</dt><dd><?= e($it['reporter']) ?></dd>
          </dl>
          <?php if (is_logged_in()): ?>
            <div class="contact">
              <b>Contact</b><br>
              Email: <a href="mailto:<?= e($it['reporter_email']) ?>"><?= e($it['reporter_email']) ?></a><br>
              <?php if ($it['contact_phone']): ?>Phone: <?= e($it['contact_phone']) ?><?php endif; ?>
            </div>
          <?php else: ?>
            <p class="note"><a href="login.php?next=<?= urlencode('dashboard.php?page=item&id=' . $id) ?>">Log in</a> to see contact details.</p>
          <?php endif; ?>
        </div>
      </div>
    </section>
<?php
    show_footer();
    return;
}

// Report a lost or found item
if ($page === 'report') {
    $title = 'Report an Item';
    require_login($page);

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
        if (!ctype_digit($v['category']) || !in_array((int)$v['category'], array_column($cats, 'id')))   $errors['category'] = 'Select a category.';
        if (mb_strlen($v['location']) < 2 || mb_strlen($v['location']) > 100) $errors['location'] = 'Enter where it was lost or found.';
        if (!valid_date($v['date'])) $errors['date'] = 'Enter a valid date that is not in the future.';
        if (mb_strlen($v['description']) < 10 || mb_strlen($v['description']) > 1000) $errors['description'] = 'Description must be 10–1000 characters.';
        if (!valid_phone($v['phone'])) $errors['phone'] = 'Phone must be 7–20 digits (you may use + and -).';

        // Optional image upload
        $image = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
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

        if (!$errors && $image && !move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/uploads/' . $image)) {
            $errors['image'] = 'Could not save the photo. Check the uploads directory.';
        }
        if (!$errors) {
            $pdo->prepare('INSERT INTO items (user_id,type,title,category_id,location,item_date,description,image,contact_phone)
                           VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$_SESSION['user_id'],$v['type'],$v['title'],(int)$v['category'],$v['location'],$v['date'],
                           $v['description'],$image,$v['phone'] ?: null]);
            flash('success', 'Your ' . $v['type'] . ' item report was posted.');
            redirect('dashboard.php');
        }
    }
    show_header($title);
?>
    <section class="page narrow">
      <h1>Report an item</h1>
      <form method="post" enctype="multipart/form-data" class="form">
        <?= csrf_field() ?>
        <div class="seg">
          <label><input type="radio" name="type" value="lost" <?= $v['type']==='lost'?'checked':'' ?>> I lost something</label>
          <label><input type="radio" name="type" value="found" <?= $v['type']==='found'?'checked':'' ?>> I found something</label>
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
<?php
    show_footer();
    return;
}

// Update profile and password
if ($page === 'profile') {
    $title = 'Profile';
    require_login($page);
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
            if (!valid_password($new))
                $errors['new'] = 'Use at least 8 characters with a letter and a number (72 bytes maximum).';
        }
        if (!$errors) {
            $pdo->prepare('UPDATE users SET name=?, phone=? WHERE id=?')->execute([$name, $phone ?: null, $user['id']]);
            if ($changePass) $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')
                                 ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            flash('success', 'Profile updated.');
            redirect('dashboard.php?page=profile');
        }
    }
    show_header($title);
?>
    <section class="page narrow">
      <h1>Your profile</h1>
      <form method="post" class="form">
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
<?php
    show_footer();
    return;
}

// Personal dashboard and report actions
if ($page === 'dashboard') {
    $title = 'Dashboard';
    require_login($page);
    $uid = $_SESSION['user_id'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $id = filter_var(clean('id'), FILTER_VALIDATE_INT) ?: 0; $action = $_POST['action'] ?? '';
        $s = $pdo->prepare('SELECT image FROM items WHERE id=? AND user_id=?'); $s->execute([$id, $uid]);
        if ($row = $s->fetch()) {                       // ownership check
            if ($action === 'resolve') {
                $pdo->prepare("UPDATE items SET status='resolved' WHERE id=? AND user_id=?")->execute([$id, $uid]);
                flash('success', 'Marked as resolved.');
            } elseif ($action === 'delete') {
                $pdo->prepare('DELETE FROM items WHERE id=? AND user_id=?')->execute([$id, $uid]);
                if ($row['image'] && is_file(__DIR__ . '/uploads/' . $row['image'])) unlink(__DIR__ . '/uploads/' . $row['image']);
                flash('success', 'Report deleted.');
            }
        }
        redirect('dashboard.php');
    }

    $s = $pdo->prepare('SELECT i.*, c.name AS category FROM items i JOIN categories c ON c.id=i.category_id
                        WHERE i.user_id=? ORDER BY i.created_at DESC');
    $s->execute([$uid]);
    $items = $s->fetchAll();
    $open = count(array_filter($items, fn($item) => $item['status'] === 'open'));
    show_header($title);
?>
    <section class="page">
      <div class="row">
        <div><p class="eyebrow">Your dashboard</p><h1>Welcome, <?= e($user['name']) ?></h1></div>
        <a class="btn btn-teal" href="dashboard.php?page=report">+ Report an item</a>
      </div>
      <div class="stats">
        <div>My reports<strong><?= count($items) ?></strong></div>
        <div>Open<strong><?= $open ?></strong></div>
        <div>Resolved<strong><?= count($items) - $open ?></strong></div>
      </div>
      <h2>My reports</h2>
      <?php if (!$items): ?>
        <p class="empty">You haven't reported anything yet. <a href="dashboard.php?page=report">Report an item</a>.</p>
      <?php else: ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Item</th><th>Type</th><th>Location</th><th>Date</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td><a href="dashboard.php?page=item&amp;id=<?= (int)$it['id'] ?>"><?= category_icon($it['category']) ?> <?= e($it['title']) ?></a></td>
            <td><span class="badge <?= e($it['type']) ?>"><?= ucfirst(e($it['type'])) ?></span></td>
            <td><?= e($it['location']) ?></td>
            <td><?= date('d M Y', strtotime($it['item_date'])) ?></td>
            <td><?= ucfirst(e($it['status'])) ?></td>
            <td class="actions">
              <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                <?php if ($it['status'] === 'open'): ?><button class="btn sm btn-green" name="action" value="resolve">Mark resolved</button><?php endif; ?>
                <button class="btn sm btn-red" name="action" value="delete" data-confirm="Delete this report permanently?">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody></table></div>
      <?php endif; ?>
    </section>
<?php
    show_footer();
    return;
}

http_response_code(404);
show_header('Page not found');
?>
<p class="empty">Page not found. <a href="dashboard.php?page=home">Return home</a></p>
<?php show_footer(); ?>
