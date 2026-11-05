<?php
// admin/edit_timing.php
$page_title = 'Edit Library Timing';
include 'partials/header.php';
require_once dirname(__DIR__) . '/config/library_hours.php';
mgu_library_hours_ensure_display_columns($pdo);

if (!isset($_GET['id']) || empty($_GET['id'])) {
    admin_redirect('manage_timings.php');
}

$id = (int) $_GET['id'];
$stmt = $pdo->prepare('SELECT * FROM library_hours WHERE id = ?');
$stmt->execute([$id]);
$timing = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$timing) {
    echo "<div class='alert alert-danger'>Timing record not found.</div>";
    include 'partials/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $day_range = $_POST['day_range'] ?? '';
    $timing_text = $_POST['timing'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $display_order = $_POST['display_order'] ?? 0;
    $show_on_banner = isset($_POST['show_on_banner']) ? 1 : 0;
    $show_on_hours = isset($_POST['show_on_hours']) ? 1 : 0;
    $show_on_contact = isset($_POST['show_on_contact']) ? 1 : 0;

    $update = $pdo->prepare('UPDATE library_hours SET day_range = ?, timing = ?, notes = ?, display_order = ?, show_on_banner = ?, show_on_hours = ?, show_on_contact = ? WHERE id = ?');
    $update->execute([$day_range, $timing_text, $notes, $display_order, $show_on_banner, $show_on_hours, $show_on_contact, $id]);

    admin_redirect('manage_timings.php?status=updated');
}
?>

<h1 class="mt-4">Edit Library Timing</h1>
<hr>

<form method="post" class="card card-body">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

    <div class="form-group">
        <label>Day Range</label>
        <input type="text" name="day_range" class="form-control" value="<?php echo htmlspecialchars($timing['day_range']); ?>" required>
    </div>
    <div class="form-group">
        <label>Timing</label>
        <input type="text" name="timing" class="form-control" value="<?php echo htmlspecialchars($timing['timing']); ?>" required>
    </div>
    <div class="form-group">
        <label>Notes</label>
        <input type="text" name="notes" class="form-control" value="<?php echo htmlspecialchars($timing['notes']); ?>">
    </div>
    <div class="form-group">
        <label>Display Order</label>
        <input type="number" name="display_order" class="form-control" value="<?php echo htmlspecialchars($timing['display_order']); ?>" required>
    </div>
    <fieldset class="form-group">
        <legend class="h6">Show this timing on</legend>
        <label class="mr-3"><input type="checkbox" name="show_on_banner" value="1" <?php echo !empty($timing['show_on_banner']) ? 'checked' : ''; ?>> Banner</label>
        <label class="mr-3"><input type="checkbox" name="show_on_hours" value="1" <?php echo !empty($timing['show_on_hours']) ? 'checked' : ''; ?>> Library Hours</label>
        <label><input type="checkbox" name="show_on_contact" value="1" <?php echo !empty($timing['show_on_contact']) ? 'checked' : ''; ?>> Contact page</label>
    </fieldset>
    <button type="submit" class="btn btn-success">Save Changes</button>
    <a href="manage_timings.php" class="btn btn-secondary">Cancel</a>
</form>

<?php include 'partials/footer.php'; ?>
