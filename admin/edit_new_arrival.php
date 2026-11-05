<?php
$page_title = 'Edit New Arrival';
include 'partials/header.php';
require_once __DIR__ . '/../config/new_arrivals_module.php';
ensure_new_arrivals_table($pdo);

$id = (int) ($_GET['id'] ?? 0);
if ($id < 1) { admin_redirect('manage_new_arrivals.php'); }
$stmt = $pdo->prepare('SELECT * FROM new_arrivals WHERE id = ?');
$stmt->execute([$id]);
$book = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$book) { admin_redirect('manage_new_arrivals.php'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $catalogue_url = new_arrivals_catalogue_url((string) ($_POST['catalogue_url'] ?? ''));
    if ($title === '' || $catalogue_url === null) {
        $error = $title === '' ? 'Book title is required.' : 'Use a valid http or https catalogue URL.';
    } else {
        $cover = new_arrivals_upload_cover($_FILES['image'] ?? null);
        if ($cover === false) {
            $error = 'Cover upload failed. Use a JPG, PNG, or WEBP image no larger than 500 KB.';
        } else {
            $image_path = $book['image_path'];
            if ($cover !== '') {
                new_arrivals_remove_cover((string) $image_path);
                $image_path = $cover;
            }
            $update = $pdo->prepare('UPDATE new_arrivals SET title = ?, author = ?, publisher = ?, isbn = ?, description = ?, image_path = ?, catalogue_url = ?, arrival_date = ?, display_order = ?, is_visible = ? WHERE id = ?');
            $update->execute([$title, trim((string) ($_POST['author'] ?? '')), trim((string) ($_POST['publisher'] ?? '')), trim((string) ($_POST['isbn'] ?? '')), trim((string) ($_POST['description'] ?? '')), $image_path, $catalogue_url, ($_POST['arrival_date'] ?? '') ?: null, (int) ($_POST['display_order'] ?? 0), isset($_POST['is_visible']) ? 1 : 0, $id]);
            admin_redirect('manage_new_arrivals.php?status=updated');
        }
    }
    $book = array_merge($book, $_POST);
    $book['is_visible'] = isset($_POST['is_visible']) ? 1 : 0;
}
?>
<h1 class="mt-4">Edit New Arrival</h1><p class="text-muted">Update this book’s information, cover, display order, or homepage visibility.</p><hr>
<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<div class="row"><div class="col-lg-8"><div class="card shadow-sm border-0"><div class="card-body"><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
<div class="row"><div class="form-group col-md-6"><label>Book title *</label><input class="form-control" name="title" maxlength="255" value="<?php echo htmlspecialchars($book['title']); ?>" required></div><div class="form-group col-md-6"><label>Author</label><input class="form-control" name="author" maxlength="255" value="<?php echo htmlspecialchars($book['author']); ?>"></div><div class="form-group col-md-6"><label>Publisher</label><input class="form-control" name="publisher" maxlength="255" value="<?php echo htmlspecialchars($book['publisher']); ?>"></div><div class="form-group col-md-6"><label>ISBN</label><input class="form-control" name="isbn" maxlength="50" value="<?php echo htmlspecialchars($book['isbn']); ?>"></div><div class="form-group col-md-6"><label>Arrival date</label><input type="date" class="form-control" name="arrival_date" value="<?php echo htmlspecialchars((string) $book['arrival_date']); ?>"></div><div class="form-group col-md-6"><label>Display order</label><input type="number" class="form-control" name="display_order" value="<?php echo (int) $book['display_order']; ?>"></div><div class="form-group col-md-12"><label>Catalogue / details URL</label><input type="url" class="form-control" name="catalogue_url" maxlength="500" value="<?php echo htmlspecialchars($book['catalogue_url']); ?>"></div><div class="form-group col-md-12"><label>Description</label><textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($book['description']); ?></textarea></div><div class="form-group col-md-12"><label>Replace cover photo</label><input type="file" class="form-control-file" name="image" accept="image/jpeg,image/png,image/webp"><small class="form-text text-muted">Leave empty to keep the current cover. JPG, PNG, WEBP; max 500 KB.</small></div></div>
<div class="custom-control custom-checkbox mb-3"><input type="checkbox" class="custom-control-input" id="arrival-visible" name="is_visible" <?php echo $book['is_visible'] ? 'checked' : ''; ?>><label class="custom-control-label" for="arrival-visible">Show on homepage</label></div><button class="btn btn-success">Save Changes</button> <a href="manage_new_arrivals.php" class="btn btn-secondary">Cancel</a></form></div></div></div><aside class="col-lg-4"><div class="card shadow-sm border-0"><div class="card-body"><h5>Current cover</h5><?php if ($book['image_path']): ?><img src="../<?php echo htmlspecialchars($book['image_path']); ?>" alt="Current book cover" class="img-fluid" style="max-height:360px;object-fit:contain;"><?php else: ?><p class="text-muted mb-0">No cover photo uploaded yet.</p><?php endif; ?></div></div></aside></div>
<?php include 'partials/footer.php'; ?>
