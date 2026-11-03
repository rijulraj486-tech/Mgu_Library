<?php
// admin/edit_resources.php
$page_title = 'Edit Resource';
include 'partials/header.php';

if (!isset($_GET['id'])) {
    admin_redirect('manage_resources.php');
}

$id = $_GET['id'];

// Fetch resource details
$stmt = $pdo->prepare('SELECT * FROM resources WHERE id = ?');
$stmt->execute([$id]);
$resource = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$resource) {
    echo "<p>Resource not found.</p>";
    include 'partials/footer.php';
    exit;
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $stmt = $pdo->prepare('UPDATE resources SET title=?, description=?, link_url=?, link_text=?, category=?, icon=?, display_order=? WHERE id=?');
    $stmt->execute([
        $_POST['title'],
        $_POST['description'],
        $_POST['link_url'],
        $_POST['link_text'],
        $_POST['category'],
        $_POST['icon'],
        $_POST['display_order'],
        $id
    ]);

    admin_redirect('manage_resources.php?status=updated');
}
?>

<h1 class="mt-4">Edit Resource</h1>
<hr>

<div class="card card-body shadow-sm p-4">
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="form-group mb-3">
            <label><strong>Title</strong></label>
            <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($resource['title']); ?>" required>
        </div>

        <div class="form-group mb-3">
            <label><strong>Description</strong></label>
            <textarea name="description" class="form-control" rows="3" required><?php echo htmlspecialchars($resource['description']); ?></textarea>
        </div>

        <div class="form-group mb-3">
            <label><strong>Category</strong></label>
            <input type="text" name="category" class="form-control" value="<?php echo htmlspecialchars($resource['category'] ?? 'E-Resources'); ?>" required>
        </div>

        <div class="form-group mb-3">
            <label><strong>Icon Name (Material Icons)</strong></label>
            <input type="text" name="icon" class="form-control" value="<?php echo htmlspecialchars($resource['icon']); ?>" required>
            <small class="text-muted">Example: menu_book, link, library_books</small>
        </div>

        <div class="form-group mb-3">
            <label><strong>Link URL</strong></label>
            <input type="url" name="link_url" class="form-control" value="<?php echo htmlspecialchars($resource['link_url']); ?>" required>
        </div>

        <div class="form-group mb-3">
            <label><strong>Link Button Text</strong></label>
            <input type="text" name="link_text" class="form-control" value="<?php echo htmlspecialchars($resource['link_text'] ?? 'Open Resource'); ?>" required>
        </div>

        <div class="form-group mb-3">
            <label><strong>Display Order</strong></label>
            <input type="number" name="display_order" class="form-control" value="<?php echo htmlspecialchars($resource['display_order']); ?>" required>
        </div>

        <div class="d-flex justify-content-between">
            <button type="submit" class="btn btn-primary">Update Resource</button>
            <a href="manage_resources.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php include 'partials/footer.php'; ?>
