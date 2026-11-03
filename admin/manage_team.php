<?php
// admin/manage_team.php
$page_title = 'Manage Library Team';
include 'partials/header.php';
require_once dirname(__DIR__) . '/config/team_module.php';

$team_sections = team_module_sections();
$default_team_image = team_module_default_image();
team_module_ensure_schema($pdo);
team_module_seed_if_empty($pdo);

// Handle deleting a team member (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    require_csrf();
    $stmt = $pdo->prepare("SELECT image FROM team WHERE id = ?");
    $stmt->execute([$_POST['delete']]);
    $member = $stmt->fetch();
    if ($member && !empty($member['image']) && $member['image'] !== $default_team_image && file_exists("../" . $member['image'])) {
        unlink("../" . $member['image']);
    }
    $pdo->prepare('DELETE FROM team WHERE id = ?')->execute([$_POST['delete']]);
    admin_redirect('manage_team.php?status=deleted');
}

// Handle adding a new team member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_member'])) {
    require_csrf();
    $image_path = $default_team_image;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $target_dir = "../img/team/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
        $image_name = uniqid() . '_' . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $image_name;
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image_path = "img/team/" . $image_name;
        }
    }
    $stmt = $pdo->prepare('INSERT INTO team (name, title, section, email, image, display_order) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $_POST['name'],
        $_POST['title'],
        $_POST['section'],
        !empty($_POST['email']) ? $_POST['email'] : null,
        $image_path,
        $_POST['display_order']
    ]);
    admin_redirect('manage_team.php?status=added');
}

$team_members = $pdo->query('SELECT * FROM team ORDER BY display_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
?>

<h1 class="mt-4">Manage Library Team</h1>
<p>Add, edit, or remove members of the library staff.</p>
<hr>

<div class="card card-body mb-4">
    <h4>Add New Team Member</h4>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="form-group"><label>Name</label><input type="text" name="name" class="form-control" required></div>
        <div class="form-group"><label>Title / Position</label><input type="text" name="title" class="form-control" required></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" placeholder="staff@example.com"></div>
        <div class="form-group">
            <label>Section</label>
            <select name="section" class="form-control" required>
                <?php foreach ($team_sections as $section): ?>
                    <option value="<?php echo htmlspecialchars($section); ?>"><?php echo htmlspecialchars($section); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group"><label>Display Order</label><input type="number" name="display_order" class="form-control" value="0" required></div>
        <div class="form-group">
            <label>Photo</label>
            <input type="file" name="image" id="team-image-input" class="form-control-file" accept="image/*">
            <small class="form-text text-muted">Upload a staff photo to show on the website. If no image is selected, the default placeholder will be used.</small>
        </div>
        <div class="form-group">
            <label>Image Preview</label><br>
            <img id="team-image-preview" src="../<?php echo htmlspecialchars($default_team_image); ?>" alt="Preview" width="120" style="border-radius: 8px; border: 1px solid #dee2e6; padding: 4px; background: #fff;">
        </div>
        <button type="submit" name="add_member" class="btn btn-success">Add Member</button>
    </form>
</div>

<h4>Existing Team Members</h4>
<table class="table table-bordered table-striped">
    <thead class="thead-dark"><tr><th>Photo</th><th>Name</th><th>Title</th><th>Email</th><th>Section</th><th>Actions</th></tr></thead>
    <tbody>
        <?php foreach ($team_members as $member): ?>
        <tr>
            <td><img src="../<?php echo htmlspecialchars(!empty($member['image']) ? $member['image'] : $default_team_image); ?>" width="50" style="border-radius: 50%;"></td>
            <td><?php echo htmlspecialchars($member['name']); ?></td>
            <td><?php echo htmlspecialchars($member['title']); ?></td>
            <td><?php echo htmlspecialchars($member['email'] ?? ''); ?></td>
            <td><?php echo htmlspecialchars($member['section'] ?? 'Other'); ?></td>
            <td>
                <a href="edit_team.php?id=<?php echo $member['id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Are you sure?');">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <button type="submit" name="delete" value="<?php echo $member['id']; ?>" class="btn btn-danger btn-sm">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('team-image-input');
    const preview = document.getElementById('team-image-preview');

    if (!input || !preview) {
        return;
    }

    input.addEventListener('change', function (event) {
        const [file] = event.target.files;
        if (!file) {
            preview.src = '../<?php echo htmlspecialchars($default_team_image, ENT_QUOTES); ?>';
            return;
        }

        preview.src = URL.createObjectURL(file);
    });
});
</script>

<?php include 'partials/footer.php'; ?>
