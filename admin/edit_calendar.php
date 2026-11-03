<?php
// admin/edit_homepage_events.php
$page_title = 'Edit Calendar Event';
include 'partials/header.php';

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("<div class='alert alert-danger'>Invalid event ID.</div>");
}

$id = $_GET['id'];

// Fetch event details
$stmt = $pdo->prepare("SELECT * FROM calendar_events WHERE id = ?");
$stmt->execute([$id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    die("<div class='alert alert-danger'>Event not found.</div>");
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_event'])) {
    require_csrf();
	
    $image_path = $event['image']; // Keep old image unless replaced

    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $target_dir = "../img/events/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $image_name = uniqid() . '_' . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $image_name;

        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            // Delete old image if exists
            if (!empty($event['image']) && file_exists("../" . $event['image'])) {
                unlink("../" . $event['image']);
            }
            $image_path = "img/events/" . $image_name;
        }
    }

    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $stmt = $pdo->prepare("UPDATE calendar_events 
                           SET title = ?, description = ?, location = ?, event_date = ?, event_time = ?, image = ?, is_featured = ?
                           WHERE id = ?");
    $stmt->execute([
        $_POST['title'],
        $_POST['description'],
        $_POST['location'],
        $_POST['event_date'],
        $_POST['event_time'],
        $image_path,
        $is_featured,
        $id
    ]);

    admin_redirect('manage_calendar.php?status=updated');
}
?>

<h1 class="mt-4">Edit Calendar Event</h1>
<hr>

<form method="post" enctype="multipart/form-data" class="card card-body">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
    <div class="form-group">
        <label>Event Title</label>
        <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($event['title']); ?>" required>
    </div>

    <div class="form-group">
        <label>Description</label>
        <textarea name="description" class="form-control" rows="3" required><?php echo htmlspecialchars($event['description']); ?></textarea>
    </div>

    <div class="form-group">
        <label>Location</label>
        <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($event['location']); ?>" required>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Event Date</label>
                <input type="date" name="event_date" class="form-control" value="<?php echo htmlspecialchars($event['event_date']); ?>" required>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                <label>Event Time</label>
                <input type="time" name="event_time" class="form-control" value="<?php echo htmlspecialchars($event['event_time']); ?>" required>
            </div>
        </div>
    </div>

    <div class="form-group">
        <label>Current Image</label><br>
        <?php if (!empty($event['image'])): ?>
            <img src="../<?php echo htmlspecialchars($event['image']); ?>" width="120" class="rounded mb-2">
        <?php else: ?>
            <p><em>No image uploaded.</em></p>
        <?php endif; ?>
        <input type="file" name="image" class="form-control-file" accept="image/*">
    </div>

    <div class="form-group">
        <label><input type="checkbox" name="is_featured" <?php echo !empty($event['is_featured']) ? 'checked' : ''; ?>> Show on Homepage (Important)</label>
    </div>

    <button type="submit" name="update_event" class="btn btn-success">Save Changes</button>
    <a href="manage_calendar.php" class="btn btn-secondary">Cancel</a>
</form>

<?php include 'partials/footer.php'; ?>
