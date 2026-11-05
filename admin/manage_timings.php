<?php
// admin/manage_timings.php
$page_title = 'Manage Library Timings';
include 'partials/header.php';
require_once dirname(__DIR__) . '/config/library_hours.php';
mgu_library_hours_ensure_display_columns($pdo);

// Handle deleting a timing entry (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    require_csrf();
    $pdo->prepare('DELETE FROM library_hours WHERE id = ?')->execute([$_POST['delete']]);
    admin_redirect('manage_timings.php?status=deleted');
}

// Handle adding a new timing entry
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_timing'])) {
    require_csrf();
    $stmt = $pdo->prepare('INSERT INTO library_hours (day_range, timing, notes, display_order, show_on_banner, show_on_hours, show_on_contact) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        trim((string) $_POST['day_range']),
        trim((string) $_POST['timing']),
        trim((string) $_POST['notes']),
        (int) $_POST['display_order'],
        isset($_POST['show_on_banner']) ? 1 : 0,
        isset($_POST['show_on_hours']) ? 1 : 0,
        isset($_POST['show_on_contact']) ? 1 : 0,
    ]);
    admin_redirect('manage_timings.php?status=added');
}

$timings = $pdo->query('SELECT * FROM library_hours ORDER BY display_order ASC')->fetchAll(PDO::FETCH_ASSOC);
$current_status = mgu_library_current_status(mgu_library_hours_for_surface($timings, 'banner'));
?>

<h1 class="mt-4">Manage Library Timings</h1>
<p>Add, edit, or remove the library hours displayed on the homepage.</p>
<div class="alert <?php echo $current_status['is_open'] ? 'alert-success' : 'alert-secondary'; ?>">
    <strong>Current banner status:</strong>
    <?php echo htmlspecialchars($current_status['status_label']); ?> on <?php echo htmlspecialchars($current_status['day_label']); ?>
    (<?php echo htmlspecialchars($current_status['timing_label']); ?>), based on the server time <?php echo htmlspecialchars(date('g:i A')); ?>.
</div>
<hr>

<div class="card card-body mb-4">
    <h4>Add New Timing Entry</h4>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="form-group"><label>Day Range (e.g., Monday - Friday)</label><input type="text" name="day_range" class="form-control" required></div>
        <div class="form-group"><label>Timing (e.g., 9:00 AM - 5:00 PM)</label><input type="text" name="timing" class="form-control" required></div>
        <div class="form-group"><label>Notes (Optional)</label><input type="text" name="notes" class="form-control"></div>
        <div class="form-group"><label>Display Order</label><input type="number" name="display_order" class="form-control" value="0" required></div>
        <fieldset class="form-group">
            <legend class="h6">Show this timing on</legend>
            <label class="mr-3"><input type="checkbox" name="show_on_banner" value="1" checked> Banner</label>
            <label class="mr-3"><input type="checkbox" name="show_on_hours" value="1" checked> Library Hours</label>
            <label><input type="checkbox" name="show_on_contact" value="1" checked> Contact page</label>
        </fieldset>
        <button type="submit" name="add_timing" class="btn btn-success">Add Timing</button>
    </form>
</div>

<h4>Existing Timings</h4>
<table class="table table-bordered table-striped">
    <thead class="thead-dark"><tr><th>Day Range</th><th>Timing</th><th>Notes</th><th>Shown on</th><th>Actions</th></tr></thead>
    <tbody>
        <?php foreach ($timings as $time): ?>
        <tr>
            <td><?php echo htmlspecialchars($time['day_range']); ?></td>
            <td><?php echo htmlspecialchars($time['timing']); ?></td>
            <td><?php echo htmlspecialchars($time['notes']); ?></td>
            <td>
                <?php if (!empty($time['show_on_banner'])): ?><span class="badge badge-primary">Banner</span><?php endif; ?>
                <?php if (!empty($time['show_on_hours'])): ?><span class="badge badge-info">Hours</span><?php endif; ?>
                <?php if (!empty($time['show_on_contact'])): ?><span class="badge badge-secondary">Contact</span><?php endif; ?>
            </td>
            <td>
                <a href="edit_timing.php?id=<?php echo $time['id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Are you sure?');">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <button type="submit" name="delete" value="<?php echo $time['id']; ?>" class="btn btn-danger btn-sm">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include 'partials/footer.php'; ?>
