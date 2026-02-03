<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/auth.php';
require_role('admin');
require_once __DIR__ . '/includes/header.php';

$ordersCount = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$itemsCount = (int) $pdo->query('SELECT COUNT(*) FROM food_items')->fetchColumn();
$dailySales = $pdo->query("SELECT IFNULL(SUM(total_amount), 0) FROM orders WHERE DATE(order_date) = CURDATE()")->fetchColumn();
?>

<div class="row g-3">
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <h5 class="card-title">Total Orders</h5>
        <h3><?= $ordersCount ?></h3>
        <a href="view_orders.php" class="btn btn-link">View orders</a>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <h5 class="card-title">Menu Items</h5>
        <h3><?= $itemsCount ?></h3>
        <a href="manage_menu.php" class="btn btn-link">Manage menu</a>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <h5 class="card-title">Today's Sales</h5>
        <h3>₹<?= number_format($dailySales, 2) ?></h3>
        <a href="reports.php" class="btn btn-link">View reports</a>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
