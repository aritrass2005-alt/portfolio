<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/auth.php';
require_role('customer');
require_once __DIR__ . '/includes/header.php';

$placed = isset($_GET['placed']);
$stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC');
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h2 class="mb-3">My Orders</h2>
<?php if ($placed): ?>
  <div class="alert alert-success">Order placed successfully! Track it below.</div>
<?php endif; ?>
<div class="table-responsive">
  <table class="table table-striped align-middle">
    <thead>
      <tr>
        <th>Order #</th>
        <th>Date</th>
        <th>Total</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($orders as $order): ?>
        <tr>
          <td><?= $order['order_id'] ?></td>
          <td><?= htmlspecialchars($order['order_date']) ?></td>
          <td>₹<?= number_format($order['total_amount'], 2) ?></td>
          <td><?= htmlspecialchars($order['order_status']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
