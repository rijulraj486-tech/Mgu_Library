<?php
// admin/manage_calendar.php
$page_title = 'Manage Events';
// Corrected path to include the header from the 'partials' folder
include 'partials/header.php';

// Handle deleting an event (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    require_csrf();
    // First, get the image path to delete the file from the server
    $stmt = $pdo->prepare("SELECT image FROM calendar_events WHERE id = ?");
    $stmt->execute([$_POST['delete']]);
    $event = $stmt->fetch();
    if ($event && !empty($event['image']) && file_exists("../" . $event['image'])) {
        unlink("../" . $event['image']);
    }
    // Then, delete the record from the database
    $pdo->prepare('DELETE FROM calendar_events WHERE id = ?')->execute([$_POST['delete']]);
    admin_redirect('manage_calendar.php?status=deleted');
}

// Handle adding a new event
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_event'])) {
    require_csrf();
    $image_path = ''; // Default empty
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $target_dir = "../img/events/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $image_name = uniqid() . '_' . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $image_name;
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image_path = "img/events/" . $image_name;
        }
    }

    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $stmt = $pdo->prepare('INSERT INTO calendar_events (title, description, image, event_date, event_time, location, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$_POST['title'], $_POST['description'], $image_path, $_POST['event_date'], $_POST['event_time'], $_POST['location'], $is_featured]);
    admin_redirect('manage_calendar.php?status=added');
}

$calendar_events = $pdo->query('SELECT * FROM calendar_events ORDER BY event_date ASC')->fetchAll(PDO::FETCH_ASSOC);
?>

<h1 class="mt-4">Manage Events</h1>
<p>Add, edit, or remove events that appear on the calendar and homepage.</p>
<hr>

<div class="card card-body mb-4">
    <h4>Add New Calendar Event</h4>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="form-group"><label>Event Title</label><input type="text" name="title" class="form-control" required></div>
        <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="2" required></textarea></div>
        <div class="form-group"><label>Location</label><input type="text" name="location" class="form-control" placeholder="e.g., Large Meeting Room" required></div>
        <div class="row">
            <div class="col-md-6"><div class="form-group"><label>Event Date</label><input type="date" name="event_date" class="form-control" required></div></div>
            <div class="col-md-6"><div class="form-group"><label>Event Time</label><input type="time" name="event_time" class="form-control" required></div></div>
        </div>
        <div class="form-group"><label>Event Image (Optional)</label><input type="file" name="image" class="form-control-file" accept="image/*"></div>
        <div class="form-group">
            <label><input type="checkbox" name="is_featured"> Show on Homepage (Important)</label>
        </div>
        <button type="submit" name="add_event" class="btn btn-success">Add Event</button>
    </form>
</div>

<h4>Existing Events</h4>
<table class="table table-bordered table-striped">
    <thead class="thead-dark"><tr><th>Date</th><th>Time</th><th>Title</th><th>Location</th><th>Featured</th><th>Actions</th></tr></thead>
    <tbody>
        <?php foreach ($calendar_events as $event): ?>
        <tr>
            <td><?php echo date("F j, Y", strtotime($event['event_date'])); ?></td>
            <td><?php echo htmlspecialchars($event['event_time']); ?></td>
            <td><?php echo htmlspecialchars($event['title']); ?></td>
            <td><?php echo htmlspecialchars($event['location']); ?></td>
            <td><?php echo !empty($event['is_featured']) ? 'Yes' : 'No'; ?></td>
           <td>
                 <a href="edit_calendar.php?id=<?php echo $event['id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                 <form method="post" class="d-inline" onsubmit="return confirm('Are you sure?');">
                     <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                     <button type="submit" name="delete" value="<?php echo $event['id']; ?>" class="btn btn-danger btn-sm">Delete</button>
                 </form>
           </td>

        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php 
// Corrected path to include the footer from the 'partials' folder
include 'partials/footer.php'; 
?>
