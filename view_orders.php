<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/auth.php';
require_role('admin');
require_once __DIR__ . '/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $status = $_POST['order_status'] ?? 'Pending';
    $stmt = $pdo->prepare('UPDATE orders SET order_status = ? WHERE order_id = ?');
    $stmt->execute([$status, $orderId]);
}

$orders = $pdo->query('SELECT orders.*, users.name FROM orders JOIN users ON orders.user_id = users.user_id ORDER BY orders.order_date DESC')->fetchAll(PDO::FETCH_ASSOC);
?>

<h2 class="mb-3">Orders</h2>
<div class="table-responsive">
  <table class="table table-striped align-middle">
    <thead>
      <tr>
        <th>Order #</th>
        <th>Customer</th>
        <th>Date</th>
        <th>Total</th>
        <th>Status</th>
        <th>Update</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($orders as $order): ?>
        <tr>
          <td><?= $order['order_id'] ?></td>
          <td><?= htmlspecialchars($order['name']) ?></td>
          <td><?= htmlspecialchars($order['order_date']) ?></td>
          <td>₹<?= number_format($order['total_amount'], 2) ?></td>
          <td><?= htmlspecialchars($order['order_status']) ?></td>
          <td>
            <form method="post" class="d-flex gap-2">
              <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
              <select name="order_status" class="form-select">
                <?php foreach (['Pending', 'Preparing', 'Ready', 'Completed'] as $status): ?>
                  <option value="<?= $status ?>" <?= $order['order_status'] === $status ? 'selected' : '' ?>><?= $status ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-sm btn-primary" name="update_status">Save</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
