<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/auth.php';
require_role('customer');
require_once __DIR__ . '/includes/header.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $itemId = (int) ($_POST['item_id'] ?? 0);
    $quantity = max(1, (int) ($_POST['quantity'] ?? 1));

    if (!isset($_SESSION['cart'][$itemId])) {
        $_SESSION['cart'][$itemId] = 0;
    }
    $_SESSION['cart'][$itemId] += $quantity;
}

$items = $pdo->query('SELECT * FROM food_items WHERE availability = 1 ORDER BY category, item_name')->fetchAll(PDO::FETCH_ASSOC);
?>

<h2 class="mb-3">Menu</h2>
<a class="btn btn-outline-primary mb-3" href="cart.php">View Cart (<?= array_sum($_SESSION['cart']) ?>)</a>
<div class="row g-3">
  <?php foreach ($items as $item): ?>
    <div class="col-md-4">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <h5 class="card-title"><?= htmlspecialchars($item['item_name']) ?></h5>
          <p class="text-muted mb-1"><?= htmlspecialchars($item['category']) ?></p>
          <p class="fw-bold">₹<?= number_format($item['price'], 2) ?></p>
          <form method="post" class="d-flex gap-2">
            <input type="hidden" name="item_id" value="<?= $item['item_id'] ?>">
            <input type="number" name="quantity" min="1" class="form-control" value="1">
            <button class="btn btn-primary" name="add_to_cart">Add</button>
          </form>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
