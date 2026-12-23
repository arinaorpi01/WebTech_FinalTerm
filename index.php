<?php
$title = 'Campus Lost & Found Hub';
require 'includes/header.php';

$recent = $pdo->query(
  "SELECT i.*, c.name AS category FROM items i
   JOIN categories c ON c.id=i.category_id
   WHERE i.status='open' ORDER BY i.created_at DESC LIMIT 4"
)->fetchAll();
$cats = categories();
$locs = $pdo->query('SELECT DISTINCT location FROM items ORDER BY location')->fetchAll(PDO::FETCH_COLUMN);
?>
<section class="hero">
  <h1>Lost Something? Find It Here.</h1>
  <p>Report lost or found items and help return belongings to their owners.</p>
  <div class="hero-actions">
    <a class="btn btn-red" href="report.php?type=lost">🔴 Report Lost Item</a>
    <a class="btn btn-green" href="report.php?type=found">🟢 Report Found Item</a>
  </div>

  <form class="searchbar" action="items.php" method="get" id="searchForm">
    <input type="search" name="q" placeholder="🔍 Search for lost or found items..." maxlength="100">
    <select name="category"><option value="">Category</option>
      <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
    </select>
    <select name="location"><option value="">Location</option>
      <?php foreach ($locs as $l): ?><option><?= e($l) ?></option><?php endforeach; ?>
    </select>
    <input type="date" name="date" max="<?= date('Y-m-d') ?>" title="Date">
    <button class="btn btn-teal" type="submit">Search</button>
  </form>
</section>

<section class="recent">
  <h2>Recent Items</h2>
  <?php if (!$recent): ?>
    <p class="empty">No items reported yet. Be the first to <a href="report.php">report one</a>.</p>
  <?php else: ?>
    <div class="grid"><?php foreach ($recent as $it) echo item_card($it); ?></div>
  <?php endif; ?>
</section>
<?php require 'includes/footer.php'; ?>
