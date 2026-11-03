<?php
// admin/manage_systems.php
$page_title = 'Manage Supporting Systems';
include 'partials/header.php';

if (!function_exists('upload_system_image')) {
    function upload_system_image($file) {
        if (!isset($file) || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['path' => '', 'error' => 'Please choose an image for the supporting system.'];
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return ['path' => '', 'error' => 'The image upload failed. Please try again.'];
        }

        $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $allowed_extensions, true)) {
            return ['path' => '', 'error' => 'Please upload a JPG, JPEG, PNG, or WEBP image.'];
        }

        $target_dir = dirname(__DIR__) . '/img/';
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0775, true);
        }

        $image_name = uniqid('system_', true) . '.' . $extension;
        $target_file = $target_dir . $image_name;
        if (!move_uploaded_file($file['tmp_name'], $target_file)) {
            return ['path' => '', 'error' => 'The image could not be saved.'];
        }

        return ['path' => 'img/' . $image_name, 'error' => ''];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    require_csrf();

    $delete_stmt = $pdo->prepare('SELECT image FROM systems WHERE id = ? LIMIT 1');
    $delete_stmt->execute([$_POST['delete']]);
    $image_to_delete = $delete_stmt->fetchColumn();

    $pdo->prepare('DELETE FROM systems WHERE id = ?')->execute([$_POST['delete']]);

    if (!empty($image_to_delete)) {
        $image_path = dirname(__DIR__) . '/' . ltrim($image_to_delete, '/');
        if (is_file($image_path) && strpos($image_to_delete, 'img/') === 0) {
            @unlink($image_path);
        }
    }

    admin_redirect('manage_systems.php?status=deleted');
}

$form_errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_system'])) {
    require_csrf();

    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $link_url = trim((string) ($_POST['link_url'] ?? ''));
    $display_order = (int) ($_POST['display_order'] ?? 0);
    $show_on_homepage = isset($_POST['show_on_homepage']) ? 1 : 0;

    if ($title === '') {
        $form_errors[] = 'Title is required.';
    }
    if ($description === '') {
        $form_errors[] = 'Description is required.';
    }
    if (!filter_var($link_url, FILTER_VALIDATE_URL)) {
        $form_errors[] = 'Please enter a valid full URL for the system link.';
    }

    $upload_result = upload_system_image($_FILES['image'] ?? null);
    if ($upload_result['error'] !== '') {
        $form_errors[] = $upload_result['error'];
    }

    if (empty($form_errors)) {
        $stmt = $pdo->prepare('INSERT INTO systems (title, description, image, link_url, display_order, show_on_homepage) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$title, $description, $upload_result['path'], $link_url, $display_order, $show_on_homepage]);
        admin_redirect('manage_systems.php?status=added');
    }
}

