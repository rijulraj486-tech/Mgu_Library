<?php
// admin/index.php
$page_title = 'Admin Dashboard';
include 'partials/header.php';
require_once '../config/grammarly_applications.php';
require_once '../config/staff_module.php';
require_once '../config/new_arrivals_module.php';

try {
    ensure_grammarly_applications_table($pdo);
} catch (PDOException $exception) {
    error_log('Grammarly application schema check failed: ' . $exception->getMessage());
}
try {
    ensure_new_arrivals_table($pdo);
} catch (PDOException $exception) {
    error_log('New arrivals schema check failed: ' . $exception->getMessage());
}

$page_count = (int) $pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn();
$event_count = (int) $pdo->query('SELECT COUNT(*) FROM calendar_events')->fetchColumn();
$news_count = (int) $pdo->query('SELECT COUNT(*) FROM news')->fetchColumn();
$gallery_count = (int) $pdo->query('SELECT COUNT(*) FROM gallery')->fetchColumn();
$system_count = (int) $pdo->query('SELECT COUNT(*) FROM systems')->fetchColumn();
$service_count = (int) $pdo->query('SELECT COUNT(*) FROM services')->fetchColumn();
$membership_count = (int) $pdo->query('SELECT COUNT(*) FROM library_membership')->fetchColumn();
$staff_count = (int) $pdo->query('SELECT COUNT(*) FROM staff')->fetchColumn();
$staff_recommendation_count = (int) $pdo->query('SELECT COUNT(*) FROM application_review')->fetchColumn();
$staff_message_count = (int) $pdo->query("SELECT COUNT(*) FROM messages WHERE receiver_type = 'admin' AND status = 'Unread'")->fetchColumn();
$grammarly_count = (int) $pdo->query('SELECT COUNT(*) FROM grammarly_applications')->fetchColumn();
$resource_count = (int) $pdo->query('SELECT COUNT(*) FROM resources')->fetchColumn();
$team_count = (int) $pdo->query('SELECT COUNT(*) FROM team')->fetchColumn();
$timing_count = (int) $pdo->query('SELECT COUNT(*) FROM library_hours')->fetchColumn();
$new_arrival_count = (int) $pdo->query('SELECT COUNT(*) FROM new_arrivals')->fetchColumn();

$pending_memberships = (int) $pdo->query("SELECT COUNT(*) FROM library_membership WHERE status = 'Pending' OR status IS NULL OR status = ''")->fetchColumn();
$under_review_memberships = (int) $pdo->query("SELECT COUNT(*) FROM library_membership WHERE status = 'Under Review'")->fetchColumn();
$recommended_memberships = (int) $pdo->query("SELECT COUNT(*) FROM library_membership WHERE status IN ('Recommended Approval', 'Recommended Rejection')")->fetchColumn();
$approved_memberships = (int) $pdo->query("SELECT COUNT(*) FROM library_membership WHERE status = 'Approved'")->fetchColumn();
$declined_memberships = (int) $pdo->query("SELECT COUNT(*) FROM library_membership WHERE status = 'Declined'")->fetchColumn();
$closed_memberships = (int) $pdo->query("SELECT COUNT(*) FROM library_membership WHERE status = 'Closed'")->fetchColumn();
$pending_grammarly = (int) $pdo->query("SELECT COUNT(*) FROM grammarly_applications WHERE status = 'Pending' OR status IS NULL OR status = ''")->fetchColumn();

$upcoming_events = (int) $pdo->query("SELECT COUNT(*) FROM calendar_events WHERE event_date >= CURDATE()")->fetchColumn();
$featured_events = (int) $pdo->query("SELECT COUNT(*) FROM calendar_events WHERE is_featured = 1 AND event_date >= CURDATE()")->fetchColumn();
$visible_systems = (int) $pdo->query("SELECT COUNT(*) FROM systems WHERE show_on_homepage = 1")->fetchColumn();

