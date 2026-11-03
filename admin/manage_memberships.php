<?php

$page_title = 'Membership Management';
include 'partials/header.php';
require_once __DIR__ . '/membership_admin_helper.php';

$counts = fetch_membership_counts($pdo);
$membership_desks = [
    ['type' => 'Temporary', 'page' => 'manage_temporary_memberships.php', 'icon' => 'fa-user-clock'],
    ['type' => 'Student Membership', 'page' => 'manage_student_memberships.php', 'icon' => 'fa-graduation-cap'],
    ['type' => 'Faculty Membership', 'page' => 'manage_faculty_memberships.php', 'icon' => 'fa-chalkboard-teacher'],
    ['type' => 'Research Scholar Membership', 'page' => 'manage_research_scholar_memberships.php', 'icon' => 'fa-flask'],
    ['type' => 'Non-Teaching Staff Membership', 'page' => 'manage_non_teaching_staff_memberships.php', 'icon' => 'fa-briefcase'],
    ['type' => 'Graduate Membership', 'page' => 'manage_graduate_memberships.php', 'icon' => 'fa-certificate'],
    ['type' => 'DASP Membership', 'page' => 'manage_dasp_memberships.php', 'icon' => 'fa-book'],
    ['type' => 'Institutional Membership', 'page' => 'manage_institutional_memberships.php', 'icon' => 'fa-university'],
];
$total_membership_applications = array_sum(array_map(static function ($desk) use ($counts) {
    return (int) ($counts[$desk['type']] ?? 0);
}, $membership_desks));
$recent_stmt = $pdo->query('SELECT id, membership_type, name, category, status, created_at FROM library_membership ORDER BY id DESC LIMIT 8');
$recent_memberships = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<style>
.membership-hub {
    display: flex;
    flex-direction: column;
    gap: 26px;
}

.hub-hero,
.hub-panel,
.hub-type-card {
    background: #fff;
    border: 1px solid #e6ebf2;
    border-radius: 22px;
    box-shadow: 0 20px 42px -34px rgba(15, 23, 42, 0.28);
}

.hub-hero {
    display: grid;
    grid-template-columns: minmax(0, 1.6fr) minmax(280px, 0.9fr);
    gap: 28px;
    padding: 32px;
    align-items: start;
}

