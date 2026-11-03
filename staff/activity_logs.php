<?php
$page_title = 'Activity Logs';
include 'partials/header.php';

$stmt = $pdo->prepare('SELECT al.*, lm.name AS applicant_name FROM activity_logs al LEFT JOIN library_membership lm ON lm.id = al.application_id WHERE al.staff_id = ? ORDER BY al.created_at DESC LIMIT 200');
$stmt->execute([staff_current_id()]);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="staff-shell">
    <section class="staff-hero">
        <div>
            <span class="staff-kicker">Audit Trail</span>
            <h1>Activity Logs</h1>
            <p>Every profile view, edit, verification, message, and recommendation is recorded here.</p>
        </div>
    </section>
    <section class="staff-panel">
        <div class="table-responsive">
            <table class="table table-bordered staff-table mb-0">
                <thead><tr><th>Date</th><th>Application</th><th>Action</th><th>Description</th></tr></thead>
                <tbody>
                    <?php if (!$logs): ?><tr><td colspan="4" class="text-center text-muted">No activity logs found.</td></tr><?php endif; ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?php echo staff_h($log['created_at']); ?></td>
                            <td><?php echo $log['application_id'] ? '#' . (int) $log['application_id'] . ' - ' . staff_h($log['applicant_name']) : 'General'; ?></td>
                            <td><?php echo staff_h($log['action']); ?></td>
                            <td><?php echo staff_h($log['description']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php include 'partials/footer.php'; ?>
