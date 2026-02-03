<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/auth.php';
require_role('admin');
require_once __DIR__ . '/includes/header.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_item'])) {
        $name = trim($_POST['item_name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $availability = isset($_POST['availability']) ? 1 : 0;
        if ($name && $category && $price > 0) {
            $stmt = $pdo->prepare('INSERT INTO food_items (item_name, category, price, availability) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $category, $price, $availability]);
            $message = 'Item added successfully.';
        }
    }

    if (isset($_POST['update_item'])) {
        $itemId = (int) ($_POST['item_id'] ?? 0);
        $availability = isset($_POST['availability']) ? 1 : 0;
        $price = (float) ($_POST['price'] ?? 0);
        $stmt = $pdo->prepare('UPDATE food_items SET price = ?, availability = ? WHERE item_id = ?');
        $stmt->execute([$price, $availability, $itemId]);
        $message = 'Item updated.';
    }

    if (isset($_POST['delete_item'])) {
        $itemId = (int) ($_POST['item_id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM food_items WHERE item_id = ?');
        $stmt->execute([$itemId]);
        $message = 'Item deleted.';
    }
}

$items = $pdo->query('SELECT * FROM food_items ORDER BY item_name')->fetchAll(PDO::FETCH_ASSOC);
?>

<h2 class="mb-3">Manage Menu</h2>
<?php if ($message): ?>
  <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
  <div class="card-body">
    <h5>Add New Item</h5>
    <form method="post" class="row g-3">
      <div class="col-md-4">
        <label class="form-label">Item Name</label>
        <input type="text" name="item_name" class="form-control" required>
      </div>
      <div class="col-md-3">
        <label class="form-label">Category</label>
        <input type="text" name="category" class="form-control" required>
      </div>
      <div class="col-md-3">
        <label class="form-label">Price</label>
        <input type="number" step="0.01" name="price" class="form-control" required>
      </div>
      <div class="col-md-2 d-flex align-items-end">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="availability" id="availability" checked>
          <label class="form-check-label" for="availability">Available</label>
        </div>
      </div>
      <div class="col-12">
        <button class="btn btn-primary" name="add_item">Add Item</button>
      </div>
    </form>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body">
    <h5 class="mb-3">Current Items</h5>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th>Item</th>
            <th>Category</th>
            <th>Price</th>
            <th>Available</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td><?= htmlspecialchars($item['item_name']) ?></td>
            <td><?= htmlspecialchars($item['category']) ?></td>
            <td>₹<?= number_format($item['price'], 2) ?></td>
            <td><?= $item['availability'] ? 'Yes' : 'No' ?></td>
            <td>
              <form method="post" class="d-flex gap-2">
                <input type="hidden" name="item_id" value="<?= $item['item_id'] ?>">
                <input type="number" step="0.01" name="price" class="form-control" value="<?= htmlspecialchars($item['price']) ?>" required>
                <div class="form-check mt-2">
                  <input class="form-check-input" type="checkbox" name="availability" <?= $item['availability'] ? 'checked' : '' ?>>
                </div>
                <button class="btn btn-sm btn-outline-primary" name="update_item">Update</button>
                <button class="btn btn-sm btn-outline-danger" name="delete_item">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
