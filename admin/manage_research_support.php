<?php
// admin/manage_research_support.php
$page_title = 'Manage Research Support';
include 'partials/header.php';

$page_defaults = [
    'banner_title' => 'Research Support',
    'intro_kicker' => 'MGU Library Support Desk',
    'intro_heading' => 'Detailed academic support for research, writing, originality, and citation work',
    'intro_text' => 'The library supports students, scholars, and faculty throughout the research lifecycle with focused services for plagiarism awareness, research discovery, citation help, and academic writing tools.',
    'contact_heading' => 'Need help from the library?',
    'contact_text' => 'Use the support pages below or reach the library for assistance with research queries, manuscript preparation, and academic resource guidance.',
    'contact_email' => 'library@mgu.ac.in',
    'contact_phone' => '+91 0481 273 3244',
    'contact_hours' => 'Mon-Sat: 8:30 AM to 12:00 AM',
    'contact_button_text' => 'Contact the Library',
    'tools_heading' => 'Support services and scholarly tools',
    'tools_text' => 'Every major research support page is available here directly, so users can move quickly without searching through the navigation again.',
    'workflow_heading' => 'Simple support workflow for users',
    'additional_heading' => 'Additional research support areas',
    'additional_text' => 'These sections highlight other kinds of library support and can be expanded later from the admin panel.',
];

$page_stmt = $pdo->prepare('SELECT * FROM pages WHERE slug = ? LIMIT 1');
$page_stmt->execute(['research-support']);
$page_record = $page_stmt->fetch(PDO::FETCH_ASSOC);

if (!$page_record) {
    $pdo->prepare('INSERT INTO pages (slug, title, content) VALUES (?, ?, ?)')->execute([
        'research-support',
        $page_defaults['banner_title'],
        json_encode($page_defaults, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
    ]);
    $page_stmt->execute(['research-support']);
    $page_record = $page_stmt->fetch(PDO::FETCH_ASSOC);
}

$page_settings = $page_defaults;
if ($page_record) {
    $decoded_content = json_decode((string) ($page_record['content'] ?? ''), true);
    if (is_array($decoded_content)) {
        $page_settings = array_merge($page_settings, array_intersect_key($decoded_content, $page_defaults));
    }
    if (!empty($page_record['title'])) {
        $page_settings['banner_title'] = $page_record['title'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_page_settings'])) {
    require_csrf();

    $updated_settings = [];
    foreach ($page_defaults as $key => $default_value) {
        $updated_settings[$key] = trim((string) ($_POST[$key] ?? $default_value));
    }

    $pdo->prepare('UPDATE pages SET title = ?, content = ? WHERE slug = ?')->execute([
        $updated_settings['banner_title'],
        json_encode($updated_settings, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        'research-support',
    ]);

    $page_settings = $updated_settings;
    $success_message = 'Research Support page content has been updated successfully.';
}

// Handle deleting an item (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    require_csrf();
    $pdo->prepare('DELETE FROM research_support WHERE id = ?')->execute([$_POST['delete']]);
    admin_redirect('manage_research_support.php?status=deleted');
}

// Handle updating an item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_item'])) {
    require_csrf();
    $stmt = $pdo->prepare('UPDATE research_support SET title = ?, description = ?, icon = ?, display_order = ? WHERE id = ?');
    $stmt->execute([
        $_POST['title'],
        $_POST['description'],
        $_POST['icon'],
        $_POST['display_order'],
        $_POST['id'],
    ]);
    admin_redirect('manage_research_support.php?status=updated');
}

// Handle adding a new item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    require_csrf();
    $stmt = $pdo->prepare('INSERT INTO research_support (title, description, icon, display_order) VALUES (?, ?, ?, ?)');
    $stmt->execute([
        $_POST['title'],
        $_POST['description'],
        $_POST['icon'],
        $_POST['display_order'],
    ]);
    admin_redirect('manage_research_support.php?status=added');
}

$edit_item = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM research_support WHERE id = ?');
    $stmt->execute([$_GET['edit']]);
    $edit_item = $stmt->fetch(PDO::FETCH_ASSOC);
}

$items = $pdo->query('SELECT * FROM research_support ORDER BY display_order ASC')->fetchAll(PDO::FETCH_ASSOC);
?>

<h1 class="mt-4">Manage Research Support</h1>
<p>Edit the front-end page content and the detailed support items shown on the Research Support page.</p>
<hr>

<?php if (isset($success_message)): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
<?php endif; ?>

<?php if (isset($_GET['status'])): ?>
    <div class="alert alert-success">
        <?php
        $status_messages = [
            'added' => 'Support item added successfully.',
            'updated' => 'Support item updated successfully.',
            'deleted' => 'Support item deleted successfully.',
        ];
        echo htmlspecialchars($status_messages[$_GET['status']] ?? 'Changes saved successfully.');
        ?>
    </div>
<?php endif; ?>

