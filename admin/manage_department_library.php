<?php
$page_title = 'Manage Department Library';
include 'partials/header.php';
require_once dirname(__DIR__) . '/config/department_library_module.php';

department_library_ensure_schema($pdo);
department_library_seed_if_empty($pdo);

$action = $_GET['action'] ?? 'list';
$edit_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$edit_item = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    if (isset($_POST['save_item'])) {
        $id = (int) ($_POST['id'] ?? 0);
        $department = trim($_POST['department'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $display_order = (int) ($_POST['display_order'] ?? 0);
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        $staff_names = is_array($_POST['staff_name'] ?? null)
            ? array_map('trim', $_POST['staff_name'])
            : [trim($_POST['staff_name'] ?? '')];
        $designations = is_array($_POST['designation'] ?? null)
            ? array_map('trim', $_POST['designation'])
            : [trim($_POST['designation'] ?? '')];

        $staff_entries = [];
        foreach ($staff_names as $index => $staff_name) {
            $designation = $designations[$index] ?? '';
            if ($staff_name === '' && $designation === '') {
                continue;
            }
            if ($staff_name === '' || $designation === '') {
                admin_redirect('manage_department_library.php?error=missing');
            }
            $staff_entries[] = ['name' => $staff_name, 'designation' => $designation, 'index' => $index];
        }

        if ($department === '' || empty($staff_entries)) {
            admin_redirect('manage_department_library.php?error=missing');
        }

        if ($description === '') {
            $description = department_library_default_description($department);
        }
        $staff_name = $staff_entries[0]['name'];
        $designation = $staff_entries[0]['designation'];

        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT library_image, librarian_image, image FROM department_library WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $current = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $library_image = department_library_upload_image($_FILES['library_image'] ?? null, $current['library_image'] ?? null);
            $librarian_image = department_library_upload_image($_FILES['librarian_image'] ?? null, $current['librarian_image'] ?: ($current['image'] ?? null));

            $stmt = $pdo->prepare('
                UPDATE department_library
                SET department = ?, description = ?, staff_name = ?, designation = ?, library_image = ?, librarian_image = ?, image = ?, display_order = ?, is_active = ?
                WHERE id = ?
            ');
            $stmt->execute([$department, $description, $staff_name, $designation, $library_image, $librarian_image, $librarian_image, $display_order, $is_active, $id]);

            $additional_names = is_array($_POST['additional_staff_name'] ?? null)
                ? array_map('trim', $_POST['additional_staff_name'])
                : [];
            $additional_designations = is_array($_POST['additional_designation'] ?? null)
                ? array_map('trim', $_POST['additional_designation'])
                : [];
            $insert = $pdo->prepare('
                INSERT INTO department_library (department, description, staff_name, designation, library_image, librarian_image, image, display_order, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            foreach ($additional_names as $index => $additional_name) {
                $additional_designation = $additional_designations[$index] ?? '';
                if ($additional_name === '' && $additional_designation === '') {
                    continue;
                }
                if ($additional_name === '' || $additional_designation === '') {
                    admin_redirect('manage_department_library.php?action=edit&id=' . $id . '&error=missing');
                }
                $staff_file = null;
                if (isset($_FILES['additional_librarian_image']['name'][$index])) {
                    $staff_file = [
                        'name' => $_FILES['additional_librarian_image']['name'][$index],
                        'type' => $_FILES['additional_librarian_image']['type'][$index],
                        'tmp_name' => $_FILES['additional_librarian_image']['tmp_name'][$index],
                        'error' => $_FILES['additional_librarian_image']['error'][$index],
                        'size' => $_FILES['additional_librarian_image']['size'][$index],
                    ];
                }
                $additional_image = department_library_upload_image($staff_file, null);
                $insert->execute([$department, $description, $additional_name, $additional_designation, $library_image, $additional_image, $additional_image, $display_order + $index + 1, $is_active]);
            }
            admin_redirect('manage_department_library.php?status=updated');
        }

        $library_image = department_library_upload_image($_FILES['library_image'] ?? null, null);
        $stmt = $pdo->prepare('
            INSERT INTO department_library (department, description, staff_name, designation, library_image, librarian_image, image, display_order, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        foreach ($staff_entries as $entry) {
            $index = $entry['index'];
            $staff_file = null;
            if (isset($_FILES['librarian_image']['name'][$index])) {
                $staff_file = [
                    'name' => $_FILES['librarian_image']['name'][$index],
                    'type' => $_FILES['librarian_image']['type'][$index],
                    'tmp_name' => $_FILES['librarian_image']['tmp_name'][$index],
                    'error' => $_FILES['librarian_image']['error'][$index],
                    'size' => $_FILES['librarian_image']['size'][$index],
                ];
            }
            $librarian_image = department_library_upload_image($staff_file, null);
            $stmt->execute([$department, $description, $entry['name'], $entry['designation'], $library_image, $librarian_image, $librarian_image, $display_order, $is_active]);
        }
        admin_redirect('manage_department_library.php?status=added');
    }

    if (isset($_POST['delete_item'])) {
        $id = (int) $_POST['delete_item'];
        $pdo->prepare('DELETE FROM department_library WHERE id = ?')->execute([$id]);
        admin_redirect('manage_department_library.php?status=deleted');
    }
}

if ($action === 'edit' && $edit_id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM department_library WHERE id = ? LIMIT 1');
    $stmt->execute([$edit_id]);
    $edit_item = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$edit_item) {
        $action = 'list';
    }
}

$form_item = $edit_item ?: [
    'id' => 0,
    'department' => '',
    'description' => '',
    'staff_name' => '',
    'designation' => '',
    'library_image' => '',
    'librarian_image' => '',
    'image' => '',
    'display_order' => 0,
    'is_active' => 1,
];
$items = $pdo->query('SELECT * FROM department_library ORDER BY display_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
$blank_preview = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==';
$library_preview = !empty($form_item['library_image']) ? '../' . $form_item['library_image'] : $blank_preview;
$librarian_preview_path = $form_item['librarian_image'] ?: ($form_item['image'] ?? '');
$librarian_preview = !empty($librarian_preview_path) ? '../' . $librarian_preview_path : $blank_preview;
?>

<div class="d-flex justify-content-between align-items-center mt-4 mb-3">
    <div>
        <h1 class="h3 mb-1 text-gray-800">Department Library</h1>
        <p class="mb-0 text-muted">Manage department names, descriptions, library images, and librarian details.</p>
    </div>
    <a href="../department-library.php" class="btn btn-outline-primary" target="_blank"><i class="fas fa-external-link-alt"></i> View Page</a>
</div>

<?php if (isset($_GET['status'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        Department library details saved successfully.
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
<?php elseif (isset($_GET['error']) && $_GET['error'] === 'missing'): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        Department, staff name, and designation are required.
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
<?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary"><?php echo $edit_item ? 'Edit Department Library Details' : 'Add Department Library Details'; ?></h6>
    </div>
    <div class="card-body">
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="id" value="<?php echo (int) $form_item['id']; ?>">

            <div class="form-row">
                <div class="form-group col-lg-8">
                    <label>Department / School</label>
                    <input type="text" name="department" class="form-control" value="<?php echo htmlspecialchars($form_item['department']); ?>" required>
                    <small class="form-text text-muted">Use the same department name for multiple librarians under one department detail page.</small>
                </div>
                <div class="form-group col-lg-2">
                    <label>Display Order</label>
                    <input type="number" name="display_order" class="form-control" value="<?php echo (int) $form_item['display_order']; ?>">
                </div>
                <div class="form-group col-lg-2 d-flex align-items-end">
                    <div class="custom-control custom-checkbox mb-2">
                        <input type="checkbox" name="is_active" class="custom-control-input" id="is-active" <?php echo !empty($form_item['is_active']) ? 'checked' : ''; ?>>
                        <label class="custom-control-label" for="is-active">Show on page</label>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label>Department Library Description</label>
                <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($form_item['description']); ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group col-lg-6">
                    <label>Department Library Image</label>
                    <input type="file" name="library_image" id="library-image-input" class="form-control-file" accept="image/*">
                    <small class="form-text text-muted">Photo of the department library room, shelves, or reading area.</small>
                    <img id="library-image-preview" src="<?php echo htmlspecialchars($library_preview); ?>" alt="Department library preview" style="width: 220px; height: 140px; object-fit: cover; border: 1px solid #dee2e6; border-radius: 6px; background: #f8f9fa; margin-top: 10px;">
                </div>
                <?php if ($edit_item): ?>
                <div class="form-group col-lg-6">
                    <label>Department Librarian Image</label>
                    <input type="file" name="librarian_image" id="librarian-image-input" class="form-control-file" accept="image/*">
                    <small class="form-text text-muted">Photo of the staff member or librarian in charge.</small>
                    <img id="librarian-image-preview" src="<?php echo htmlspecialchars($librarian_preview); ?>" alt="Librarian preview" style="width: 120px; height: 140px; object-fit: cover; border: 1px solid #dee2e6; border-radius: 6px; background: #f8f9fa; margin-top: 10px;">
                </div>
                <?php endif; ?>
            </div>

            <?php if ($edit_item): ?>
                <div class="form-row">
                    <div class="form-group col-lg-4">
                        <label>Staff / Librarian Name</label>
                        <input type="text" name="staff_name" class="form-control" value="<?php echo htmlspecialchars($form_item['staff_name']); ?>" required>
                    </div>
                    <div class="form-group col-lg-5">
                        <label>Designation</label>
                        <input type="text" name="designation" class="form-control" value="<?php echo htmlspecialchars($form_item['designation']); ?>" required>
                    </div>
                    <div class="form-group col-lg-3 d-flex align-items-end justify-content-lg-end">
                        <a href="manage_department_library.php" class="btn btn-secondary mr-2">Cancel</a>
                        <button type="submit" name="save_item" class="btn btn-success"><i class="fas fa-save"></i> Save</button>
                    </div>
                </div>
                <div class="form-group">
                    <label>Add More Staff to This Department</label>
                    <small class="form-text text-muted mb-2">The current staff member will be updated above. Add additional staff members below without replacing the existing record.</small>
                    <div id="additional-staff-entries">
                        <div class="additional-staff-entry border rounded p-3 mb-2">
                            <div class="form-row align-items-end">
                                <div class="form-group col-md-4 mb-md-0">
                                    <label>Name</label>
                                    <input type="text" name="additional_staff_name[]" class="form-control">
                                </div>
                                <div class="form-group col-md-4 mb-md-0">
                                    <label>Designation</label>
                                    <input type="text" name="additional_designation[]" class="form-control">
                                </div>
                                <div class="form-group col-md-3 mb-md-0">
                                    <label>Staff Image</label>
                                    <input type="file" name="additional_librarian_image[]" class="form-control-file" accept="image/*">
                                </div>
                                <div class="form-group col-md-1 mb-md-0">
                                    <button type="button" class="btn btn-outline-danger remove-additional-staff" title="Remove staff member"><i class="fas fa-times"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <button type="button" id="add-additional-staff" class="btn btn-outline-primary btn-sm"><i class="fas fa-plus"></i> Add another staff member</button>
                </div>
            <?php else: ?>
                <div class="form-group">
                    <label>Staff / Librarian Details</label>
                    <small class="form-text text-muted mb-2">Add one or more staff members for this department. Each member can have a separate image.</small>
                    <div id="staff-entries">
                        <div class="staff-entry border rounded p-3 mb-2">
                            <div class="form-row align-items-end">
                                <div class="form-group col-md-4 mb-md-0">
                                    <label>Name</label>
                                    <input type="text" name="staff_name[]" class="form-control" required>
                                </div>
                                <div class="form-group col-md-4 mb-md-0">
                                    <label>Designation</label>
                                    <input type="text" name="designation[]" class="form-control" required>
                                </div>
                                <div class="form-group col-md-3 mb-md-0">
                                    <label>Staff Image</label>
                                    <input type="file" name="librarian_image[]" class="form-control-file" accept="image/*">
                                </div>
                                <div class="form-group col-md-1 mb-md-0">
                                    <button type="button" class="btn btn-outline-danger remove-staff" title="Remove staff member"><i class="fas fa-times"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <button type="button" id="add-staff" class="btn btn-outline-primary btn-sm"><i class="fas fa-plus"></i> Add another staff member</button>
                </div>
                <div class="form-group text-right">
                    <button type="submit" name="save_item" class="btn btn-success"><i class="fas fa-save"></i> Save</button>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="card shadow">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Existing Department Library Records</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                <thead class="thead-light">
                    <tr>
                        <th>Library Image</th>
                        <th>Librarian</th>
                        <th>Department</th>
                        <th>Designation</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th style="width: 170px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <?php $list_librarian_image = $item['librarian_image'] ?: ($item['image'] ?? ''); ?>
                        <tr>
                            <td>
                                <?php if (!empty($item['library_image'])): ?>
                                    <img src="../<?php echo htmlspecialchars($item['library_image']); ?>" alt="" style="width: 82px; height: 58px; object-fit: cover; border-radius: 4px;">
                                <?php else: ?>
                                    <span class="text-muted small">Not uploaded</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php if (!empty($list_librarian_image)): ?>
                                        <img src="../<?php echo htmlspecialchars($list_librarian_image); ?>" alt="" style="width: 42px; height: 50px; object-fit: cover; border-radius: 4px; margin-right: 10px;">
                                    <?php endif; ?>
                                    <strong><?php echo htmlspecialchars($item['staff_name']); ?></strong>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($item['department']); ?></td>
                            <td><?php echo htmlspecialchars($item['designation']); ?></td>
                            <td><?php echo (int) $item['display_order']; ?></td>
                            <td>
                                <?php if (!empty($item['is_active'])): ?>
                                    <span class="badge badge-success">Visible</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Hidden</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="manage_department_library.php?action=edit&id=<?php echo (int) $item['id']; ?>" class="btn btn-sm btn-primary mb-1"><i class="fas fa-edit"></i> Edit</a>
                                <form method="post" class="d-inline" onsubmit="return confirm('Delete this department library entry?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <button type="submit" name="delete_item" value="<?php echo (int) $item['id']; ?>" class="btn btn-sm btn-danger mb-1"><i class="fas fa-trash"></i> Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function wirePreview(inputId, previewId) {
        var input = document.getElementById(inputId);
        var preview = document.getElementById(previewId);
        if (!input || !preview) {
            return;
        }
        input.addEventListener('change', function (event) {
            var file = event.target.files && event.target.files[0];
            if (file) {
                preview.src = URL.createObjectURL(file);
            }
        });
    }

    wirePreview('library-image-input', 'library-image-preview');
    wirePreview('librarian-image-input', 'librarian-image-preview');

    function wireStaffRepeater(entriesId, buttonId, entrySelector, removeSelector) {
        var entries = document.getElementById(entriesId);
        var addButton = document.getElementById(buttonId);
        if (!entries || !addButton) {
            return;
        }
        addButton.addEventListener('click', function () {
            var entry = entries.querySelector(entrySelector);
            var clone = entry.cloneNode(true);
            clone.querySelectorAll('input').forEach(function (input) {
                input.value = '';
            });
            entries.appendChild(clone);
        });

        entries.addEventListener('click', function (event) {
            var removeButton = event.target.closest(removeSelector);
            if (!removeButton) {
                return;
            }
            var entry = removeButton.closest(entrySelector);
            if (entries.querySelectorAll(entrySelector).length > 1) {
                entry.remove();
            }
        });
    }

    wireStaffRepeater('staff-entries', 'add-staff', '.staff-entry', '.remove-staff');
    wireStaffRepeater('additional-staff-entries', 'add-additional-staff', '.additional-staff-entry', '.remove-additional-staff');
});
</script>

<?php include 'partials/footer.php'; ?>
