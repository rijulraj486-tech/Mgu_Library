<?php
// admin/manage_news.php
$page_title = 'Manage Latest News';
include 'partials/header.php';

if (!function_exists('admin_news_upload_image')) {
    function admin_news_upload_image($file)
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

if (!function_exists('admin_news_remove_image')) {
    function admin_news_remove_image($image_path)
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

$status_messages = [
    'added' => ['type' => 'success', 'text' => 'News item added successfully. It is now available in the news section and homepage ticker.'],
    'updated' => ['type' => 'success', 'text' => 'News item updated successfully.'],
    'deleted' => ['type' => 'success', 'text' => 'News item deleted successfully.'],
    'upload_error' => ['type' => 'danger', 'text' => 'The selected image could not be uploaded. Use JPG, PNG, WEBP, or GIF.'],
    'invalid' => ['type' => 'danger', 'text' => 'Please fill in the title and description properly.'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    require_csrf();
    $delete_id = (int) $_POST['delete'];
    $stmt = $pdo->prepare('SELECT image FROM news WHERE id = ? LIMIT 1');
    $stmt->execute([$delete_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    $pdo->prepare('DELETE FROM news WHERE id = ?')->execute([$delete_id]);
    if ($existing) {
        admin_news_remove_image($existing['image'] ?? '');
    }

    admin_redirect('manage_news.php?status=deleted');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_news'])) {
    require_csrf();

    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));

    if ($title === '' || $description === '') {
        admin_redirect('manage_news.php?status=invalid');
    }

    $image_path = admin_news_upload_image($_FILES['image'] ?? null);
    if ($image_path === false) {
        admin_redirect('manage_news.php?status=upload_error');
    }

    $stmt = $pdo->prepare('INSERT INTO news (title, description, image) VALUES (?, ?, ?)');
    $stmt->execute([$title, $description, $image_path]);

    admin_redirect('manage_news.php?status=added');
}

$news_items = $pdo->query('SELECT * FROM news ORDER BY created_at DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
$news_count = count($news_items);
$ticker_count = min(3, $news_count);
?>

<h1 class="mt-4">Manage Latest News</h1>
<p class="text-muted mb-3">Create, edit, and publish the news items shown on the homepage ticker, the full news page, and individual news detail pages.</p>
<hr>

<?php if (isset($_GET['status'], $status_messages[$_GET['status']])): ?>
    <?php $flash = $status_messages[$_GET['status']]; ?>
    <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?> alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($flash['text']); ?>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="mb-1"><?php echo (int) $news_count; ?></h5>
                <p class="mb-0 text-muted">Published news items</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="mb-1"><?php echo (int) $ticker_count; ?></h5>
                <p class="mb-0 text-muted">Shown in homepage ticker</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex flex-column justify-content-between">
                <div>
                    <h5 class="mb-1">Public News View</h5>
                    <p class="mb-3 text-muted">Open the public news listing page.</p>
                </div>
                <a href="../news.php" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">Open News Page</a>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white">
        <h4 class="mb-1">Add New News Item</h4>
        <small class="text-muted">The latest items appear first in the homepage ticker and the full news page.</small>
    </div>
    <div class="card-body">
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <div class="form-group">
                <label for="news-title">Title</label>
                <input type="text" id="news-title" name="title" class="form-control" maxlength="255" required>
            </div>
            <div class="form-group">
                <label for="news-description">Description</label>
                <textarea id="news-description" name="description" class="form-control" rows="5" required></textarea>
            </div>
            <div class="form-group">
                <label for="news-image">Image</label>
                <input type="file" id="news-image" name="image" class="form-control-file" accept=".jpg,.jpeg,.png,.webp,.gif,image/*">
                <small class="form-text text-muted">Optional. Supported formats: JPG, PNG, WEBP, GIF.</small>
            </div>
            <button type="submit" name="add_news" class="btn btn-success">Publish News Item</button>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <h4 class="mb-1">Existing News Items</h4>
            <small class="text-muted">The newest items appear first. The latest three are used in the homepage ticker.</small>
        </div>
        <a href="../news.php" class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener">View Public News Page</a>
    </div>
    <div class="card-body p-0">
        <?php if (!empty($news_items)): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th style="min-width: 120px;">Image</th>
                            <th style="min-width: 220px;">Title</th>
                            <th>Description</th>
                            <th style="min-width: 130px;">Published</th>
                            <th style="min-width: 220px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($news_items as $index => $item): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($item['image'])): ?>
                                        <img src="../<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>" class="img-thumbnail" style="width: 96px; height: 72px; object-fit: cover;">
                                    <?php else: ?>
                                        <span class="badge badge-light">No image</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong class="d-block"><?php echo htmlspecialchars($item['title']); ?></strong>
                                    <?php if ($index < 3): ?>
                                        <span class="badge badge-warning mt-2">Homepage ticker</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted">
                                    <?php
                                    $summary = trim(preg_replace('/\s+/', ' ', (string) $item['description']));
                                    echo htmlspecialchars(mb_strlen($summary) > 140 ? mb_substr($summary, 0, 137) . '...' : $summary);
                                    ?>
                                </td>
                                <td>
                                    <?php echo !empty($item['created_at']) ? htmlspecialchars(date('M j, Y', strtotime($item['created_at']))) : '-'; ?>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap" style="gap: 8px;">
                                        <a href="../news_detail.php?id=<?php echo (int) $item['id']; ?>" class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener">Preview</a>
                                        <a href="edit_news.php?id=<?php echo (int) $item['id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                                        <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this news item?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <button type="submit" name="delete" value="<?php echo (int) $item['id']; ?>" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="p-4">
                <div class="alert alert-info mb-0">No news items have been added yet.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'partials/footer.php'; ?>
