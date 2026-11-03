<?php
// admin/edit_team.php
$page_title = 'Edit Team Member';
include 'partials/header.php';
require_once dirname(__DIR__) . '/config/team_module.php';

$team_sections = team_module_sections();
$default_team_image = team_module_default_image();
team_module_ensure_schema($pdo);

if (!isset($_GET['id']) || empty($_GET['id'])) {
    admin_redirect('manage_team.php');
}

$id = (int) $_GET['id'];
$stmt = $pdo->prepare('SELECT * FROM team WHERE id = ?');
$stmt->execute([$id]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    echo "<div class='alert alert-danger'>Team member not found.</div>";
    include 'partials/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $name = $_POST['name'] ?? '';
    $title = $_POST['title'] ?? '';
    $section = $_POST['section'] ?? 'Other';
    $email = !empty($_POST['email']) ? $_POST['email'] : null;
    $display_order = $_POST['display_order'] ?? 0;
    $image_path = $member['image'];

    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $target_dir = "../img/team/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
        $image_name = uniqid() . '_' . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $image_name;
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            if (!empty($member['image']) && $member['image'] !== $default_team_image && file_exists("../" . $member['image'])) {
                unlink("../" . $member['image']);
            }
            $image_path = "img/team/" . $image_name;
        }
    }

    $update = $pdo->prepare('UPDATE team SET name = ?, title = ?, section = ?, email = ?, image = ?, display_order = ? WHERE id = ?');
    $update->execute([$name, $title, $section, $email, $image_path, $display_order, $id]);

    admin_redirect('manage_team.php?status=updated');
}
?>

<h1 class="mt-4">Edit Team Member</h1>
<hr>

<form method="post" enctype="multipart/form-data" class="card card-body">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

    <div class="form-group">
        <label>Name</label>
        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($member['name']); ?>" required>
    </div>
    <div class="form-group">
        <label>Title</label>
        <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($member['title']); ?>" required>
    </div>
    <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($member['email'] ?? ''); ?>" placeholder="staff@example.com">
    </div>
    <div class="form-group">
        <label>Section</label>
        <select name="section" class="form-control" required>
            <?php
            foreach ($team_sections as $sec) {
                $selected = ($member['section'] === $sec) ? 'selected' : '';
                echo '<option value="' . htmlspecialchars($sec) . '" ' . $selected . '>' . htmlspecialchars($sec) . '</option>';
            }
            ?>
        </select>
    </div>
    <div class="form-group">
        <label>Display Order</label>
        <input type="number" name="display_order" class="form-control" value="<?php echo htmlspecialchars($member['display_order']); ?>" required>
    </div>
    <div class="form-group">
        <label>Current Photo</label><br>
        <img id="team-image-preview" src="../<?php echo htmlspecialchars(!empty($member['image']) ? $member['image'] : $default_team_image); ?>" width="120" style="border-radius: 8px; border: 1px solid #dee2e6; padding: 4px; background: #fff;">
    </div>
    <div class="form-group">
        <label>Change Photo (optional)</label>
        <input type="file" name="image" id="team-image-input" class="form-control-file" accept="image/*">
        <small class="form-text text-muted">Choose a new image if you want to replace the current photo.</small>
    </div>
    <button type="submit" class="btn btn-success">Save Changes</button>
    <a href="manage_team.php" class="btn btn-secondary">Cancel</a>
</form>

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
            preview.src = '../<?php echo htmlspecialchars(!empty($member['image']) ? $member['image'] : $default_team_image, ENT_QUOTES); ?>';
            return;
        }

        preview.src = URL.createObjectURL(file);
    });
});
</script>

<?php include 'partials/footer.php'; ?>
