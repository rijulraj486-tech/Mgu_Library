<?php
// admin/edit_gallery_image.php
$page_title = 'Edit Gallery Image';
include 'partials/header.php';

// Validate ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    admin_redirect('manage_albums.php#gallery-images');
}

$id = $_GET['id'];

// Fetch albums for dropdown
$albums = $pdo->query('SELECT * FROM gallery_albums ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);

// Fetch the image details
$stmt = $pdo->prepare('SELECT * FROM gallery WHERE id = ?');
$stmt->execute([$id]);
$image = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$image) {
    echo "<div class='alert alert-danger'>Image not found.</div>";
    include 'partials/footer.php';
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $album_id = $_POST['album_id'];
    $caption = $_POST['caption'];
    $image_path = $image['image_path'];

    // Handle new image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $filename = mgu_upload_image_file($_FILES['image'], '../img/gallery/');
        if ($filename !== false && $filename !== '') {
            if (!empty($image['image_path']) && file_exists("../" . $image['image_path'])) {
                unlink("../" . $image['image_path']);
            }
            $image_path = 'img/gallery/' . $filename;
        }
    }

    // Update query
    $update = $pdo->prepare('UPDATE gallery SET album_id = ?, caption = ?, image_path = ? WHERE id = ?');
    $update->execute([$album_id, $caption, $image_path, $id]);

    admin_redirect('manage_albums.php?status=image_updated#gallery-images');
}
?>

<h1 class="mt-4">Edit Gallery Image</h1><hr>

<div class="card card-body">
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="form-group">
            <label>Album</label>
            <select name="album_id" class="form-control" required>
                <?php foreach ($albums as $album): ?>
                    <option value="<?php echo $album['id']; ?>" <?php if ($album['id'] == $image['album_id']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($album['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Caption</label>
            <input type="text" name="caption" class="form-control" value="<?php echo htmlspecialchars($image['caption']); ?>">
        </div>

        <div class="form-group">
            <label>Current Image</label><br>
            <img src="../<?php echo htmlspecialchars($image['image_path']); ?>" width="200" class="mb-3" style="border-radius:5px;">
            <input type="file" name="image" class="form-control-file" accept="image/*">
            <small class="form-text text-muted">Only add images up to 500 KB in size.</small>
        </div>

        <button type="submit" class="btn btn-success">Update Image</button>
        <a href="manage_albums.php#gallery-images" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php include 'partials/footer.php'; ?>
