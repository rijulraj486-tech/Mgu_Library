<?php
// admin/edit_news.php
$page_title = 'Edit News Item';
include 'partials/header.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    admin_redirect('manage_news.php');
}

$id = (int) $_GET['id'];

if (!function_exists('admin_edit_news_upload_image')) {
    function admin_edit_news_upload_image($file)
    {
        if (!isset($file) || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return '';
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return false;
        }

        $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $allowed_extensions, true)) {
            return false;
        }

        $target_dir = '../img/blog/';
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $safe_name = preg_replace('/[^a-zA-Z0-9._-]/', '-', basename((string) $file['name']));
        $image_name = uniqid('news_', true) . '_' . $safe_name;
        $target_file = $target_dir . $image_name;

        if (!move_uploaded_file($file['tmp_name'], $target_file)) {
            return false;
        }

        return 'img/blog/' . $image_name;
    }
}

if (!function_exists('admin_edit_news_remove_image')) {
    function admin_edit_news_remove_image($image_path)
    {
        $image_path = trim((string) $image_path);
        if ($image_path === '') {
            return;
        }

        $full_path = realpath(__DIR__ . '/../' . ltrim($image_path, '/'));
        $root_path = realpath(__DIR__ . '/../img/blog');
        if ($full_path && $root_path && strpos($full_path, $root_path) === 0 && is_file($full_path)) {
            @unlink($full_path);
        }
    }
}

$stmt = $pdo->prepare('SELECT * FROM news WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$news = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$news) {
    echo "<div class='alert alert-danger'>News item not found.</div>";
    include 'partials/footer.php';
    exit;
}

$form_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $image_path = $news['image'] ?? '';

    if ($title === '' || $description === '') {
        $form_error = 'Title and description are required.';
    } else {
        $new_image = admin_edit_news_upload_image($_FILES['image'] ?? null);
        if ($new_image === false) {
            $form_error = 'The selected image could not be uploaded. Use JPG, PNG, WEBP, or GIF.';
        } else {
            if ($new_image !== '') {
                admin_edit_news_remove_image($image_path);
                $image_path = $new_image;
            }

            $update = $pdo->prepare('UPDATE news SET title = ?, description = ?, image = ? WHERE id = ?');
            $update->execute([$title, $description, $image_path, $id]);

            admin_redirect('manage_news.php?status=updated');
        }
    }

    $news['title'] = $title;
    $news['description'] = $description;
}
?>

<h1 class="mt-4">Edit News Item</h1>
<p class="text-muted mb-3">Update this news item for the homepage ticker, public news page, and detailed news view.</p>
<hr>

<?php if ($form_error !== ''): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($form_error); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white">
                <h4 class="mb-1">News Content</h4>
                <small class="text-muted">Changes are reflected immediately on the public news pages.</small>
            </div>
            <div class="card-body">
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="form-group">
                        <label for="edit-news-title">Title</label>
                        <input type="text" id="edit-news-title" name="title" class="form-control" maxlength="255" value="<?php echo htmlspecialchars($news['title']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="edit-news-description">Description</label>
                        <textarea id="edit-news-description" name="description" class="form-control" rows="8" required><?php echo htmlspecialchars($news['description']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="edit-news-image">Replace Image</label>
                        <input type="file" id="edit-news-image" name="image" class="form-control-file" accept=".jpg,.jpeg,.png,.webp,.gif,image/*">
                        <small class="form-text text-muted">Leave this blank to keep the current image.</small>
                    </div>

                    <button type="submit" class="btn btn-success">Update News Item</button>
                    <a href="manage_news.php" class="btn btn-secondary">Back to News Manager</a>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4 mb-4">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white">
                <h4 class="mb-1">Current Preview</h4>
                <small class="text-muted">This is the image currently used on the public site.</small>
            </div>
            <div class="card-body">
                <?php if (!empty($news['image'])): ?>
                    <img src="../<?php echo htmlspecialchars($news['image']); ?>" alt="<?php echo htmlspecialchars($news['title']); ?>" class="img-fluid rounded mb-3">
                <?php else: ?>
                    <div class="alert alert-light border mb-3">No image added for this news item.</div>
                <?php endif; ?>
                <p class="mb-2"><strong>Published:</strong> <?php echo !empty($news['created_at']) ? htmlspecialchars(date('F j, Y', strtotime($news['created_at']))) : '-'; ?></p>
                <a href="../news_detail.php?id=<?php echo (int) $news['id']; ?>" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">Open Public Detail Page</a>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white">
                <h4 class="mb-1">Where This Appears</h4>
            </div>
            <div class="card-body">
                <ul class="mb-0 pl-3">
                    <li>Homepage latest news ticker if it is among the newest three items</li>
                    <li>Public news archive page</li>
                    <li>Dedicated news detail page</li>
                    <li>Website search results</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?>
