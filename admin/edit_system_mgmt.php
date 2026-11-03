<?php
// admin/edit_system_mgmt.php
$page_title = 'Edit Supporting System';
include 'partials/header.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("<div class='alert alert-danger'>Invalid system ID.</div>");
}

$id = (int) $_GET['id'];

$stmt = $pdo->prepare('SELECT * FROM systems WHERE id = ?');
$stmt->execute([$id]);
$system = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$system) {
    die("<div class='alert alert-danger'>Supporting system not found.</div>");
}

$form_errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_system'])) {
    require_csrf();

    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $link_url = trim((string) ($_POST['link_url'] ?? ''));
    $display_order = (int) ($_POST['display_order'] ?? 0);
    $show_on_homepage = isset($_POST['show_on_homepage']) ? 1 : 0;
    $image_path = $system['image'];

    if ($title === '') {
        $form_errors[] = 'Title is required.';
    }
    if ($description === '') {
        $form_errors[] = 'Description is required.';
    }
    if (!filter_var($link_url, FILTER_VALIDATE_URL)) {
        $form_errors[] = 'Please enter a valid full URL.';
    }

    if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
        $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

        if (!in_array($extension, $allowed_extensions, true)) {
            $form_errors[] = 'Please upload a JPG, JPEG, PNG, or WEBP image.';
        } elseif (($_FILES['image']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $form_errors[] = 'The image upload failed. Please try again.';
        } else {
            $target_dir = dirname(__DIR__) . '/img/';
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0775, true);
            }

            $image_name = uniqid('system_', true) . '.' . $extension;
            $target_file = $target_dir . $image_name;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                if (!empty($system['image'])) {
                    $old_image = dirname(__DIR__) . '/' . ltrim($system['image'], '/');
                    if (is_file($old_image) && strpos($system['image'], 'img/') === 0) {
                        @unlink($old_image);
                    }
                }
                $image_path = 'img/' . $image_name;
            } else {
                $form_errors[] = 'The new image could not be saved.';
            }
        }
    }

    if (empty($form_errors)) {
        $update_stmt = $pdo->prepare('UPDATE systems SET title = ?, description = ?, link_url = ?, display_order = ?, show_on_homepage = ?, image = ? WHERE id = ?');
        $update_stmt->execute([$title, $description, $link_url, $display_order, $show_on_homepage, $image_path, $id]);
        admin_redirect('manage_systems.php?status=updated');
    }
}
?>

<h1 class="mt-4">Edit Supporting System</h1>
<p>Update the homepage system card details, destination link, and preview image.</p>
<hr>

<?php if (!empty($form_errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0 pl-3">
            <?php foreach ($form_errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <form method="post" enctype="multipart/form-data" class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($_POST['title'] ?? $system['title']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="5" required><?php echo htmlspecialchars($_POST['description'] ?? $system['description']); ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-8">
                        <label>Link URL</label>
                        <input type="url" name="link_url" class="form-control" value="<?php echo htmlspecialchars($_POST['link_url'] ?? $system['link_url']); ?>" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Display Order</label>
                        <input type="number" name="display_order" class="form-control" value="<?php echo htmlspecialchars($_POST['display_order'] ?? $system['display_order']); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="d-block">Homepage Visibility</label>
                    <div class="form-check">
                        <?php $visibility_checked = isset($_POST['update_system']) ? isset($_POST['show_on_homepage']) : !empty($system['show_on_homepage']); ?>
                        <input class="form-check-input" type="checkbox" id="show_on_homepage" name="show_on_homepage" value="1" <?php echo $visibility_checked ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="show_on_homepage">
                            Show this system on homepage
                        </label>
                    </div>
                    <small class="form-text text-muted">Only checked systems can appear on the homepage. The first 4 visible items by display order are shown there.</small>
                </div>

                <div class="form-group">
                    <label>Replace Image</label>
                    <input type="file" name="image" class="form-control-file" accept=".jpg,.jpeg,.png,.webp">
                    <small class="form-text text-muted">Leave this empty if you want to keep the current image.</small>
                </div>

                <button type="submit" name="update_system" class="btn btn-success">Save Changes</button>
                <a href="manage_systems.php" class="btn btn-secondary">Back to Systems</a>
            </div>
        </form>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h5 class="mb-3">Current Preview</h5>
                <?php if (!empty($system['image'])): ?>
                    <img src="../<?php echo htmlspecialchars($system['image']); ?>" alt="<?php echo htmlspecialchars($system['title']); ?>" class="img-fluid rounded mb-3">
                <?php else: ?>
                    <div class="bg-light text-muted rounded d-flex align-items-center justify-content-center mb-3" style="min-height: 180px;">No image uploaded</div>
                <?php endif; ?>

                <p class="mb-2"><strong>Title:</strong> <?php echo htmlspecialchars($system['title']); ?></p>
                <p class="mb-2"><strong>Order:</strong> <?php echo htmlspecialchars($system['display_order']); ?></p>
                <p class="mb-2"><strong>Homepage Visibility:</strong> <?php echo !empty($system['show_on_homepage']) ? 'Visible' : 'Hidden'; ?></p>
                <p class="mb-3"><strong>Link:</strong> <a href="<?php echo htmlspecialchars($system['link_url']); ?>" target="_blank">Open current link</a></p>

                <div class="alert alert-light border">
                    <strong>Homepage note:</strong> only systems marked visible are considered, and the first 4 visible items by display order are shown on the homepage carousel.
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?>
