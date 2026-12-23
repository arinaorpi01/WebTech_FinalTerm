<?php
$title = 'My Reports';
require 'includes/header.php';
require_login();
$uid = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0); $action = $_POST['action'] ?? '';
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
    redirect('my_reports.php');
}

$s = $pdo->prepare('SELECT i.*, c.name AS category FROM items i JOIN categories c ON c.id=i.category_id
                    WHERE i.user_id=? ORDER BY i.created_at DESC');
$s->execute([$uid]);
$items = $s->fetchAll();
?>
<section class="page">
  <h1>My Reports</h1>
  <?php if (!$items): ?>
    <p class="empty">You haven't reported anything yet. <a href="report.php">Report an item</a>.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Item</th><th>Type</th><th>Location</th><th>Date</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr>
        <td><a href="item.php?id=<?= (int)$it['id'] ?>"><?= category_icon($it['category']) ?> <?= e($it['title']) ?></a></td>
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
<?php require 'includes/footer.php'; ?>
