<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/auth.php';
require_role('admin');
require_once __DIR__ . '/includes/header.php';

$dailySales = $pdo->query("SELECT DATE(order_date) AS order_day, SUM(total_amount) AS total FROM orders GROUP BY DATE(order_date) ORDER BY order_day DESC")->fetchAll(PDO::FETCH_ASSOC);
$popularItems = $pdo->query("SELECT food_items.item_name, SUM(order_items.quantity) AS qty FROM order_items JOIN food_items ON order_items.item_id = food_items.item_id GROUP BY order_items.item_id ORDER BY qty DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
?>

<h2 class="mb-3">Sales Reports</h2>
<div class="row g-3">
  <div class="col-md-6">
    <div class="card shadow-sm">
      <div class="card-body">
        <h5>Daily Sales</h5>
        <ul class="list-group">
          <?php foreach ($dailySales as $row): ?>
            <li class="list-group-item d-flex justify-content-between">
              <span><?= htmlspecialchars($row['order_day']) ?></span>
              <span>₹<?= number_format($row['total'], 2) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card shadow-sm">
      <div class="card-body">
        <h5>Popular Items</h5>
        <ul class="list-group">
          <?php foreach ($popularItems as $row): ?>
            <li class="list-group-item d-flex justify-content-between">
              <span><?= htmlspecialchars($row['item_name']) ?></span>
              <span><?= (int) $row['qty'] ?> orders</span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
