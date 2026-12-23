<?php
$title = 'Browse Items';
require 'includes/header.php';

$type = in_array($_GET['type'] ?? '', ['lost', 'found'], true) ? $_GET['type'] : '';
$q    = trim($_GET['q'] ?? '');
$cat  = (int)($_GET['category'] ?? 0);
$loc  = trim($_GET['location'] ?? '');
$date = trim($_GET['date'] ?? '');

$where = ["i.status='open'"]; $args = [];
if ($type)  { $where[] = 'i.type=?'; $args[] = $type; }
if ($q !== '') { $where[] = '(i.title LIKE ? OR i.description LIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; }
if ($cat)   { $where[] = 'i.category_id=?'; $args[] = $cat; }
if ($loc !== '') { $where[] = 'i.location=?'; $args[] = $loc; }
if ($date !== '' && valid_date($date)) { $where[] = 'i.item_date=?'; $args[] = $date; }

$sql = 'SELECT i.*, c.name AS category FROM items i JOIN categories c ON c.id=i.category_id
        WHERE ' . implode(' AND ', $where) . ' ORDER BY i.item_date DESC, i.id DESC LIMIT 60';
$st = $pdo->prepare($sql); $st->execute($args);
$items = $st->fetchAll();
$cats = categories();
$locs = $pdo->query('SELECT DISTINCT location FROM items ORDER BY location')->fetchAll(PDO::FETCH_COLUMN);
$heading = $type === 'lost' ? 'Lost Items' : ($type === 'found' ? 'Found Items' : 'All Items');
?>
<section class="page">
  <h1><?= $heading ?></h1>
  <form class="searchbar flat" method="get">
    <?php if ($type): ?><input type="hidden" name="type" value="<?= e($type) ?>"><?php endif; ?>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search..." maxlength="100">
    <select name="category"><option value="">Category</option>
      <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select>
    <select name="location"><option value="">Location</option>
      <?php foreach ($locs as $l): ?><option <?= $loc === $l ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select>
    <input type="date" name="date" value="<?= e($date) ?>" max="<?= date('Y-m-d') ?>">
    <button class="btn btn-teal" type="submit">Search</button>
  </form>

  <?php if (!$items): ?>
    <p class="empty">No items match your search. Try fewer filters or <a href="report.php">report an item</a>.</p>
  <?php else: ?>
    <div class="grid"><?php foreach ($items as $it) echo item_card($it); ?></div>
  <?php endif; ?>
</section>
<?php require 'includes/footer.php'; ?>