$recent_memberships = $pdo->query("SELECT id, name, email, membership_type, status FROM library_membership ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$recent_grammarly = $pdo->query("SELECT id, name, department, membership, status FROM grammarly_applications ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$recent_news = $pdo->query("SELECT id, title, created_at FROM news ORDER BY created_at DESC, id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$recent_events = $pdo->query("SELECT id, title, event_date, event_time, location, is_featured FROM calendar_events WHERE event_date >= CURDATE() ORDER BY event_date ASC, event_time ASC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
if (empty($recent_events)) {
    $recent_events = $pdo->query("SELECT id, title, event_date, event_time, location, is_featured FROM calendar_events ORDER BY event_date DESC, event_time DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
}

$dashboard_groups = [
    'Patron & Access' => [
        ['label' => 'Memberships', 'count' => $membership_count, 'icon' => 'fas fa-id-card', 'class' => 'dashboard-card-warning', 'link' => 'manage_memberships.php', 'action' => 'Review Applications'],
        ['label' => 'Grammarly Forms', 'count' => $grammarly_count, 'icon' => 'fas fa-spell-check', 'class' => 'dashboard-card-info', 'link' => 'manage_grammarly.php', 'action' => 'Review Grammarly'],
    ],
    'Library Collections & Services' => [
        ['label' => 'Resources', 'count' => $resource_count, 'icon' => 'fas fa-book-open', 'class' => 'dashboard-card-teal', 'link' => 'manage_resources.php', 'action' => 'Manage Resources'],
        ['label' => 'New Arrivals', 'count' => $new_arrival_count, 'icon' => 'fas fa-book-reader', 'class' => 'dashboard-card-warning', 'link' => 'manage_new_arrivals.php', 'action' => 'Manage New Arrivals'],
        ['label' => 'Services', 'count' => $service_count, 'icon' => 'fas fa-concierge-bell', 'class' => 'dashboard-card-primary', 'link' => 'manage_services.php', 'action' => 'Manage Services'],
        ['label' => 'Supporting Systems', 'count' => $system_count, 'icon' => 'fas fa-laptop-code', 'class' => 'dashboard-card-danger', 'link' => 'manage_systems.php', 'action' => 'Manage Systems'],
    ],
    'Public Engagement' => [
        ['label' => 'Events', 'count' => $event_count, 'icon' => 'fas fa-calendar-check', 'class' => 'dashboard-card-info', 'link' => 'manage_calendar.php', 'action' => 'Manage Events'],
        ['label' => 'News Items', 'count' => $news_count, 'icon' => 'fas fa-newspaper', 'class' => 'dashboard-card-secondary', 'link' => 'manage_news.php', 'action' => 'Manage News'],
        ['label' => 'Gallery Images', 'count' => $gallery_count, 'icon' => 'fas fa-images', 'class' => 'dashboard-card-success', 'link' => 'manage_albums.php', 'action' => 'Manage Gallery'],
        ['label' => 'Website Pages', 'count' => $page_count, 'icon' => 'fas fa-globe', 'class' => 'dashboard-card-dark', 'link' => 'manage_pages.php', 'action' => 'Edit Pages'],
    ],
    'Library Administration' => [
        ['label' => 'Staff Accounts', 'count' => $staff_count, 'icon' => 'fas fa-users-cog', 'class' => 'dashboard-card-dark', 'link' => 'manage_staff.php', 'action' => 'Manage Staff'],
        ['label' => 'Staff Recommendations', 'count' => $staff_recommendation_count, 'icon' => 'fas fa-clipboard-check', 'class' => 'dashboard-card-success', 'link' => 'staff_recommendations.php', 'action' => 'Review Approvals'],
        ['label' => 'Staff Messages', 'count' => $staff_message_count, 'icon' => 'fas fa-envelope', 'class' => 'dashboard-card-secondary', 'link' => 'staff_messages.php', 'action' => 'Open Inbox'],
    ]
];

$quick_links = [
    ['label' => 'Homepage', 'icon' => 'fas fa-home', 'link' => '../index.php'],
    ['label' => 'Public News', 'icon' => 'fas fa-newspaper', 'link' => '../news.php'],
    ['label' => 'Calendar', 'icon' => 'fas fa-calendar-day', 'link' => '../calendar.php'],
    ['label' => 'Resources Catalog', 'icon' => 'fas fa-book', 'link' => '../resources.php'],
    ['label' => 'Research Support', 'icon' => 'fas fa-flask', 'link' => '../research-support.php'],
];

$manager_links = [
    ['label' => 'Manage Memberships', 'desc' => 'Review, approve, or decline library memberships.', 'icon' => 'fas fa-user-check', 'link' => 'manage_memberships.php'],
    ['label' => 'Manage Staff', 'desc' => 'Control operational access and staff roles.', 'icon' => 'fas fa-user-shield', 'link' => 'manage_staff.php'],
    ['label' => 'Staff Reviews', 'desc' => 'Finalize decisions from staff recommendations.', 'icon' => 'fas fa-clipboard-check', 'link' => 'staff_recommendations.php'],
    ['label' => 'Staff Messages', 'desc' => 'Communicate securely with library staff.', 'icon' => 'fas fa-envelope', 'link' => 'staff_messages.php'],
    ['label' => 'Manage Grammarly', 'desc' => 'Handle Grammarly Premium access requests.', 'icon' => 'fas fa-spell-check', 'link' => 'manage_grammarly.php'],
    ['label' => 'Manage News', 'desc' => 'Update the homepage ticker and announcements.', 'icon' => 'fas fa-bullhorn', 'link' => 'manage_news.php'],
    ['label' => 'Manage Events', 'desc' => 'Control the library calendar and featured events.', 'icon' => 'fas fa-calendar-check', 'link' => 'manage_calendar.php'],
    ['label' => 'Manage Resources', 'desc' => 'Update the digital and print resource catalog.', 'icon' => 'fas fa-book', 'link' => 'manage_resources.php'],
    ['label' => 'New Arrivals', 'desc' => 'Add books and covers to the homepage New Arrivals carousel.', 'icon' => 'fas fa-book-reader', 'link' => 'manage_new_arrivals.php'],
];
?>

<div class="dashboard-shell">
    <section class="dashboard-hero mb-4" style="background: linear-gradient(135deg, #1e3a5f 0%, #112236 48%, #4a6fa5 100%); border-left: 6px solid #d4af37;">
        <div class="dashboard-hero-content">
            <span class="dashboard-kicker text-warning"><i class="fas fa-book-reader mr-1"></i> MGU Library Administration</span>
            <h1 style="font-family: 'Playfair Display', serif;">Welcome back, <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></h1>
            <p>Your central command center for managing library resources, patron memberships, public outreach, and staff operations. Stay organized and keep the library running smoothly.</p>
        </div>
        <div class="dashboard-hero-actions">
            <a href="../index.php" class="btn btn-light shadow-sm" target="_blank" rel="noopener"><i class="fas fa-external-link-alt mr-2"></i>Visit Library Site</a>
            <a href="manage_memberships.php" class="btn btn-warning shadow-sm"><i class="fas fa-user-clock mr-2"></i>Patron Requests</a>
            <a href="logout.php" class="btn btn-outline-light"><i class="fas fa-sign-out-alt mr-2"></i>Logout</a>
        </div>
    </section>

    <section class="dashboard-alert-grid mb-4">
        <div class="dashboard-panel dashboard-attention-panel border-warning" style="border-left: 4px solid #ffc107;">
            <div class="dashboard-panel-head">
                <div>
                    <span class="dashboard-kicker text-warning">Requires Attention</span>
                    <h3>Priority Action Items</h3>
                </div>
            </div>
            <div class="dashboard-mini-stats">
                <a href="manage_memberships.php" class="mini-stat-card">
                    <strong style="font-size: 1.1rem; color: #253242; line-height: 1.2;">Pending Memberships</strong>
                    <span class="text-warning" style="font-size: 1rem; font-weight: bold; margin-top: 4px;">Count: <?php echo $pending_memberships; ?></span>
                </a>
                <a href="staff_recommendations.php" class="mini-stat-card">
                    <strong style="font-size: 1.1rem; color: #253242; line-height: 1.2;">Staff Recommendations</strong>
                    <span class="text-info" style="font-size: 1rem; font-weight: bold; margin-top: 4px;">Count: <?php echo $recommended_memberships; ?></span>
                </a>
                <a href="staff_messages.php" class="mini-stat-card">
                    <strong style="font-size: 1.1rem; color: #253242; line-height: 1.2;">Unread Messages</strong>
                    <span class="text-danger" style="font-size: 1rem; font-weight: bold; margin-top: 4px;">Count: <?php echo $staff_message_count; ?></span>
                </a>
                <a href="manage_grammarly.php" class="mini-stat-card">
                    <strong style="font-size: 1.1rem; color: #253242; line-height: 1.2;">Pending Grammarly</strong>
                    <span class="text-primary" style="font-size: 1rem; font-weight: bold; margin-top: 4px;">Count: <?php echo $pending_grammarly; ?></span>
                </a>
            </div>
        </div>

        <div class="dashboard-panel dashboard-membership-panel border-info" style="border-left: 4px solid #17a2b8;">
            <div class="dashboard-panel-head">
                <div>
                    <span class="dashboard-kicker text-info">Patron Overview</span>
                    <h3>Membership Status</h3>
                </div>
                <a href="manage_memberships.php" class="btn btn-sm btn-outline-info">Manage Patrons</a>
            </div>
            <div class="dashboard-status-row mt-3">
                <span class="status-pill pending px-3 py-2"><i class="fas fa-clock mr-1"></i> <?php echo $pending_memberships; ?> Pending</span>
                <span class="status-pill under-review px-3 py-2"><i class="fas fa-search mr-1"></i> <?php echo $under_review_memberships; ?> Under Review</span>
                <span class="status-pill approved px-3 py-2" style="background:#cce5ff; color:#004085;"><i class="fas fa-thumbs-up mr-1"></i> <?php echo $recommended_memberships; ?> Recommended</span>
                <span class="status-pill approved px-3 py-2"><i class="fas fa-check-circle mr-1"></i> <?php echo $approved_memberships; ?> Approved</span>
                <span class="status-pill declined px-3 py-2"><i class="fas fa-times-circle mr-1"></i> <?php echo $declined_memberships; ?> Declined</span>
            </div>
        </div>
    </section>

    <?php foreach ($dashboard_groups as $group_name => $cards): ?>
    <div class="mb-4">
        <h4 class="mb-3 text-secondary" style="font-weight: 600; font-size: 1.1rem; border-bottom: 2px solid #e9ecef; padding-bottom: 8px;">
            <?php echo htmlspecialchars($group_name); ?>
        </h4>
        <section class="dashboard-stat-grid">
            <?php foreach ($cards as $card): ?>
                <a href="<?php echo htmlspecialchars($card['link']); ?>" class="dashboard-stat-card <?php echo htmlspecialchars($card['class']); ?>">
                    <div class="dashboard-stat-top">
                        <span class="dashboard-stat-icon"><i class="<?php echo htmlspecialchars($card['icon']); ?>"></i></span>
                        <span class="dashboard-stat-action"><i class="fas fa-arrow-right"></i></span>
                    </div>
                    <div class="dashboard-stat-label" style="font-size: 1.4rem; font-weight: 700; line-height: 1.2; margin-bottom: 0.5rem; color: #fff;"><?php echo htmlspecialchars($card['label']); ?></div>
                    <div class="dashboard-stat-number" style="font-size: 1.1rem; font-weight: 500; opacity: 0.9; color: #fff;">Count: <?php echo (int) $card['count']; ?></div>
                </a>
            <?php endforeach; ?>
        </section>
    </div>
    <?php endforeach; ?>

    <section class="dashboard-content-grid mb-4">
        <div class="dashboard-panel shadow-sm">
            <div class="dashboard-panel-head border-bottom pb-2">
                <div>
                    <span class="dashboard-kicker">Latest Applications</span>
                    <h3>Recent Memberships</h3>
                </div>
                <a href="manage_memberships.php" class="btn btn-sm btn-outline-secondary">View All</a>
            </div>
            <?php if (!empty($recent_memberships)): ?>
                <div class="dashboard-list mt-3">
                    <?php foreach ($recent_memberships as $item): ?>
                        <?php $status = trim((string) ($item['status'] ?? 'Pending')); ?>
                        <?php $status_class = strtolower($status ?: 'pending'); ?>
                        <div class="dashboard-list-item bg-white border-light shadow-sm mb-2 rounded">
                            <div class="d-flex align-items-center">
                                <div class="mr-3 text-secondary" style="font-size: 1.5rem;"><i class="fas fa-user-graduate"></i></div>
                                <div>
                                    <strong class="d-block text-dark"><?php echo htmlspecialchars($item['name'] ?: 'Applicant #' . $item['id']); ?></strong>
                                    <div class="text-muted small"><?php echo htmlspecialchars($item['membership_type'] ?: 'Membership'); ?><?php echo !empty($item['email']) ? ' | ' . htmlspecialchars($item['email']) : ''; ?></div>
                                </div>
                            </div>
                            <div class="dashboard-list-actions">
                                <span class="status-pill <?php echo htmlspecialchars($status_class); ?>"><?php echo htmlspecialchars($status ?: 'Pending'); ?></span>
                                <a href="edit_membership.php?id=<?php echo (int) $item['id']; ?>" class="btn btn-sm btn-light border"><i class="fas fa-external-link-alt"></i></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-light border mt-3 mb-0">No membership applications found.</div>
            <?php endif; ?>
        </div>

        <div class="dashboard-panel shadow-sm">
            <div class="dashboard-panel-head border-bottom pb-2">
                <div>
                    <span class="dashboard-kicker">Digital Writing Tools</span>
                    <h3>Recent Grammarly Requests</h3>
                </div>
                <a href="manage_grammarly.php" class="btn btn-sm btn-outline-secondary">View All</a>
            </div>
            <?php if (!empty($recent_grammarly)): ?>
                <div class="dashboard-list mt-3">
                    <?php foreach ($recent_grammarly as $item): ?>
                        <?php $status = trim((string) ($item['status'] ?? 'Pending')); ?>
                        <?php $status_class = strtolower($status ?: 'pending'); ?>
                        <div class="dashboard-list-item bg-white border-light shadow-sm mb-2 rounded">
                            <div class="d-flex align-items-center">
                                <div class="mr-3 text-secondary" style="font-size: 1.5rem;"><i class="fas fa-spell-check"></i></div>
                                <div>
                                    <strong class="d-block text-dark"><?php echo htmlspecialchars($item['name'] ?: 'Applicant #' . $item['id']); ?></strong>
                                    <div class="text-muted small"><?php echo htmlspecialchars($item['department'] ?: 'Department not given'); ?><?php echo !empty($item['membership']) ? ' | ' . htmlspecialchars($item['membership']) : ''; ?></div>
                                </div>
                            </div>
                            <div class="dashboard-list-actions">
                                <span class="status-pill <?php echo htmlspecialchars($status_class); ?>"><?php echo htmlspecialchars($status ?: 'Pending'); ?></span>
                                <a href="manage_grammarly.php" class="btn btn-sm btn-light border"><i class="fas fa-external-link-alt"></i></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-light border mt-3 mb-0">No Grammarly applications found.</div>
            <?php endif; ?>
        </div>
    </section>

    <section class="dashboard-content-grid mb-4">
        <div class="dashboard-panel shadow-sm">
            <div class="dashboard-panel-head border-bottom pb-2">
                <div>
                    <span class="dashboard-kicker">Library Schedule</span>
                    <h3>Upcoming Events</h3>
                </div>
                <a href="manage_calendar.php" class="btn btn-sm btn-outline-secondary">Manage Calendar</a>
            </div>
            <?php if (!empty($recent_events)): ?>
                <div class="dashboard-list mt-3">
                    <?php foreach ($recent_events as $event): ?>
                        <div class="dashboard-list-item bg-white border-light shadow-sm mb-2 rounded">
                            <div class="d-flex align-items-center">
                                <div class="mr-3 text-info" style="font-size: 1.5rem;"><i class="fas fa-calendar-day"></i></div>
                                <div>
                                    <strong class="d-block text-dark"><?php echo htmlspecialchars($event['title']); ?></strong>
                                    <div class="text-muted small">
                                        <i class="far fa-clock mr-1"></i> <?php echo htmlspecialchars(date('M j, Y', strtotime($event['event_date']))); ?>
                                        <?php if (!empty($event['event_time'])): ?>
                                            | <?php echo htmlspecialchars(date('g:i A', strtotime($event['event_time']))); ?>
                                        <?php endif; ?>
                                        <?php if (!empty($event['location'])): ?>
                                            | <i class="fas fa-map-marker-alt mx-1"></i> <?php echo htmlspecialchars($event['location']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="dashboard-list-actions">
                                <?php if (!empty($event['is_featured'])): ?>
                                    <span class="badge badge-warning"><i class="fas fa-star"></i> Featured</span>
                                <?php endif; ?>
                                <a href="edit_calendar.php?id=<?php echo (int) $event['id']; ?>" class="btn btn-sm btn-light border"><i class="fas fa-edit"></i></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-light border mt-3 mb-0">No events are currently scheduled.</div>
            <?php endif; ?>
        </div>

        <div class="dashboard-panel shadow-sm">
            <div class="dashboard-panel-head border-bottom pb-2">
                <div>
                    <span class="dashboard-kicker">Library Announcements</span>
                    <h3>Recent News</h3>
                </div>
                <a href="manage_news.php" class="btn btn-sm btn-outline-secondary">Manage News</a>
            </div>
            <?php if (!empty($recent_news)): ?>
                <div class="dashboard-list mt-3">
                    <?php foreach ($recent_news as $news): ?>
                        <div class="dashboard-list-item bg-white border-light shadow-sm mb-2 rounded">
                            <div class="d-flex align-items-center">
                                <div class="mr-3 text-secondary" style="font-size: 1.5rem;"><i class="fas fa-bullhorn"></i></div>
                                <div>
                                    <strong class="d-block text-dark"><?php echo htmlspecialchars($news['title']); ?></strong>
                                    <div class="text-muted small">
                                        <i class="far fa-calendar-alt mr-1"></i> <?php echo !empty($news['created_at']) ? htmlspecialchars(date('M j, Y', strtotime($news['created_at']))) : 'Recent item'; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="dashboard-list-actions">
                                <a href="../news_detail.php?id=<?php echo (int) $news['id']; ?>" class="btn btn-sm btn-light border" target="_blank" rel="noopener" title="Preview"><i class="fas fa-eye"></i></a>
                                <a href="edit_news.php?id=<?php echo (int) $news['id']; ?>" class="btn btn-sm btn-light border" title="Edit"><i class="fas fa-edit"></i></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-light border mt-3 mb-0">No news items have been published yet.</div>
            <?php endif; ?>
        </div>
    </section>

    <section class="dashboard-panel shadow-sm mb-4 border-top border-primary" style="border-width: 4px !important;">
        <div class="dashboard-panel-head">
            <div>
                <span class="dashboard-kicker text-primary">Content Managers</span>
                <h3>Quick Access Tools</h3>
            </div>
        </div>
        <div class="dashboard-manager-grid mt-3">
            <?php foreach ($manager_links as $manager): ?>
                <a href="<?php echo htmlspecialchars($manager['link']); ?>" class="dashboard-manager-card bg-light border-0 shadow-sm transition-hover">
                    <span class="dashboard-manager-icon bg-white text-primary shadow-sm"><i class="<?php echo htmlspecialchars($manager['icon']); ?>"></i></span>
                    <div>
                        <strong class="text-dark"><?php echo htmlspecialchars($manager['label']); ?></strong>
                        <p class="text-muted small mb-0 mt-1"><?php echo htmlspecialchars($manager['desc']); ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="dashboard-footer-note mt-4 p-3 bg-light rounded text-center border">
            <span class="text-muted"><i class="fas fa-info-circle mr-1"></i> Additional settings available in the sidebar:</span>
            <strong class="mx-1"><?php echo $team_count; ?></strong> Team Profiles &nbsp;|&nbsp;
            <strong class="mx-1"><?php echo $timing_count; ?></strong> Library Hours &nbsp;|&nbsp;
            <a href="manage_albums.php" class="text-decoration-none">Manage Gallery</a>
        </div>
    </section>
</div>

<style>
    .transition-hover:hover {
        transform: translateY(-3px);
        box-shadow: 0 .5rem 1rem rgba(0,0,0,.15)!important;
    }
    .dashboard-manager-card {
        padding: 1.5rem;
        border-radius: 12px;
    }
    .dashboard-manager-icon {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        margin-right: 1rem;
    }
</style>

<?php include 'partials/footer.php'; ?>
