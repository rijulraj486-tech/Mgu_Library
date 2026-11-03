<?php
// admin/manage_albums.php
$page_title = 'Manage Gallery Albums & Images';
include 'partials/header.php';

function gallery_upload_images($field_name)
{
    $uploaded_files = [];

    if (!isset($_FILES[$field_name])) {
        return $uploaded_files;
    }

    $target_dir = "../img/gallery/";

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    foreach ($_FILES[$field_name]['tmp_name'] as $key => $tmp_name) {

        if ($_FILES[$field_name]['error'][$key] !== UPLOAD_ERR_OK) {
            continue;
        }

        $file_name = uniqid() . '_' . basename($_FILES[$field_name]['name'][$key]);

        $target_file = $target_dir . $file_name;

        if (move_uploaded_file($tmp_name, $target_file)) {
            $uploaded_files[] = "img/gallery/" . $file_name;
        }
    }

    return $uploaded_files;
}

function gallery_upload_single_image($field_name)
{
    if (!isset($_FILES[$field_name]) || $_FILES[$field_name]['error'] !== UPLOAD_ERR_OK) {
        return '';
    }

    $target_dir = "../img/gallery/";

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file_name = uniqid() . '_' . basename($_FILES[$field_name]['name']);

    $target_file = $target_dir . $file_name;

    if (move_uploaded_file($_FILES[$field_name]['tmp_name'], $target_file)) {
        return "img/gallery/" . $file_name;
    }

    return '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    if (isset($_POST['add_album'])) {
        $image_path = gallery_upload_single_image('cover_image');
        $stmt = $pdo->prepare('INSERT INTO gallery_albums (name, description, cover_image) VALUES (?, ?, ?)');
        $stmt->execute([$_POST['name'], $_POST['description'], $image_path]);
        admin_redirect('manage_albums.php?status=album_added#albums');
    }

    if (isset($_POST['delete_album'])) {
        // Existing behavior preserved: this deletes only the album record, not images inside it.
        $pdo->prepare('DELETE FROM gallery_albums WHERE id = ?')->execute([$_POST['delete_album']]);
        admin_redirect('manage_albums.php?status=album_deleted#albums');
    }

    if (isset($_POST['add_image'])) {
        $album_id = (int) ($_POST['album_id'] ?? 0);
        $caption = trim($_POST['caption'] ?? '');
        $uploaded_files = gallery_upload_images('image');

        if ($album_id > 0 && !empty($uploaded_files)) {
            $stmt = $pdo->prepare('INSERT INTO gallery (album_id, image_path, caption) VALUES (?, ?, ?)');
            foreach ($uploaded_files as $image_path) {
                $stmt->execute([$album_id, $image_path, $caption]);
            }
            admin_redirect('manage_albums.php?status=image_added#gallery-images');
        }

        admin_redirect('manage_albums.php#gallery-images');
    }

    if (isset($_POST['delete_image'])) {
    $stmt = $pdo->prepare('SELECT image_path FROM gallery WHERE id = ?');
    $stmt->execute([$_POST['delete_image']]);
    $image = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($image && !empty($image['image_path']) && file_exists("../" . $image['image_path'])) {
        unlink("../" . $image['image_path']);
    }

    $pdo->prepare('DELETE FROM gallery WHERE id = ?')->execute([$_POST['delete_image']]);

    admin_redirect('manage_albums.php?status=image_deleted#gallery-images');
}
}