<div class="card card-body mb-4">
    <h4>Page Content Settings</h4>
    <p class="text-muted mb-4">These fields control the headings, intro text, contact details, and support section labels on the public Research Support page.</p>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="form-row">
            <div class="form-group col-md-6">
                <label>Banner Title</label>
                <input type="text" name="banner_title" class="form-control" value="<?php echo htmlspecialchars($page_settings['banner_title']); ?>" required>
            </div>
            <div class="form-group col-md-6">
                <label>Intro Kicker</label>
                <input type="text" name="intro_kicker" class="form-control" value="<?php echo htmlspecialchars($page_settings['intro_kicker']); ?>" required>
            </div>
        </div>
        <div class="form-group">
            <label>Intro Heading</label>
            <input type="text" name="intro_heading" class="form-control" value="<?php echo htmlspecialchars($page_settings['intro_heading']); ?>" required>
        </div>
        <div class="form-group">
            <label>Intro Text</label>
            <textarea name="intro_text" class="form-control" rows="4" required><?php echo htmlspecialchars($page_settings['intro_text']); ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group col-md-6">
                <label>Contact Card Heading</label>
                <input type="text" name="contact_heading" class="form-control" value="<?php echo htmlspecialchars($page_settings['contact_heading']); ?>" required>
            </div>
            <div class="form-group col-md-6">
                <label>Contact Button Text</label>
                <input type="text" name="contact_button_text" class="form-control" value="<?php echo htmlspecialchars($page_settings['contact_button_text']); ?>" required>
            </div>
        </div>
        <div class="form-group">
            <label>Contact Intro Text</label>
            <textarea name="contact_text" class="form-control" rows="3" required><?php echo htmlspecialchars($page_settings['contact_text']); ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group col-md-4">
                <label>Contact Email</label>
                <input type="text" name="contact_email" class="form-control" value="<?php echo htmlspecialchars($page_settings['contact_email']); ?>" required>
            </div>
            <div class="form-group col-md-4">
                <label>Contact Phone</label>
                <input type="text" name="contact_phone" class="form-control" value="<?php echo htmlspecialchars($page_settings['contact_phone']); ?>" required>
            </div>
            <div class="form-group col-md-4">
                <label>Contact Hours</label>
                <input type="text" name="contact_hours" class="form-control" value="<?php echo htmlspecialchars($page_settings['contact_hours']); ?>" required>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group col-md-6">
                <label>Quick Access Heading</label>
                <input type="text" name="tools_heading" class="form-control" value="<?php echo htmlspecialchars($page_settings['tools_heading']); ?>" required>
            </div>
            <div class="form-group col-md-6">
                <label>Workflow Heading</label>
                <input type="text" name="workflow_heading" class="form-control" value="<?php echo htmlspecialchars($page_settings['workflow_heading']); ?>" required>
            </div>
        </div>
        <div class="form-group">
            <label>Quick Access Intro Text</label>
            <textarea name="tools_text" class="form-control" rows="3" required><?php echo htmlspecialchars($page_settings['tools_text']); ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label>Additional Section Heading</label>
                <input type="text" name="additional_heading" class="form-control" value="<?php echo htmlspecialchars($page_settings['additional_heading']); ?>" required>
            </div>
            <div class="form-group col-md-6">
                <label>Additional Section Intro Text</label>
                <textarea name="additional_text" class="form-control" rows="2" required><?php echo htmlspecialchars($page_settings['additional_text']); ?></textarea>
            </div>
        </div>
        <button type="submit" name="update_page_settings" class="btn btn-primary">Update Page Content</button>
    </form>
</div>

<?php if ($edit_item): ?>
<div class="card card-body mb-4">
    <h4>Edit Support Item</h4>
    <form method="post" action="manage_research_support.php">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <input type="hidden" name="id" value="<?php echo $edit_item['id']; ?>">
        <div class="form-group">
            <label>Title</label>
            <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($edit_item['title']); ?>" required>
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" class="form-control" rows="8" required><?php echo htmlspecialchars($edit_item['description']); ?></textarea>
        </div>
        <div class="form-group">
            <label>Icon Name (Material Icons)</label>
            <input type="text" name="icon" class="form-control" value="<?php echo htmlspecialchars($edit_item['icon']); ?>" placeholder="e.g., biotech" required>
        </div>
        <div class="form-group">
            <label>Display Order</label>
            <input type="number" name="display_order" class="form-control" value="<?php echo htmlspecialchars($edit_item['display_order']); ?>" required>
        </div>
        <button type="submit" name="update_item" class="btn btn-primary">Update Item</button>
        <a href="manage_research_support.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
<?php else: ?>
<div class="card card-body mb-4">
    <h4>Add New Support Item</h4>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="form-group">
            <label>Title</label>
            <input type="text" name="title" class="form-control" required>
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" class="form-control" rows="8" required></textarea>
        </div>
        <div class="form-group">
            <label>Icon Name (Material Icons)</label>
            <input type="text" name="icon" class="form-control" placeholder="e.g., biotech" required>
        </div>
        <div class="form-group">
            <label>Display Order</label>
            <input type="number" name="display_order" class="form-control" value="0" required>
        </div>
        <button type="submit" name="add_item" class="btn btn-success">Add Item</button>
    </form>
</div>
<?php endif; ?>

<h4>Existing Support Items</h4>
<table class="table table-bordered table-striped">
    <thead class="thead-dark">
        <tr>
            <th>Order</th>
            <th>Icon</th>
            <th>Title</th>
            <th>Description Preview</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $item): ?>
        <tr>
            <td><?php echo htmlspecialchars($item['display_order']); ?></td>
            <td><span class="material-icons-outlined"><?php echo htmlspecialchars($item['icon']); ?></span></td>
            <td><?php echo htmlspecialchars($item['title']); ?></td>
            <td><?php echo htmlspecialchars(substr(preg_replace('/\s+/', ' ', $item['description']), 0, 120)); ?>...</td>
            <td>
                <a href="?edit=<?php echo $item['id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this support item?');">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <button type="submit" name="delete" value="<?php echo $item['id']; ?>" class="btn btn-danger btn-sm">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include 'partials/footer.php'; ?>
