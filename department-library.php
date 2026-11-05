<?php
$body_class = 'page-department-library';
$page_meta_title = 'Department Library - MGU Library';
include 'header.php';
require_once __DIR__ . '/config/department_library_module.php';

department_library_ensure_schema($pdo);
department_library_seed_if_empty($pdo);
department_library_sync_official_data($pdo);

$page_data = get_page_content('department-library');
$selected_department = trim($_GET['department'] ?? '');
$stmt = $pdo->query('SELECT * FROM department_library WHERE is_active = 1 ORDER BY display_order ASC, id ASC');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$official_department_data = department_library_official_data();

$departments = [];
foreach ($rows as $row) {
    $name = trim($row['department'] ?? '');
    if ($name === '') {
        continue;
    }
    if (!isset($departments[$name])) {
        $departments[$name] = [
            'department' => $name,
            'description' => '',
            'library_image' => '',
            'library_images' => [],
            'staff' => [],
        ];
    }
    if ($departments[$name]['description'] === '' && !empty($row['description'])) {
        $departments[$name]['description'] = $row['description'];
    }
    if ($departments[$name]['library_image'] === '' && !empty($row['library_image'])) {
        $departments[$name]['library_image'] = $row['library_image'];
    }
    if (empty($departments[$name]['library_images']) && !empty($row['library_images'])) {
        $images = json_decode($row['library_images'], true);
        if (is_array($images)) {
            $departments[$name]['library_images'] = array_values(array_filter($images, 'is_string'));
        }
    }
    $departments[$name]['staff'][] = $row;
}

$required_departments = [
    'School of Behavioural Sciences',
    'School of Biosciences',
    'School of Chemical Sciences',
    'School of Computer Sciences',
    'School of Environmental Sciences',
    'School of Gandhian Thought and Development Studies',
    'School of Indian Legal Thought',
    'School of Letters',
    'School of Management and Business Studies',
    'School of Pedagogical Sciences',
    'School of Pure and Applied Physics',
    'School of International Relations and Politics',
    'School of Social Sciences',
    'School of Tourism Studies',
];

foreach ($required_departments as $department_name) {
    if (!isset($departments[$department_name])) {
        $official_data = $official_department_data[$department_name] ?? null;
        $departments[$department_name] = [
            'department' => $department_name,
            'description' => $official_data['description'] ?? department_library_default_description($department_name),
            'library_image' => $official_data['images'][0] ?? '',
            'library_images' => $official_data['images'] ?? [],
            'staff' => [],
        ];
    }
}

$ordered_departments = [];
foreach ($required_departments as $department_name) {
    $ordered_departments[$department_name] = $departments[$department_name];
    unset($departments[$department_name]);
}
$departments = $ordered_departments + $departments;

$detail = $selected_department !== '' && isset($departments[$selected_department])
    ? $departments[$selected_department]
    : null;

$selected_department_id = $selected_department !== ''
    ? strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($selected_department, ' -')))
    : '';

$library_fallback_images = [
    'img/UL front.jpg',
    'img/lib.jpg',
    'img/lib2.jpg',
    'img/gallery/Library facility/img12.jpg',
    'img/gallery/Library facility/img13.jpg',
    'img/gallery/Library facility/img14.jpg',
    'img/gallery/Library facility/img15.jpg',
    'img/gallery/Library space/lib3.png',
];
?>

<section class="about-banner relative">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">Department Library</h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="about.php"> About</a> <span class="lnr lnr-arrow-right"></span> <a href="department-library.php"> Department Library</a></p>
            </div>
        </div>
    </div>
</section>

