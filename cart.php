<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/auth.php';
require_role('customer');
require_once __DIR__ . '/includes/header.php';

$cart = $_SESSION['cart'] ?? [];
$items = [];
$total = 0;

if ($cart) {
    $placeholders = implode(',', array_fill(0, count($cart), '?'));
    $stmt = $pdo->prepare("SELECT * FROM food_items WHERE item_id IN ($placeholders)");
    $stmt->execute(array_keys($cart));
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order']) && $cart) {
    $paymentMode = $_POST['payment_mode'] ?? 'Cash';
    foreach ($items as $item) {
        $total += $item['price'] * $cart[$item['item_id']];
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare('INSERT INTO orders (user_id, total_amount, order_status) VALUES (?, ?, ?)');
    $stmt->execute([$_SESSION['user_id'], $total, 'Pending']);
    $orderId = (int) $pdo->lastInsertId();

    $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, item_id, quantity, price) VALUES (?, ?, ?, ?)');
    foreach ($items as $item) {
        $quantity = $cart[$item['item_id']];
        $itemStmt->execute([$orderId, $item['item_id'], $quantity, $item['price']]);
    }

    $pdo->commit();
    $_SESSION['cart'] = [];
    header('Location: my_orders.php?placed=1');
    exit();
}
?>

<h2 class="mb-3">Your Cart</h2>
<?php if (!$cart): ?>
  <div class="alert alert-info">Your cart is empty. <a href="menu.php">Browse the menu</a>.</div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table table-striped">
      <thead>
        <tr>
          <th>Item</th>
          <th>Quantity</th>
          <th>Price</th>
          <th>Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <?php $subtotal = $item['price'] * $cart[$item['item_id']]; ?>
          <?php $total += $subtotal; ?>
          <tr>
            <td><?= htmlspecialchars($item['item_name']) ?></td>
            <td><?= $cart[$item['item_id']] ?></td>
            <td>₹<?= number_format($item['price'], 2) ?></td>
            <td>₹<?= number_format($subtotal, 2) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">
      <h5>Total: ₹<?= number_format($total, 2) ?></h5>
      <form method="post" class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Payment Mode</label>
          <select name="payment_mode" class="form-select">
            <option value="Cash">Cash</option>
            <option value="UPI">UPI</option>
          </select>
        </div>
        <div class="col-md-8 d-flex align-items-end">
          <button class="btn btn-success" name="place_order">Place Order</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
