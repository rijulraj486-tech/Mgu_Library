<?php
$page_title = 'Staff Dashboard';
include 'partials/header.php';

$pending = (int) $pdo->query("SELECT COUNT(*) FROM library_membership WHERE status = 'Pending' OR status IS NULL OR status = ''")->fetchColumn();
$under_review = (int) $pdo->query("SELECT COUNT(*) FROM library_membership WHERE status = 'Under Review'")->fetchColumn();
$recommended_approval = (int) $pdo->query("SELECT COUNT(*) FROM library_membership WHERE status = 'Recommended Approval'")->fetchColumn();
$recommended_rejection = (int) $pdo->query("SELECT COUNT(*) FROM library_membership WHERE status = 'Recommended Rejection'")->fetchColumn();

$msg_stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_type = 'staff' AND receiver_id = ? AND status = 'Unread'");
$msg_stmt->execute([staff_current_id()]);
$messages = (int) $msg_stmt->fetchColumn();

$recent_stmt = $pdo->prepare('SELECT al.*, lm.name AS applicant_name FROM activity_logs al LEFT JOIN library_membership lm ON lm.id = al.application_id WHERE al.staff_id = ? ORDER BY al.created_at DESC LIMIT 8');
$recent_stmt->execute([staff_current_id()]);
$recent_activities = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="staff-shell">
    <section class="staff-hero">
        <div>
            <span class="staff-kicker">Operational Desk</span>
            <h1>Staff Dashboard</h1>
            <p>Review membership applications, verify documents, recommend decisions, and keep admin informed.</p>
        </div>
        <div>
            <a href="applications.php" class="btn btn-warning"><i class="fas fa-user-clock mr-2"></i>Open Applications</a>
        </div>
    </section>

    <section class="staff-stat-grid">
        <a class="staff-stat text-decoration-none" href="applications.php?status=Pending"><strong><?php echo $pending; ?></strong><span>Pending Applications</span></a>
        <a class="staff-stat text-decoration-none" href="applications.php?status=Under+Review"><strong><?php echo $under_review; ?></strong><span>Under Review</span></a>
        <a class="staff-stat text-decoration-none" href="applications.php?status=Recommended+Approval"><strong><?php echo $recommended_approval; ?></strong><span>Recommended Approvals</span></a>
        <a class="staff-stat text-decoration-none" href="applications.php?status=Recommended+Rejection"><strong><?php echo $recommended_rejection; ?></strong><span>Recommended Rejections</span></a>
    </section>

    <section class="staff-grid-two">
        <div class="staff-panel">
            <div class="staff-panel-head">
                <div>
                    <h2>Messages</h2>
                    <p>Unread messages assigned to your staff inbox.</p>
                </div>
                <span class="status-badge pending"><?php echo $messages; ?> unread</span>
            </div>
            <a href="messages.php" class="btn btn-outline-primary">Open Inbox</a>
        </div>

        <div class="staff-panel">
            <div class="staff-panel-head">
                <div>
                    <h2>Recent Activities</h2>
                    <p>Your latest recorded actions.</p>
                </div>
            </div>
            <?php if (!$recent_activities): ?>
                <div class="alert alert-light border mb-0">No staff activity has been recorded yet.</div>
            <?php else: ?>
                <div class="activity-list">
                    <?php foreach ($recent_activities as $activity): ?>
                        <div class="activity-item">
                            <strong><?php echo staff_h($activity['action']); ?></strong>
                            <div class="text-muted small">
                                <?php echo staff_h($activity['applicant_name'] ? $activity['applicant_name'] . ' | ' : ''); ?>
                                <?php echo staff_h($activity['created_at']); ?>
                            </div>
                            <?php if (!empty($activity['description'])): ?>
                                <div><?php echo staff_h($activity['description']); ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php include 'partials/footer.php'; ?>
