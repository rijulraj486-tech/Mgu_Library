<?php
// admin/manage_pages.php
$page_title = 'Manage Pages & CMS';
include 'partials/header.php';

// Safe schema update (fail silently if columns exist)
try {
    $pdo->exec("ALTER TABLE pages ADD COLUMN menu_location VARCHAR(50) DEFAULT NULL");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE pages ADD COLUMN menu_order INT DEFAULT 0");
} catch (Exception $e) {}

// Array of core pages that cannot be deleted or have slugs changed
$core_pages = [
    'about' => 'About the Library',
    'vision-mission' => 'Vision & Mission',
    'library-rules' => 'Library Rules',
    'plagiarism' => 'Plagiarism Support Page',
    'quillbot' => 'QuillBot Premium Page',
    'grammarly' => 'Grammarly Premium Page',
    'membership' => 'Membership Page',
    'services' => 'Services Page',
    'resources' => 'Resources Page',
    'contact' => 'Contact Page',
    'downloads' => 'Downloads Page',
    'gallery' => 'Gallery Page',
    'events' => 'Events Page',
    'news' => 'News Page',
    'library-team' => 'Library Team Page',
    'department-library' => 'Department Library Page'
];

// Ensure core pages exist in the DB
foreach ($core_pages as $c_slug => $c_label) {
    $stmt = $pdo->prepare('SELECT id FROM pages WHERE slug = ? LIMIT 1');
    $stmt->execute([$c_slug]);
    if (!$stmt->fetchColumn()) {
        $pdo->prepare('INSERT INTO pages (slug, title, content) VALUES (?, ?, ?)')->execute([$c_slug, $c_label, '']);
    }
}

// Handling form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    
    if (isset($_POST['update_page']) || isset($_POST['create_page'])) {
        $title = trim($_POST['title'] ?? '');
        $content = mgu_sanitize_rich_html(trim((string) ($_POST['content'] ?? '')));
        $menu_location = trim($_POST['menu_location'] ?? '');
        $menu_order = (int)($_POST['menu_order'] ?? 0);
        
        if ($menu_location === 'none') {
            $menu_location = null;
        }

        if (isset($_POST['create_page'])) {
            $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $title));
            $slug = trim($slug, '-');
            
            if (empty($slug)) {
                admin_redirect('manage_pages.php?error=invalid_title');
            }
            
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM pages WHERE slug = ?');
            $stmt->execute([$slug]);
            if ($stmt->fetchColumn() > 0) {
                // append a random number if slug exists
                $slug .= '-' . rand(100, 999);
            }
            
            $stmt = $pdo->prepare('INSERT INTO pages (slug, title, content, menu_location, menu_order) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$slug, $title, $content, $menu_location, $menu_order]);
            admin_redirect('manage_pages.php?status=created&slug=' . urlencode($slug));
        } else {
            // Update existing page
            $slug = trim($_POST['slug'] ?? '');
            
            if (empty($slug)) {
                admin_redirect('manage_pages.php?error=invalid_slug');
            }

            $stmt = $pdo->prepare('UPDATE pages SET title = ?, content = ?, menu_location = ?, menu_order = ? WHERE slug = ?');
            $stmt->execute([$title, $content, $menu_location, $menu_order, $slug]);
            admin_redirect('manage_pages.php?status=updated&slug=' . urlencode($slug));
        }
    } elseif (isset($_POST['delete_page'])) {
        $slug = $_POST['slug'] ?? '';
        if (!array_key_exists($slug, $core_pages)) {
            $pdo->prepare('DELETE FROM pages WHERE slug = ?')->execute([$slug]);
            admin_redirect('manage_pages.php?status=deleted');
        } else {
            admin_redirect('manage_pages.php?error=cannot_delete_core');
        }
    }
}

// Fetch all pages
$pages = $pdo->query('SELECT * FROM pages ORDER BY title ASC')->fetchAll(PDO::FETCH_ASSOC);

$action = $_GET['action'] ?? 'list';
$edit_slug = $_GET['slug'] ?? '';

$page_to_edit = null;
if ($action === 'edit' && $edit_slug) {
    foreach ($pages as $p) {
        if ($p['slug'] === $edit_slug) {
            $page_to_edit = $p;
            break;
        }
    }
    if (!$page_to_edit) {
        $action = 'list'; // fallback if not found
    }
}