<section class="department-library-section section-gap">
    <div class="container">
        <style>
            .department-library-section { background: #f6f8fb; }
            .dept-library-intro { max-width: 940px; margin: 0 auto 46px; text-align: center; }
            .dept-library-kicker { display: inline-flex; align-items: center; gap: 8px; color: #7a4b00; background: #fff4d2; border: 1px solid #f2d487; border-radius: 999px; padding: 7px 14px; font-size: 12px; font-weight: 800; text-transform: uppercase; margin-bottom: 16px; }
            .dept-library-intro h2 { color: #172033; font-size: 38px; line-height: 1.2; font-weight: 900; margin-bottom: 14px; }
            .dept-library-intro p { color: #607083; font-size: 16px; line-height: 1.75; margin-bottom: 0; }
            .dept-onepage-list { display: flex; flex-direction: column; gap: 34px; }
            .dept-feature { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(310px, .85fr); gap: 26px; align-items: start; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 24px; box-shadow: 0 18px 42px rgba(20, 35, 60, 0.08); scroll-margin-top: 110px; }
            .dept-feature:nth-child(even) { grid-template-columns: minmax(310px, .85fr) minmax(0, 1.15fr); }
            .dept-feature:nth-child(even) .dept-feature-content { order: 2; }
            .dept-feature:nth-child(even) .dept-library-visual { order: 1; }
            .dept-feature-content { display: flex; flex-direction: column; justify-content: flex-start; min-width: 0; padding: 2px; }
            .dept-numbered-title { display: grid; grid-template-columns: 58px minmax(0, 1fr); gap: 16px; align-items: center; margin-bottom: 18px; }
            .dept-number { width: 58px; height: 58px; border-radius: 8px; background: #1f3763; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 900; box-shadow: inset 0 -4px 0 rgba(255, 255, 255, 0.12); }
            .dept-numbered-title h3 { color: #172033; font-size: 26px; line-height: 1.25; font-weight: 900; margin: 0; }
            .dept-feature-content p { color: #5c6b7a; font-size: 15px; line-height: 1.75; margin-bottom: 18px; overflow-wrap: break-word; text-align: justify; }
            .dept-librarian-section { border-top: 1px solid #edf1f6; padding-top: 18px; margin-top: 2px; }
            .dept-librarian-section h4 { color: #1f3763; font-size: 17px; font-weight: 900; margin: 0 0 14px; }
            .dept-librarian-list { display: flex; flex-wrap: wrap; gap: 16px; }
            .dept-librarian-mini { width: max-content; min-width: 132px; max-width: 100%; text-align: center; }
            .dept-librarian-mini-photo { width: 96px; height: 112px; margin: 0 auto 9px; border-radius: 8px; background: #edf2f7; overflow: hidden; border: 1px solid #dde7f2; }
            .dept-librarian-mini-photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
            .dept-librarian-mini-placeholder { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: #94a3b8; font-size: 28px; }
            .dept-librarian-mini strong { display: block; color: #1d2433; font-size: 14px; line-height: 1.25; white-space: nowrap; }
            .dept-librarian-mini span { display: block; color: #687789; font-size: 12px; line-height: 1.35; margin-top: 3px; white-space: nowrap; }
            .dept-visual { position: relative; height: 340px; min-height: 340px; border-radius: 8px; overflow: hidden; background: #e9eff7; }
            .dept-visual img { width: 100%; height: 340px; min-height: 340px; object-fit: cover; display: block; transition: transform .25s ease; }
            .dept-feature:hover .dept-visual img { transform: scale(1.03); }
            .dept-visual-gallery { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 3px; height: 340px; min-height: 340px; background: #e9eff7; }
            .dept-visual-gallery img { height: 340px; min-height: 340px; }
            .dept-visual-caption { position: absolute; left: 14px; right: 14px; bottom: 14px; display: flex; align-items: center; gap: 9px; color: #fff; background: rgba(14, 24, 40, .74); border-radius: 8px; padding: 10px 12px; font-size: 13px; font-weight: 800; }
            .dept-image-placeholder { height: 100%; min-height: 310px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 24px; color: #64748b; background: #edf4fb; }
            .dept-image-placeholder i { color: #1f3763; font-size: 36px; margin-bottom: 12px; }
            .dept-library-empty { background: #fff; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 36px; text-align: center; color: #64748b; }
            @media (max-width: 1199px) {
                .dept-feature, .dept-feature:nth-child(even) { grid-template-columns: minmax(0, 1fr) minmax(280px, .8fr); }
                .dept-feature:nth-child(even) .dept-feature-content, .dept-feature:nth-child(even) .dept-library-visual { order: initial; }
            }
            @media (max-width: 767px) {
                .dept-library-intro h2 { font-size: 30px; }
                .dept-feature, .dept-feature:nth-child(even) { grid-template-columns: 1fr; padding: 18px; gap: 18px; }
                .dept-numbered-title { grid-template-columns: 48px minmax(0, 1fr); gap: 12px; }
                .dept-number { width: 48px; height: 48px; font-size: 17px; }
                .dept-numbered-title h3 { font-size: 22px; }
                .dept-visual, .dept-image-placeholder { height: 250px; min-height: 250px; }
                .dept-visual img, .dept-visual-gallery, .dept-visual-gallery img { height: 250px; min-height: 250px; }
                .dept-librarian-mini { min-width: 118px; }
            }
        </style>

        <div class="dept-library-intro">
            <span class="dept-library-kicker"><i class="fa fa-book" aria-hidden="true"></i> School Libraries</span>
            <h2>Department Libraries at a Glance</h2>
            <p>Explore the school and department libraries in one continuous view with staff details, subject-focused library support, and reading-space images.</p>
        </div>

        <?php if (!empty($departments)): ?>
            <div class="dept-onepage-list">
                <?php $department_index = 0; ?>
                <?php foreach ($departments as $department): ?>
                    <?php
                        $department_index++;
                        $library_image = $department['library_image'];
                        $library_images = !empty($department['library_images']) ? $department['library_images'] : [];
                        if (empty($library_images) && $library_image !== '') {
                            $library_images = [$library_image];
                        }
                        if ($library_image === '') {
                            $library_image = $library_fallback_images[($department_index - 1) % count($library_fallback_images)];
                        }
                        if (empty($library_images)) {
                            $library_images = [$library_image];
                        }
                        $description = $department['description'] !== '' ? $department['description'] : department_library_default_description($department['department']);
                    ?>
                    <article class="dept-feature" id="<?php echo htmlspecialchars(strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($department['department'], ' -')))); ?>">
                        <div class="dept-feature-content">
                            <div class="dept-numbered-title">
                                <span class="dept-number"><?php echo str_pad((string) $department_index, 2, '0', STR_PAD_LEFT); ?></span>
                                <h3><?php echo htmlspecialchars($department['department']); ?></h3>
                            </div>
                            <p><?php echo nl2br(htmlspecialchars($description)); ?></p>
                            <div class="dept-librarian-section">
                                <h4>Librarian</h4>
                                <div class="dept-librarian-list">
                                    <?php if (!empty($department['staff'])): ?>
                                        <?php foreach ($department['staff'] as $staff): ?>
                                            <?php $librarian_image = ($staff['librarian_image'] ?? '') !== '' ? $staff['librarian_image'] : ($staff['image'] ?? ''); ?>
                                            <div class="dept-librarian-mini">
                                                <div class="dept-librarian-mini-photo">
                                                    <?php if (!empty($librarian_image)): ?>
                                                        <img src="<?php echo htmlspecialchars($librarian_image); ?>" alt="<?php echo htmlspecialchars($staff['staff_name']); ?>">
                                                    <?php else: ?>
                                                        <span class="dept-librarian-mini-placeholder"><i class="fa fa-user" aria-hidden="true"></i></span>
                                                    <?php endif; ?>
                                                </div>
                                                <strong><?php echo htmlspecialchars($staff['staff_name']); ?></strong>
                                                <span><?php echo htmlspecialchars($staff['designation']); ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="dept-librarian-mini">
                                            <div class="dept-librarian-mini-photo">
                                                <span class="dept-librarian-mini-placeholder"><i class="fa fa-user" aria-hidden="true"></i></span>
                                            </div>
                                            <strong>Details will be updated soon.</strong>
                                            <span>Department library staff</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="dept-visual dept-library-visual">
                            <?php if (!empty($library_images)): ?>
                                <?php if (count($library_images) > 1): ?>
                                    <div class="dept-visual-gallery">
                                        <?php foreach ($library_images as $image_index => $image): ?>
                                            <img src="<?php echo htmlspecialchars($image); ?>" alt="<?php echo htmlspecialchars($department['department']); ?> library image <?php echo $image_index + 1; ?>">
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <img src="<?php echo htmlspecialchars($library_images[0]); ?>" alt="<?php echo htmlspecialchars($department['department']); ?> library">
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="dept-image-placeholder">
                                    <i class="fa fa-book" aria-hidden="true"></i>
                                    <strong>Library image will be updated soon.</strong>
                                </div>
                            <?php endif; ?>
                            <div class="dept-visual-caption"><i class="fa fa-university" aria-hidden="true"></i> Department library</div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="dept-library-empty">Department library details are being updated.</div>
        <?php endif; ?>

        <?php if ($selected_department_id !== ''): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    var selectedDepartment = document.getElementById('<?php echo htmlspecialchars($selected_department_id, ENT_QUOTES); ?>');
                    if (selectedDepartment) {
                        selectedDepartment.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            </script>
        <?php endif; ?>
    </div>
</section>

<?php include 'footer.php'; ?>
