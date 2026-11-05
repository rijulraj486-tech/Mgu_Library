<?php
$page_title = 'Manage New Arrivals';
include 'partials/header.php';
require_once __DIR__ . '/../config/new_arrivals_module.php';
ensure_new_arrivals_table($pdo);

$messages = [
    'added' => ['success', 'Book added to New Arrivals.'],
    'updated' => ['success', 'Book details updated successfully.'],
    'deleted' => ['success', 'Book removed from New Arrivals.'],
    'invalid' => ['danger', 'Please enter a book title.'],
    'upload_error' => ['danger', 'Cover upload failed. Use a JPG, PNG, or WEBP image no larger than 500 KB.'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_arrival'])) {
    require_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $catalogue_url = new_arrivals_catalogue_url((string) ($_POST['catalogue_url'] ?? ''));
    if ($title === '' || $catalogue_url === null) {
        admin_redirect('manage_new_arrivals.php?status=invalid');
    }
    $cover = new_arrivals_upload_cover($_FILES['image'] ?? null);
    if ($cover === false) {
        admin_redirect('manage_new_arrivals.php?status=upload_error');
    }
    $stmt = $pdo->prepare('INSERT INTO new_arrivals (title, author, publisher, isbn, description, image_path, catalogue_url, arrival_date, display_order, is_visible) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $title, trim((string) ($_POST['author'] ?? '')), trim((string) ($_POST['publisher'] ?? '')),
        trim((string) ($_POST['isbn'] ?? '')), trim((string) ($_POST['description'] ?? '')), $cover,
        $catalogue_url, ($_POST['arrival_date'] ?? '') ?: null,
        (int) ($_POST['display_order'] ?? 0), isset($_POST['is_visible']) ? 1 : 0,
    ]);
    admin_redirect('manage_new_arrivals.php?status=added');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_arrival'])) {
    require_csrf();
    $id = (int) $_POST['delete_arrival'];
    $stmt = $pdo->prepare('SELECT image_path FROM new_arrivals WHERE id = ?');
    $stmt->execute([$id]);
    $book = $stmt->fetch(PDO::FETCH_ASSOC);
    $pdo->prepare('DELETE FROM new_arrivals WHERE id = ?')->execute([$id]);
    if ($book) {
        new_arrivals_remove_cover((string) $book['image_path']);
    }
    admin_redirect('manage_new_arrivals.php?status=deleted');
}

$books = $pdo->query('SELECT * FROM new_arrivals ORDER BY display_order ASC, arrival_date DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="d-flex flex-wrap align-items-center justify-content-between mt-4 mb-3">
    <div><h1 class="mb-1">Manage New Arrivals</h1><p class="text-muted mb-0">Add books, upload cover photos, and control what appears in the homepage carousel.</p></div>
    <a href="../index.php#new-arrivals-title" target="_blank" rel="noopener" class="btn btn-outline-primary mt-2 mt-md-0"><i class="fas fa-external-link-alt mr-1"></i> View Homepage</a>
</div>
<?php if (isset($_GET['status'], $messages[$_GET['status']])): $message = $messages[$_GET['status']]; ?>
    <div class="alert alert-<?php echo $message[0]; ?>"><?php echo htmlspecialchars($message[1]); ?></div>
<?php endif; ?>
<div class="card shadow-sm border-0 mb-4"><div class="card-header bg-white"><h4 class="mb-0">Add a Book</h4></div><div class="card-body">
    <form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="row"><div class="form-group col-md-6"><label>Book title *</label><input class="form-control" name="title" maxlength="255" required></div><div class="form-group col-md-6"><label>Author</label><input class="form-control" name="author" maxlength="255"></div>
        <div class="form-group col-md-6"><label>Publisher</label><input class="form-control" name="publisher" maxlength="255"></div><div class="form-group col-md-6"><label>ISBN</label><input class="form-control" name="isbn" maxlength="50"></div>
        <div class="form-group col-md-6"><label>Arrival date</label><input type="date" class="form-control" name="arrival_date"></div><div class="form-group col-md-3"><label>Display order</label><input type="number" class="form-control" name="display_order" value="0"></div>
        <div class="form-group col-md-3"><label>Cover photo</label><input type="file" class="form-control-file" name="image" accept="image/jpeg,image/png,image/webp"><small class="form-text text-muted">JPG, PNG, WEBP; max 500 KB.</small></div>
        <div class="form-group col-md-6"><label>Catalogue / details URL</label><input type="url" class="form-control" name="catalogue_url" maxlength="500" placeholder="https://..."></div><div class="form-group col-md-6"><label>Description</label><textarea class="form-control" name="description" rows="2"></textarea></div></div>
        <div class="custom-control custom-checkbox mb-3"><input type="checkbox" class="custom-control-input" id="new-arrival-visible" name="is_visible" checked><label class="custom-control-label" for="new-arrival-visible">Show on homepage</label></div>
        <button class="btn btn-primary" name="add_arrival" value="1"><i class="fas fa-plus mr-1"></i> Add Book</button>
    </form>
</div></div>
<div class="card shadow-sm border-0"><div class="card-header bg-white"><h4 class="mb-0">Existing Books (<?php echo count($books); ?>)</h4></div>
<div class="table-responsive"><table class="table table-hover mb-0"><thead class="thead-light"><tr><th>Cover</th><th>Book</th><th>Details</th><th>Homepage</th><th class="text-right">Actions</th></tr></thead><tbody>
<?php if (!$books): ?><tr><td colspan="5" class="text-center text-muted py-4">No books have been added yet.</td></tr><?php endif; ?>
<?php foreach ($books as $book): ?><tr><td><?php if ($book['image_path']): ?><img src="../<?php echo htmlspecialchars($book['image_path']); ?>" alt="" style="width:46px;height:64px;object-fit:cover;border-radius:3px;"><?php else: ?><span class="text-muted"><i class="fas fa-book fa-2x"></i></span><?php endif; ?></td><td><strong><?php echo htmlspecialchars($book['title']); ?></strong><br><small class="text-muted"><?php echo htmlspecialchars($book['author'] ?: 'Author not specified'); ?></small></td><td><small><?php echo htmlspecialchars($book['publisher']); ?><?php echo $book['isbn'] ? ($book['publisher'] ? '<br>' : '') . 'ISBN: ' . htmlspecialchars($book['isbn']) : ''; ?><?php if ($book['description']): ?><br><span class="text-muted d-inline-block mt-1"><?php echo htmlspecialchars($book['description']); ?></span><?php endif; ?></small></td><td><span class="badge badge-<?php echo $book['is_visible'] ? 'success' : 'secondary'; ?>"><?php echo $book['is_visible'] ? 'Visible' : 'Hidden'; ?></span><br><small class="text-muted">Order: <?php echo (int) $book['display_order']; ?></small></td><td class="text-right"><a class="btn btn-sm btn-primary" href="edit_new_arrival.php?id=<?php echo (int) $book['id']; ?>">Edit</a><form method="post" class="d-inline" onsubmit="return confirm('Remove this book from New Arrivals?');"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"><button class="btn btn-sm btn-outline-danger" name="delete_arrival" value="<?php echo (int) $book['id']; ?>">Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php include 'partials/footer.php'; ?>
