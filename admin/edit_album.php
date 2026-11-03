<?php
// admin/edit_album.php
$page_title = 'Edit Gallery Album';
include 'partials/header.php';

// Validate ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    admin_redirect('manage_albums.php');
}

$id = $_GET['id'];

// Fetch album details
$stmt = $pdo->prepare('SELECT * FROM gallery_albums WHERE id = ?');
$stmt->execute([$id]);
$album = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$album) {
    echo "<div class='alert alert-danger'>Album not found.</div>";
    include 'partials/footer.php';
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = $_POST['name'];
    $description = $_POST['description'];
    $cover_image = $album['cover_image'];

    // Handle cover image upload
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === 0) {
        $target_dir = "../img/gallery/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }

        // Delete old image if exists
        if (!empty($album['cover_image']) && file_exists("../" . $album['cover_image'])) {
            unlink("../" . $album['cover_image']);
        }

        $image_name = uniqid() . '_' . basename($_FILES["cover_image"]["name"]);
        $target_file = $target_dir . $image_name;
        if (move_uploaded_file($_FILES["cover_image"]["tmp_name"], $target_file)) {
            $cover_image = "img/gallery/" . $image_name;
        }
    }

    // Update query
    $update = $pdo->prepare('UPDATE gallery_albums SET name = ?, description = ?, cover_image = ? WHERE id = ?');
    $update->execute([$name, $description, $cover_image, $id]);

    admin_redirect('manage_albums.php?status=updated');
}
?>

<h1 class="mt-4">Edit Album</h1>
<hr>

<div class="card card-body">
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="form-group">
            <label>Album Name</label>
            <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($album['name']); ?>" required>
        </div>

        <div class="form-group">
            <label>Description</label>
            <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($album['description']); ?></textarea>
        </div>

        <div class="form-group">
            <label>Current Cover Image</label><br>
            <img src="../<?php echo htmlspecialchars($album['cover_image']); ?>" width="200" class="mb-2" style="border-radius:6px;">
            <input type="file" name="cover_image" class="form-control-file" accept="image/*">
            <small class="form-text text-muted">Only add images up to 2 MB in size.</small>
        </div>

        <button type="submit" class="btn btn-success">Update Album</button>
        <a href="manage_albums.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php include 'partials/footer.php'; ?>
