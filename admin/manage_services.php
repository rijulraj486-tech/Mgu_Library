<?php
// admin/manage_services.php
$page_title = 'Manage Services';
include 'partials/header.php';

// Handle deleting a service (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    require_csrf();
    $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([$_POST['delete']]);
    admin_redirect('manage_services.php?status=deleted');
}

// Handle adding a new service
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_service'])) {
    require_csrf();
    // Handle image upload
    $image_path = 'img/b1.jpg'; // Default image
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $target_dir = "../img/services/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $image_name = uniqid() . '_' . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $image_name;
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image_path = "img/services/" . $image_name;
        }
    }

    $stmt = $pdo->prepare('INSERT INTO services (title, description, image, icon, link_text, link_url, display_order) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$_POST['title'], $_POST['description'], $image_path, $_POST['icon'], $_POST['link_text'], $_POST['link_url'], $_POST['display_order']]);
    admin_redirect('manage_services.php?status=added');
}

$services = $pdo->query('SELECT * FROM services ORDER BY display_order ASC')->fetchAll(PDO::FETCH_ASSOC);
?>

<h1 class="mt-4">Manage Library Services</h1>
<p>Add, edit, or remove the services listed on your homepage.</p>
<hr>

<div class="card card-body mb-4">
    <h4>Add New Service</h4>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="form-group"><label>Title</label><input type="text" name="title" class="form-control" required></div>
        <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="3" required></textarea></div>
        <div class="form-group"><label>Icon Name (Material Icons)</label><input type="text" name="icon" class="form-control" placeholder="e.g., autorenew" required></div>
        <div class="form-group"><label>Link Text</label><input type="text" name="link_text" class="form-control" placeholder="e.g., Learn more" required></div>
        <div class="form-group"><label>Link URL</label><input type="url" name="link_url" class="form-control" value="#" required></div>
        <div class="form-group"><label>Display Order</label><input type="number" name="display_order" class="form-control" value="0" required></div>
        <div class="form-group"><label>Background Image</label><input type="file" name="image" class="form-control-file" accept="image/*"></div>
        <button type="submit" name="add_service" class="btn btn-success">Add Service</button>
    </form>
</div>

<h4>Existing Services</h4>
<table class="table table-bordered table-striped">
    <thead class="thead-dark"><tr><th>Image</th><th>Icon</th><th>Title</th><th>Actions</th></tr></thead>
    <tbody>
        <?php foreach ($services as $service): ?>
        <tr>
            <td><img src="../<?php echo htmlspecialchars($service['image']); ?>" width="100"></td>
            <td><span class="material-icons-outlined"><?php echo htmlspecialchars($service['icon']); ?></span></td>
            <td><?php echo htmlspecialchars($service['title']); ?></td>
             <td>
                <a href="edit_services.php?id=<?php echo $service['id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Are you sure?');">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <button type="submit" name="delete" value="<?php echo $service['id']; ?>" class="btn btn-danger btn-sm">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include 'partials/footer.php'; ?>
