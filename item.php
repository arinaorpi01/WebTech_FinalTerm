<?php
$title = 'Item Details';
require 'includes/header.php';
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT i.*, c.name AS category, u.name AS reporter, u.email AS reporter_email
                     FROM items i JOIN categories c ON c.id=i.category_id JOIN users u ON u.id=i.user_id WHERE i.id=?');
$st->execute([$id]);
$it = $st->fetch();
if (!$it) { echo '<section class="page"><p class="empty">Item not found. <a href="items.php">Back to items</a></p></section>'; require 'includes/footer.php'; exit; }
?>
<section class="page detail">
  <a href="javascript:history.back()" class="muted">← Back</a>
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
        <p class="note"><a href="login.php?next=<?= urlencode('item.php?id=' . $id) ?>">Log in</a> to see contact details.</p>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
