<?php
// admin/edit_services.php
$page_title = 'Edit Service';
include 'partials/header.php';

if (!isset($_GET['id'])) {
    admin_redirect('manage_services.php');
}

$id = $_GET['id'];

// Fetch service details
$stmt = $pdo->prepare('SELECT * FROM services WHERE id = ?');
$stmt->execute([$id]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    echo "<p>Service not found.</p>";
    include 'partials/footer.php';
    exit;
}

// Handle update form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $image_path = $service['image']; // Keep old image if not updated

    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $target_dir = "../img/services/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

        $image_name = uniqid() . '_' . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $image_name;
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image_path = "img/services/" . $image_name;
        }
    }

    $stmt = $pdo->prepare('UPDATE services SET title=?, description=?, image=?, icon=?, link_text=?, link_url=?, display_order=? WHERE id=?');
    $stmt->execute([
        $_POST['title'], 
        $_POST['description'], 
        $image_path, 
        $_POST['icon'], 
        $_POST['link_text'], 
        $_POST['link_url'], 
        $_POST['display_order'], 
        $id
    ]);

    admin_redirect('manage_services.php?status=updated');
}
?>

<h1 class="mt-4">Edit Service</h1>
<hr>

<form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
    <div class="form-group"><label>Title</label><input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($service['title']); ?>" required></div>
    <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="4" required><?php echo htmlspecialchars($service['description']); ?></textarea></div>
    <div class="form-group"><label>Icon Name</label><input type="text" name="icon" class="form-control" value="<?php echo htmlspecialchars($service['icon']); ?>" required></div>
    <div class="form-group"><label>Link Text</label><input type="text" name="link_text" class="form-control" value="<?php echo htmlspecialchars($service['link_text']); ?>" required></div>
    <div class="form-group"><label>Link URL</label><input type="url" name="link_url" class="form-control" value="<?php echo htmlspecialchars($service['link_url']); ?>" required></div>
    <div class="form-group"><label>Display Order</label><input type="number" name="display_order" class="form-control" value="<?php echo htmlspecialchars($service['display_order']); ?>" required></div>
    <div class="form-group">
        <label>Current Image</label><br>
        <img src="../<?php echo htmlspecialchars($service['image']); ?>" width="150"><br><br>
        <label>Change Image (optional)</label>
        <input type="file" name="image" class="form-control-file" accept="image/*">
    </div>
    <button type="submit" class="btn btn-primary">Update Service</button>
    <a href="manage_services.php" class="btn btn-secondary">Cancel</a>
</form>

<?php include 'partials/footer.php'; ?>