// Map core pages to their actual URLs
$core_urls = [
    'about' => '../about.php#about-mgu',
    'vision-mission' => '../about.php#vision-mission',
    'library-rules' => '../library-rules.php',
    'plagiarism' => '../plagiarism_check.php',
    'quillbot' => '../quillbot_premium.php',
    'grammarly' => '../grammarly_premium.php',
    'membership' => '../membership.php',
    'services' => '../services.php',
    'resources' => '../resources.php',
    'contact' => '../contact.php',
    'downloads' => '../downloads.php',
    'gallery' => '../gallery.php',
    'events' => '../events.php',
    'news' => '../news.php',
    'library-team' => '../about.php#library-team',
    'department-library' => '../department-library.php'
];

// Map for displaying locations nicely
$location_map = [
    'about' => 'About Menu',
    'services' => 'Services Menu',
    'resources' => 'Resources Menu',
    'support' => 'Support Menu'
];

?>

<!-- CSS and JS for Cropper -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css" />

<div class="d-flex justify-content-between align-items-center mt-4 mb-3">
    <h1 class="h3 mb-0 text-gray-800">Pages</h1>
    <?php if ($action === 'list'): ?>
        <a href="manage_pages.php?action=add" class="btn btn-primary shadow-sm"><i class="fa fa-plus fa-sm text-white-50"></i> Add New Page</a>
    <?php endif; ?>
</div>

<p class="mb-4">Create, edit, layout, and manage all pages for the website. You can also assign pages to specific menus.</p>

