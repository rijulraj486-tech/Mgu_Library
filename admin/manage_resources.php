<?php
// admin/manage_resources.php
$page_title = 'Manage Resources';
include 'partials/header.php';

// Handle deleting a resource (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    require_csrf();
    $pdo->prepare('DELETE FROM resources WHERE id = ?')->execute([$_POST['delete']]);
    admin_redirect('manage_resources.php?status=deleted');
}

// Handle adding a new resource
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_resource'])) {
    require_csrf();
    $stmt = $pdo->prepare('INSERT INTO resources (title, description, link_url, link_text, category, icon, display_order) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $_POST['title'],
        $_POST['description'],
        $_POST['link_url'],
        $_POST['link_text'],
        $_POST['category'],
        $_POST['icon'],
        $_POST['display_order']
    ]);
    admin_redirect('manage_resources.php?status=added');
}

$resources = $pdo->query('SELECT * FROM resources ORDER BY display_order ASC')->fetchAll(PDO::FETCH_ASSOC);
?>

<h1 class="mt-4">Manage Library Resources</h1>
<p>Add, edit, or remove the items displayed on the Resources page.</p>
<hr>

<div class="card card-body mb-4">
    <h4>Add New Resource</h4>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="form-group"><label>Title</label><input type="text" name="title" class="form-control" required></div>
        <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="2" required></textarea></div>
        <div class="form-group"><label>Category</label><input type="text" name="category" class="form-control" value="E-Resources" required></div>
        <div class="form-group"><label>Icon Name (Material Icons)</label><input type="text" name="icon" class="form-control" placeholder="e.g., menu_book" required></div>
        <div class="form-group"><label>Link URL</label><input type="url" name="link_url" class="form-control" required></div>
        <div class="form-group"><label>Link Button Text</label><input type="text" name="link_text" class="form-control" value="Open Resource" required></div>
        <div class="form-group"><label>Display Order</label><input type="number" name="display_order" class="form-control" value="0" required></div>
        <button type="submit" name="add_resource" class="btn btn-success">Add Resource</button>
    </form>
</div>

<h4>Existing Resources</h4>
<table class="table table-bordered table-striped">
    <thead class="thead-dark"><tr><th>Icon</th><th>Title</th><th>Category</th><th>Link</th><th>Actions</th></tr></thead>
    <tbody>
        <?php foreach ($resources as $resource): ?>
        <tr>
            <td><span class="material-icons-outlined"><?php echo htmlspecialchars($resource['icon']); ?></span></td>
            <td><?php echo htmlspecialchars($resource['title']); ?></td>
            <td><?php echo htmlspecialchars($resource['category'] ?? 'E-Resources'); ?></td>
            <td><a href="<?php echo htmlspecialchars($resource['link_url']); ?>" target="_blank">Link</a></td>
            <td>
                <a href="edit_resources.php?id=<?php echo $resource['id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Are you sure?');">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <button type="submit" name="delete" value="<?php echo $resource['id']; ?>" class="btn btn-danger btn-sm">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include 'partials/footer.php'; ?>