$albums = $pdo->query('SELECT * FROM gallery_albums ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
$images = $pdo->query('SELECT g.*, a.name as album_name FROM gallery g LEFT JOIN gallery_albums a ON g.album_id = a.id ORDER BY g.uploaded_at DESC')->fetchAll(PDO::FETCH_ASSOC);

$status_messages = [
    'album_added' => ['class' => 'success', 'text' => 'Album created successfully.'],
    'album_deleted' => ['class' => 'success', 'text' => 'Album deleted successfully.'],
    'updated' => ['class' => 'success', 'text' => 'Album updated successfully.'],
    'image_added' => [
    'class' => 'success',
    'text' => 'Images uploaded successfully.'
],
    'image_deleted' => ['class' => 'success', 'text' => 'Image deleted successfully.'],
    'image_updated' => ['class' => 'success', 'text' => 'Image updated successfully.'],
];
$status = $_GET['status'] ?? '';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between mt-4 mb-3">
    <div>
        <h1 class="mb-1">Manage Gallery</h1>
        <p class="text-muted mb-0">Create albums, upload images, and manage existing gallery content from one page.</p>
    </div>
    <div class="btn-group mt-3 mt-md-0" role="group" aria-label="Gallery shortcuts">
        <a href="#albums" class="btn btn-outline-primary"><i class="fas fa-folder mr-1"></i> Albums</a>
        <a href="#gallery-images" class="btn btn-outline-primary"><i class="fas fa-images mr-1"></i> Images</a>
    </div>
</div>

<?php if (isset($status_messages[$status])): ?>
    <div class="alert alert-<?php echo htmlspecialchars($status_messages[$status]['class']); ?> alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($status_messages[$status]['text']); ?>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
<?php endif; ?>

<div class="row" id="albums">
    <div class="col-lg-4 mb-4">
        <div class="card card-body h-100">
            <h4>Create New Album</h4>
            <p class="text-muted">Add a gallery folder with its cover image.</p>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="form-group">
                    <label>Album Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Cover Image</label>
                    <input type="file" name="cover_image" class="form-control-file" accept="image/*" required>
                    <small class="form-text text-muted">Only add images up to 2 MB in size.</small>
                </div>
                <button type="submit" name="add_album" class="btn btn-success">
                    <i class="fas fa-plus mr-1"></i> Create Album
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-8 mb-4">
        <div class="card card-body h-100">
            <h4>Existing Albums</h4>
            <div class="table-responsive">
                <table class="table table-bordered table-striped mb-0">
                    <thead class="thead-dark">
                        <tr>
                            <th>Cover</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($albums)): ?>
                            <?php foreach ($albums as $album): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($album['cover_image'])): ?>
                                            <img src="../<?php echo htmlspecialchars($album['cover_image']); ?>" class="gallery-admin-album-cover" alt="<?php echo htmlspecialchars($album['name']); ?>">
                                        <?php else: ?>
                                            <span class="text-muted">No cover</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($album['name']); ?></td>
                                    <td><?php echo htmlspecialchars($album['description']); ?></td>
                                    <td>
                                        <a href="edit_album.php?id=<?php echo (int) $album['id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                                        <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this album?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <button type="submit" name="delete_album" value="<?php echo (int) $album['id']; ?>" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted">No albums created yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<hr class="my-4">

<div id="gallery-images" class="gallery-admin-page-section">
    <div class="gallery-section-heading">
        <h4 class="mb-1">Gallery Images</h4>
        <p class="text-muted mb-0">Upload new photos and manage images already in your albums.</p>
    </div>

    <div class="row mb-4">
        <div class="col-lg-4 mb-4 mb-lg-0">
            <div class="card card-body gallery-upload-card">
                <h4>Upload New Images</h4>
                <p class="text-muted">Add images directly into an existing album.</p>
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="form-group">
                        <label>Album</label>
                        <select name="album_id" class="form-control" required>
                            <option value="">-- Select an Album --</option>
                            <?php foreach ($albums as $album): ?>
                                <option value="<?php echo (int) $album['id']; ?>"><?php echo htmlspecialchars($album['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Caption (Optional)</label>
                        <input type="text" name="caption" class="form-control">
                    </div>
                    <div class="form-group mb-0">
                        <label>Select Images</label>
                        <input type="file" name="image[]" class="form-control-file" accept="image/*" multiple required>
                        <small class="form-text text-muted">You can select multiple images at once. Only add images up to 2 MB in size each.</small>
                    </div>
                    <button type="submit" name="add_image" class="btn btn-success mt-3" <?php echo empty($albums) ? 'disabled' : ''; ?>>
                        <i class="fas fa-upload mr-1"></i> Upload Images
                    </button>
                    <?php if (empty($albums)): ?>
                        <small class="form-text text-muted">Create an album first before uploading images.</small>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="gallery-admin-images-panel h-100">
                <h4>Existing Images <?php if (!empty($images)): ?><span class="text-muted font-weight-normal">(<?php echo count($images); ?>)</span><?php endif; ?></h4>
                <?php if (!empty($images)): ?>
                    <div class="gallery-admin-grid">
                        <?php foreach ($images as $image): ?>
                            <article class="gallery-admin-card">
                                <div class="gallery-admin-card-media">
                                    <img src="../<?php echo htmlspecialchars($image['image_path']); ?>" class="gallery-admin-thumb" alt="<?php echo htmlspecialchars($image['caption'] ?: 'Gallery image'); ?>">
                                </div>
                                <div class="gallery-admin-card-body">
                                    <h6 class="gallery-admin-card-title"><?php echo htmlspecialchars($image['album_name'] ?? 'Uncategorized'); ?></h6>
                                    <p class="gallery-admin-card-caption"><?php echo htmlspecialchars($image['caption']); ?></p>
                                    <div class="gallery-admin-card-actions">
                                        <a href="edit_gallery_image.php?id=<?php echo (int) $image['id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                                        <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this image?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <button type="submit" name="delete_image" value="<?php echo (int) $image['id']; ?>" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">No images uploaded yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?>