<?php if (isset($_GET['status']) && $_GET['status'] === 'updated'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        Page updated successfully.
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
<?php elseif (isset($_GET['status']) && $_GET['status'] === 'created'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        New page published successfully.
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
<?php elseif (isset($_GET['status']) && $_GET['status'] === 'deleted'): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        Page deleted successfully.
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
<?php elseif (isset($_GET['error']) && $_GET['error'] === 'cannot_delete_core'): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        Cannot delete a core system page.
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
<?php endif; ?>

<?php if ($action === 'list'): ?>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">All Pages</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                    <thead class="thead-light">
                        <tr>
                            <th>Title</th>
                            <th>Status</th>
                            <th>Menu Location</th>
                            <th width="20%">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pages as $p): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($p['title']); ?></strong>
                                    <div class="small text-muted mt-1">Slug: <?php echo htmlspecialchars($p['slug']); ?></div>
                                </td>
                                <td>
                                    <?php if (array_key_exists($p['slug'], $core_pages)): ?>
                                        <span class="badge badge-secondary">Core Page</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Custom Page</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php 
                                        if (!empty($p['menu_location']) && isset($location_map[$p['menu_location']])) {
                                            echo '<span class="badge badge-info">' . $location_map[$p['menu_location']] . '</span>';
                                        } else {
                                            echo '<span class="text-muted small">None</span>';
                                        }
                                    ?>
                                </td>
                                <td>
                                    <a href="manage_pages.php?action=edit&slug=<?php echo urlencode($p['slug']); ?>" class="btn btn-sm btn-primary mb-1"><i class="fa fa-edit"></i> Edit</a>
                                    
                                    <?php if (!array_key_exists($p['slug'], $core_pages)): ?>
                                        <a href="../page.php?slug=<?php echo urlencode($p['slug']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary mb-1" title="View Page"><i class="fa fa-eye"></i></a>
                                        <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this page permanently?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <input type="hidden" name="delete_page" value="1">
                                            <input type="hidden" name="slug" value="<?php echo htmlspecialchars($p['slug']); ?>">
                                            <button type="submit" class="btn btn-sm btn-danger mb-1" title="Delete"><i class="fa fa-trash"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($pages)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4">No pages found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($action === 'edit' || $action === 'add'): ?>

    <form method="post" id="pageForm">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <?php if ($action === 'edit'): ?>
            <input type="hidden" name="update_page" value="1">
            <input type="hidden" name="slug" value="<?php echo htmlspecialchars($page_to_edit['slug']); ?>">
        <?php else: ?>
            <input type="hidden" name="create_page" value="1">
        <?php endif; ?>

        <div class="row">
            <div class="col-xl-9 col-lg-8">
                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                        <h6 class="m-0 font-weight-bold text-primary"><?php echo $action === 'edit' ? 'Edit Page Content' : 'Add New Page'; ?></h6>
                        <a href="manage_pages.php" class="btn btn-sm btn-secondary">Cancel</a>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="title" class="font-weight-bold">Page Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="title" class="form-control form-control-lg" value="<?php echo htmlspecialchars($page_to_edit['title'] ?? ''); ?>" required placeholder="Enter page title">
                        </div>
                        
                        <?php if ($action === 'edit'): ?>
                            <div class="form-group">
                                <label class="font-weight-bold text-muted small">Permalink (Slug)</label>
                                <div><code class="p-2 bg-light rounded text-dark"><?php echo htmlspecialchars($page_to_edit['slug']); ?></code></div>
                            </div>
                        <?php endif; ?>

                        <div class="form-group mb-0">
                            <label for="content" class="font-weight-bold">Page Content</label>
                            <textarea name="content" id="content" class="form-control rich-page-editor" rows="20"><?php echo htmlspecialchars($page_to_edit['content'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-lg-4">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Publish</h6>
                    </div>
                    <div class="card-body">
                        <button type="submit" class="btn btn-primary btn-block mb-3">
                            <i class="fa fa-save"></i> <?php echo $action === 'edit' ? 'Update Page' : 'Publish Page'; ?>
                        </button>
                        <?php if ($action === 'edit'): ?>
                            <?php 
                                $preview_url = array_key_exists($page_to_edit['slug'], $core_urls) ? $core_urls[$page_to_edit['slug']] : '../page.php?slug=' . urlencode($page_to_edit['slug']);
                            ?>
                            <a href="<?php echo $preview_url; ?>" target="_blank" class="btn btn-outline-secondary btn-block">
                                <i class="fa fa-external-link"></i> Preview / View Page
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Menu Settings</h6>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="menu_location" class="font-weight-bold small">Location</label>
                            <select name="menu_location" id="menu_location" class="form-control">
                                <option value="none">-- Do not show in menu --</option>
                                <option value="about" <?php echo (($page_to_edit['menu_location'] ?? '') === 'about') ? 'selected' : ''; ?>>About Menu</option>
                                <option value="services" <?php echo (($page_to_edit['menu_location'] ?? '') === 'services') ? 'selected' : ''; ?>>Services Menu</option>
                                <option value="resources" <?php echo (($page_to_edit['menu_location'] ?? '') === 'resources') ? 'selected' : ''; ?>>Resources Menu</option>
                                <option value="support" <?php echo (($page_to_edit['menu_location'] ?? '') === 'support') ? 'selected' : ''; ?>>Support Menu</option>
                            </select>
                            <small class="text-muted mt-1 d-block">Select where this page should appear in the navigation dropdowns.</small>
                        </div>
                        <div class="form-group mb-0">
                            <label for="menu_order" class="font-weight-bold small">Order</label>
                            <input type="number" name="menu_order" id="menu_order" class="form-control" value="<?php echo htmlspecialchars($page_to_edit['menu_order'] ?? '0'); ?>">
                            <small class="text-muted mt-1 d-block">Lower numbers appear first.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

<?php endif; ?>

<!-- Image Cropper Modal -->
<div class="modal fade" id="cropperModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Upload, Crop & Insert Image</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="form-group">
            <label>Select Image File</label>
            <input type="file" id="cropperInput" class="form-control-file" accept="image/*">
        </div>
        <div class="img-container" style="max-height: 400px; display:none; background-color: #f8f9fa; border: 1px solid #dee2e6; text-align: center;">
            <img id="cropperImage" src="" style="max-width: 100%; max-height: 400px;">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success" id="btnCropInsert" style="display:none;">Crop & Insert to Page</button>
      </div>
    </div>
  </div>
</div>

<style>
.cke_chrome {
    border-color: #d1d3e2 !important;
    border-radius: 0.35rem;
    overflow: hidden;
    box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15) !important;
}
.cke_top {
    background: #f8f9fc !important;
    border-bottom-color: #d1d3e2 !important;
}
.cke_bottom {
    background: #f8f9fc !important;
    border-top-color: #d1d3e2 !important;
}
.cke_editable {
    font-family: 'Inter', Arial, Helvetica, sans-serif;
    font-size: 16px;
    line-height: 1.8;
}
</style>

<!-- Load Cropper JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
<!-- Load CKEditor full version for advanced layout tools -->
<script src="https://cdn.ckeditor.com/4.22.1/full-all/ckeditor.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof CKEDITOR === 'undefined') return;

    CKEDITOR.disableAutoInline = true;
    var csrfToken = <?php echo json_encode($_SESSION['csrf_token']); ?>;
    var uploadUrl = 'page_image_upload.php?csrf_token=' + encodeURIComponent(csrfToken);

    CKEDITOR.config.versionCheck = false;

    // Register custom plugin for Image Cropper
    CKEDITOR.plugins.add('imagecropper', {
        icons: 'image',
        init: function(editor) {
            editor.ui.addButton('ImageCropper', {
                label: 'Crop & Insert Image',
                command: 'openImageCropper',
                toolbar: 'insert,0',
                icon: 'https://cdn.ckeditor.com/4.22.1/full-all/plugins/image/icons/image.png'
            });
            editor.addCommand('openImageCropper', {
                exec: function(editor) {
                    window.currentEditorForCropper = editor;
                    $('#cropperModal').modal('show');
                }
            });
        }
    });

    document.querySelectorAll('.rich-page-editor').forEach(function (textarea) {
        CKEDITOR.replace(textarea.id, {
            height: 600,
            allowedContent: true,
            extraAllowedContent: '*(*);*{*}',
            contentsCss: ['../css/bootstrap.css', '../css/main.css'],
            uploadUrl: uploadUrl,
            filebrowserImageUploadUrl: uploadUrl,
            filebrowserUploadMethod: 'form',
            extraPlugins: 'image2,justify,panelbutton,colorbutton,colordialog,font,imagecropper',
            removePlugins: 'image',
            pasteFromWordRemoveFontStyles: false,
            pasteFromWordRemoveStyles: false,
            format_tags: 'p;h1;h2;h3;h4;h5;h6;pre;div',
            font_names: 'Inter/Inter, sans-serif;Arial/Arial, Helvetica, sans-serif;Calibri/Calibri, sans-serif;Times New Roman/Times New Roman, Times, serif;Georgia/Georgia, serif;Verdana/Verdana, Geneva, sans-serif;Poppins/Poppins, sans-serif;Montserrat/Montserrat, sans-serif',
            toolbar: [
                { name: 'document', items: ['Source', '-', 'Maximize'] },
                { name: 'clipboard', items: ['Undo', 'Redo', '-', 'PasteText', 'PasteFromWord'] },
                { name: 'styles', items: ['Format', 'Font', 'FontSize'] },
                { name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', '-', 'RemoveFormat'] },
                { name: 'colors', items: ['TextColor', 'BGColor'] },
                { name: 'paragraph', items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock'] },
                { name: 'links', items: ['Link', 'Unlink', 'Anchor'] },
                { name: 'insert', items: ['ImageCropper', 'Image', 'Table', 'HorizontalRule', 'SpecialChar'] },
                { name: 'tools', items: ['ShowBlocks'] }
            ],
            removeButtons: ''
        });
    });

    // Update CKEditor instances before submitting the form
    var form = document.getElementById('pageForm');
    if (form) {
        form.addEventListener('submit', function () {
            for (var instanceName in CKEDITOR.instances) {
                if (Object.prototype.hasOwnProperty.call(CKEDITOR.instances, instanceName)) {
                    CKEDITOR.instances[instanceName].updateElement();
                }
            }
        });
    }

    // Cropper Logic
    var cropper;
    var cropperInput = document.getElementById('cropperInput');
    if (cropperInput) {
        cropperInput.addEventListener('change', function(e) {
            var files = e.target.files;
            var done = function(url) {
                document.getElementById('cropperInput').value = '';
                var image = document.getElementById('cropperImage');
                image.src = url;
                document.querySelector('.img-container').style.display = 'block';
                document.getElementById('btnCropInsert').style.display = 'inline-block';
                if (cropper) {
                    cropper.destroy();
                }
                cropper = new Cropper(image, {
                    viewMode: 1,
                    autoCropArea: 0.8,
                });
            };
            if (files && files.length > 0) {
                var reader = new FileReader();
                reader.onload = function(e) { done(reader.result); };
                reader.readAsDataURL(files[0]);
            }
        });

        document.getElementById('btnCropInsert').addEventListener('click', function() {
            if (!cropper) return;
            cropper.getCroppedCanvas({
                maxWidth: 1920,
                maxHeight: 1920
            }).toBlob(function(blob) {
                var formData = new FormData();
                formData.append('upload', blob, 'cropped.jpg');
                formData.append('csrf_token', csrfToken);
                
                var btn = document.getElementById('btnCropInsert');
                var originalText = btn.innerText;
                btn.innerText = 'Uploading...';
                btn.disabled = true;

                fetch('page_image_upload.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    btn.innerText = originalText;
                    btn.disabled = false;
                    if (data.uploaded) {
                        if (window.currentEditorForCropper) {
                            var imgHtml = '<img src="' + data.url + '" alt="Uploaded Image" style="max-width:100%;" />';
                            var element = CKEDITOR.dom.element.createFromHtml(imgHtml);
                            window.currentEditorForCropper.insertElement(element);
                        }
                        $('#cropperModal').modal('hide');
                        document.querySelector('.img-container').style.display = 'none';
                        btn.style.display = 'none';
                        if (cropper) { cropper.destroy(); cropper = null; }
                    } else {
                        alert('Upload failed: ' + (data.error ? data.error.message : 'Unknown error'));
                    }
                })
                .catch(err => {
                    btn.innerText = originalText;
                    btn.disabled = false;
                    alert('Upload failed.');
                });
            }, 'image/jpeg', 0.85); // 85% quality JPEG
        });
    }
});
</script>

<?php include 'partials/footer.php'; ?>