.hub-hero-content {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.hub-eyebrow {
    display: inline-flex;
    align-items: center;
    width: fit-content;
    padding: 7px 12px;
    border-radius: 999px;
    background: #eef5ff;
    color: #1e4f93;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}

.hub-hero h1 {
    margin: 0;
    color: #102743;
    font-size: 2.15rem;
    font-weight: 700;
}

.hub-hero p {
    margin: 0;
    color: #576578;
    line-height: 1.7;
}

.hub-status-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.hub-pill {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-height: 110px;
    padding: 18px;
    border-radius: 18px;
    background: linear-gradient(180deg, #f8fbff 0%, #f3f7fc 100%);
    border: 1px solid #d8e0ea;
    color: #223247;
}

.hub-pill strong {
    font-size: 1.9rem;
    line-height: 1;
}

.hub-pill span {
    color: #5a6a7d;
    font-weight: 600;
}

.hub-panel-head {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 18px;
}

.hub-panel-head h3 {
    margin: 0;
}

.hub-panel-head p {
    margin: 8px 0 0;
}

.hub-panel-kicker {
    display: inline-flex;
    align-items: center;
    padding: 8px 12px;
    border-radius: 999px;
    background: #f1f6fc;
    border: 1px solid #d7e3f1;
    color: #264668;
    font-weight: 600;
}

.hub-koha-export {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    padding: 22px 26px;
    background: linear-gradient(135deg, #f5faff 0%, #eef6ff 100%);
    border-color: #c9ddef;
}

.hub-koha-export-copy {
    max-width: 760px;
}

.hub-koha-export-copy h3 {
    margin-bottom: 8px;
}

.hub-koha-export-copy p {
    margin: 0;
    color: #576578;
    line-height: 1.6;
}

.hub-type-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 24px;
}

.hub-type-card {
    display: flex;
    flex-direction: column;
    gap: 18px;
    padding: 26px;
    text-decoration: none;
    color: inherit;
    transition: transform 0.25s ease, box-shadow 0.25s ease;
}

.hub-type-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 24px 44px -34px rgba(15, 23, 42, 0.34);
}

.hub-type-icon {
    width: 54px;
    height: 54px;
    border-radius: 18px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.hub-type-card.temporary .hub-type-icon {
    background: #fff4d6;
    color: #946200;
}

.hub-type-card .hub-type-icon {
    background: #eef5ff;
    color: #155b80;
}

.hub-type-card.permanent .hub-type-icon {
    background: #dff3ff;
    color: #155b80;
}

.hub-type-card h2 {
    margin: 0;
    color: #102743;
    font-size: 1.45rem;
    font-weight: 700;
}

.hub-type-card p {
    margin: 0;
    color: #586679;
    line-height: 1.7;
}

.hub-type-arrow {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #183153;
    font-weight: 700;
}

.hub-type-stats {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.hub-type-stat {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 12px;
    border-radius: 999px;
    background: #f8fafc;
    border: 1px solid #dde6f1;
    color: #243549;
    font-weight: 600;
}

.hub-panel {
    padding: 26px;
}

.hub-panel h3 {
    margin: 0;
    color: #102743;
    font-size: 1.3rem;
    font-weight: 700;
}

.hub-table thead th {
    background: #102743;
    color: #fff;
    border-color: #102743;
    vertical-align: middle;
}

.hub-table tbody tr:hover {
    background: #f8fbff;
}

.hub-table td {
    vertical-align: middle;
}

.hub-table .btn {
    white-space: nowrap;
}

.status-chip {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 8px 12px;
    border-radius: 999px;
    font-size: 0.85rem;
    font-weight: 700;
}

.status-chip.pending {
    background: #fff3cd;
    color: #7a5b00;
}

.status-chip.approved {
    background: #d4edda;
    color: #1e7e34;
}

.status-chip.declined {
    background: #e2e3e5;
    color: #4b5563;
}

.status-chip.closed {
    background: #f8d7da;
    color: #a71d2a;
}

@media (max-width: 991px) {
    .hub-hero {
        grid-template-columns: 1fr;
    }

    .hub-status-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .hub-type-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 575px) {
    .hub-status-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="membership-hub">
    <section class="hub-hero">
        <div class="hub-hero-content">
            <span class="hub-eyebrow">Admin Membership Desk</span>
            <h1>Membership Management</h1>
            <p>Applications are organized by all eight membership categories. Open a category to review its records, complete Koha actions, send updates, and manage individual applications.</p>
        </div>
        <div class="hub-status-grid">
            <div class="hub-pill"><strong><?php echo $total_membership_applications; ?></strong><span>All Applications</span></div>
            <div class="hub-pill"><strong>8</strong><span>Membership Categories</span></div>
            <div class="hub-pill"><strong><?php echo (int) ($counts['Pending'] ?? 0); ?></strong><span>Pending Review</span></div>
            <div class="hub-pill"><strong><?php echo (int) ($counts['Approved'] ?? 0); ?></strong><span>Approved Records</span></div>
        </div>
    </section>

    <section class="hub-panel hub-koha-export">
        <div class="hub-koha-export-copy">
            <h3>Bulk Koha CSV Export</h3>
            <p>Download one CSV containing every membership application across all categories. Its header and column order exactly match this library's Koha patron-import starter CSV. The website application identifier is included in Koha's <code>sort1</code> and <code>userid</code> fields for the returned-file matching process.</p>
        </div>
        <form method="post" action="membership_koha_export.php" class="mb-0">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="export_all_memberships" value="1">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-file-csv mr-1"></i> Download All Memberships CSV
            </button>
        </form>
    </section>

    <section class="hub-type-grid">
        <?php foreach ($membership_desks as $desk): ?>
            <a href="<?php echo htmlspecialchars($desk['page']); ?>" class="hub-type-card">
                <span class="hub-type-icon"><i class="fas <?php echo htmlspecialchars($desk['icon']); ?>"></i></span>
                <h2><?php echo htmlspecialchars($desk['type']); ?></h2>
                <p>Review <?php echo htmlspecialchars(strtolower($desk['type'])); ?> applications, manage their status, and use the category-specific Koha, receipt, and email tools.</p>
                <div class="hub-type-stats">
                    <span class="hub-type-stat"><strong><?php echo (int) ($counts[$desk['type']] ?? 0); ?></strong> Applications</span>
                </div>
                <span class="hub-type-arrow">Open Membership Desk <i class="fas fa-arrow-right"></i></span>
            </a>
        <?php endforeach; ?>
    </section>

    <section class="hub-panel">
        <div class="hub-panel-head">
            <div>
                <h3>Recent Applications</h3>
                <p>This quick list keeps the latest requests visible while the full review and status workflow stays inside the temporary and permanent pages.</p>
            </div>
            <div class="hub-panel-kicker">Latest 8 applications</div>
        </div>

        <?php if (!$recent_memberships): ?>
            <div class="alert alert-light border mb-0">No membership applications are available yet.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered hub-table mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Type</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Applied</th>
                            <th>Open</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_memberships as $member): ?>
                            <?php $status = ucfirst(strtolower((string) ($member['status'] ?? 'Pending'))); ?>
                            <tr>
                                <td><?php echo (int) $member['id']; ?></td>
                                <td><?php echo htmlspecialchars(membership_type_label($member['membership_type'] ?? '')); ?></td>
                                <td><?php echo htmlspecialchars($member['name'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($member['category'] ?? ''); ?></td>
                                <td><span class="status-chip <?php echo htmlspecialchars(membership_status_badge_class($status)); ?>"><?php echo htmlspecialchars($status); ?></span></td>
                                <td><?php echo htmlspecialchars($member['created_at'] ?? ''); ?></td>
                                <td><a href="view_membership.php?id=<?php echo (int) $member['id']; ?>" class="btn btn-sm btn-outline-primary">View details</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php include 'partials/footer.php'; ?>