$systems = $pdo->query('SELECT * FROM systems ORDER BY display_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
$visible_homepage_count = 0;
foreach ($systems as $system_item) {
    if (!empty($system_item['show_on_homepage'])) {
        $visible_homepage_count++;
    }
}
?>

<h1 class="mt-4">Manage Supporting Systems</h1>
<p>Organize the system cards shown on the homepage carousel. Only items marked as visible will appear on the homepage, and the first 4 visible systems by display order are shown there.</p>
<hr>

<?php if (isset($_GET['status'])): ?>
    <div class="alert alert-success">
        <?php
        $status_messages = [
            'added' => 'Supporting system added successfully.',
            'updated' => 'Supporting system updated successfully.',
            'deleted' => 'Supporting system deleted successfully.',
        ];
        echo htmlspecialchars($status_messages[$_GET['status']] ?? 'Changes saved successfully.');
        ?>
    </div>
<?php endif; ?>

<?php if (!empty($form_errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0 pl-3">
            <?php foreach ($form_errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title mb-2">Total Systems</h5>
                <p class="display-4 mb-0"><?php echo count($systems); ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title mb-2">Marked Visible</h5>
                <p class="display-4 mb-0"><?php echo $visible_homepage_count; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title mb-2">Quick Check</h5>
                <a href="../index.php" target="_blank" class="btn btn-outline-secondary btn-sm mt-2">View Homepage Section</a>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <h4 class="mb-3">Add New Supporting System</h4>
        <p class="text-muted mb-4">Add the system title, short description, destination URL, display order, visibility, and a clean image for the homepage card.</p>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Title</label>
                    <input type="text" name="title" class="form-control" required value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                </div>
                <div class="form-group col-md-6">
                    <label>Link URL</label>
                    <input type="url" name="link_url" class="form-control" required placeholder="https://example.com" value="<?php echo htmlspecialchars($_POST['link_url'] ?? ''); ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="4" required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            </div>
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label>Display Order</label>
                    <input type="number" name="display_order" class="form-control" value="<?php echo htmlspecialchars($_POST['display_order'] ?? '0'); ?>" required>
                </div>
                <div class="form-group col-md-4">
                    <label class="d-block">Homepage Visibility</label>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" id="show_on_homepage" name="show_on_homepage" value="1" <?php echo !isset($_POST['add_system']) || isset($_POST['show_on_homepage']) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="show_on_homepage">
                            Show this system on homepage
                        </label>
                    </div>
                    <small class="form-text text-muted">If checked, this item can appear in the homepage carousel.</small>
                </div>
                <div class="form-group col-md-4">
                    <label>Image</label>
                    <input type="file" name="image" class="form-control-file" accept=".jpg,.jpeg,.png,.webp" required>
                    <small class="form-text text-muted">Use a landscape image for best homepage presentation.</small>
                </div>
            </div>
            <button type="submit" name="add_system" class="btn btn-success">Add Supporting System</button>
        </form>
    </div>
</div>

<h4 class="mb-3">Existing Systems</h4>

<?php if (!empty($systems)): ?>
    <div class="row">
        <?php
        $homepage_position = 0;
        foreach ($systems as $system):
            $is_visible = !empty($system['show_on_homepage']);
            $is_on_homepage = false;
            if ($is_visible && $homepage_position < 4) {
                $homepage_position++;
                $is_on_homepage = true;
            }
        ?>
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="row no-gutters h-100">
                        <div class="col-md-4">
                            <?php if (!empty($system['image'])): ?>
                                <img src="../<?php echo htmlspecialchars($system['image']); ?>" alt="<?php echo htmlspecialchars($system['title']); ?>" class="img-fluid h-100 w-100" style="object-fit: cover; min-height: 190px;">
                            <?php else: ?>
                                <div class="d-flex align-items-center justify-content-center bg-light h-100 text-muted" style="min-height: 190px;">No image</div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-8">
                            <div class="card-body d-flex flex-column h-100">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="card-title mb-0"><?php echo htmlspecialchars($system['title']); ?></h5>
                                    <div class="text-right">
                                        <span class="badge badge-<?php echo $is_visible ? 'info' : 'secondary'; ?> d-block mb-1">
                                            <?php echo $is_visible ? 'Marked Visible' : 'Hidden' ; ?>
                                        </span>
                                        <span class="badge badge-<?php echo $is_on_homepage ? 'success' : 'warning'; ?>">
                                            <?php echo $is_on_homepage ? 'Currently on Homepage' : ($is_visible ? 'Waiting by Order' : 'Not on Homepage'); ?>
                                        </span>
                                    </div>
                                </div>
                                <p class="text-muted mb-2">Order: <strong><?php echo htmlspecialchars($system['display_order']); ?></strong></p>
                                <p class="card-text"><?php echo htmlspecialchars($system['description']); ?></p>
                                <div class="mt-auto">
                                    <p class="small text-muted mb-3"><?php echo htmlspecialchars($system['link_url']); ?></p>
                                    <div class="d-flex flex-wrap">
                                        <a href="<?php echo htmlspecialchars($system['link_url']); ?>" target="_blank" class="btn btn-outline-secondary btn-sm mr-2 mb-2">Open Link</a>
                                        <a href="edit_system_mgmt.php?id=<?php echo $system['id']; ?>" class="btn btn-primary btn-sm mr-2 mb-2">Edit</a>
                                        <form method="post" class="d-inline mb-2" onsubmit="return confirm('Are you sure you want to delete this supporting system?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <button type="submit" name="delete" value="<?php echo $system['id']; ?>" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info">No supporting systems have been added yet. Add the first one using the form above.</div>
<?php endif; ?>

<?php include 'partials/footer.php'; ?>
