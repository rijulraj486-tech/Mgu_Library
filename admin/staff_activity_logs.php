<?php
$page_title = 'Staff Activity Logs';
include 'partials/header.php';
require_once dirname(__DIR__) . '/config/staff_module.php';

$staff_filter = (int) ($_GET['staff_id'] ?? 0);
$staff_rows = $pdo->query('SELECT staff_id, name FROM staff ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);

$params = [];

$where = 'WHERE al.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';

if ($staff_filter > 0) {
    $where .= ' AND al.staff_id = ?';
    $params[] = $staff_filter;
}

$stmt = $pdo->prepare("SELECT al.*, s.name AS staff_name, lm.name AS applicant_name
    FROM activity_logs al
    LEFT JOIN staff s ON s.staff_id = al.staff_id
    LEFT JOIN library_membership lm ON lm.id = al.application_id
    {$where}
    ORDER BY al.created_at DESC
    LIMIT 300");
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stats = $pdo->query("SELECT s.staff_id, s.name, COUNT(al.log_id) AS total_actions,
    SUM(CASE WHEN al.action LIKE '%Recommend%' THEN 1 ELSE 0 END) AS recommendations,
    SUM(CASE WHEN al.action = 'Verified Documents' THEN 1 ELSE 0 END) AS document_checks,
    SUM(CASE WHEN al.action = 'Sent Message' THEN 1 ELSE 0 END) AS messages_sent,
    (
        SELECT login_log.ip_address
        FROM activity_logs login_log
        WHERE login_log.staff_id = s.staff_id AND login_log.action = 'Staff Login'
        ORDER BY login_log.created_at DESC, login_log.log_id DESC
        LIMIT 1
    ) AS last_login_ip,
    (
        SELECT login_log.created_at
        FROM activity_logs login_log
        WHERE login_log.staff_id = s.staff_id AND login_log.action = 'Staff Login'
        ORDER BY login_log.created_at DESC, login_log.log_id DESC
        LIMIT 1
    ) AS last_login_at
    FROM staff s
    LEFT JOIN activity_logs al ON al.staff_id = s.staff_id
    GROUP BY s.staff_id, s.name
    ORDER BY total_actions DESC, s.name ASC")->fetchAll(PDO::FETCH_ASSOC);

$recent_logins = $pdo->query("SELECT latest_login.*, s.name AS staff_name, s.username
    FROM activity_logs latest_login
    JOIN staff s ON s.staff_id = latest_login.staff_id
    INNER JOIN (
        SELECT staff_id, MAX(log_id) AS latest_login_id
        FROM activity_logs
        WHERE action = 'Staff Login'
        GROUP BY staff_id
    ) latest ON latest.latest_login_id = latest_login.log_id
    ORDER BY latest_login.created_at DESC
    LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);

$current_admin_ip = $_SESSION['admin_login_ip'] ?? staff_client_ip();
$current_admin_agent = $_SESSION['admin_login_user_agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? '');
$current_admin_login_at = $_SESSION['admin_login_at'] ?? '';
?>
<div class="admin-workflow-shell">
    <section class="admin-workflow-hero">
        <div class="mt-3">

    <a href="archive_logs.php"
       class="btn btn-danger"
       onclick="return confirm('Archive and delete logs older than 30 days?');">

        Archive Old Logs

    </a>

</div>
        <h1>Activity Monitoring</h1>
        <p>View all staff actions, filter by staff member, review performance statistics, and identify the IP address used for staff login.</p>
    </section>

    <section class="admin-workflow-panel">
        <h2>Current Admin Login System</h2>
        <div class="table-responsive mt-3">
            <table class="table table-bordered mb-0">
                <thead class="thead-dark"><tr><th>Admin</th><th>Login Time</th><th>IP Address</th><th>Browser / System</th></tr></thead>
                <tbody>
                    <tr>
                        <td><?php echo staff_h($_SESSION['admin_username'] ?? 'Admin'); ?></td>
                        <td><?php echo staff_h($current_admin_login_at ?: 'Not available'); ?></td>
                        <td><strong><?php echo staff_h($current_admin_ip ?: 'Not available'); ?></strong></td>
                        <td><?php echo staff_h($current_admin_agent ?: 'Not available'); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-workflow-panel">
        <h2>Recent Staff Login Systems</h2>
        <div class="table-responsive mt-3">
            <table class="table table-bordered mb-0">
                <thead class="thead-dark"><tr><th>Staff</th><th>Username</th><th>Login Time</th><th>IP Address</th><th>Browser / System</th></tr></thead>
                <tbody>
                    <?php if (!$recent_logins): ?><tr><td colspan="5" class="text-center text-muted">No staff login activity has been recorded yet.</td></tr><?php endif; ?>
                    <?php foreach ($recent_logins as $login): ?>
                        <tr>
                            <td><?php echo staff_h($login['staff_name']); ?></td>
                            <td><?php echo staff_h($login['username']); ?></td>
                            <td><?php echo staff_h($login['created_at']); ?></td>
                            <td><strong><?php echo staff_h($login['ip_address'] ?: 'Not available'); ?></strong></td>
                            <td><?php echo staff_h($login['user_agent'] ?: 'Not available'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-workflow-panel">
        <h2>Performance Statistics</h2>
        <div class="table-responsive mt-3">
            <table class="table table-bordered mb-0">
                <thead class="thead-dark"><tr><th>Staff</th><th>Total Actions</th><th>Recommendations</th><th>Document Checks</th><th>Messages Sent</th><th>Last Login IP</th><th>Last Login Time</th></tr></thead>
                <tbody>
                    <?php foreach ($stats as $row): ?>
                        <tr>
                            <td><?php echo staff_h($row['name']); ?></td>
                            <td><?php echo (int) $row['total_actions']; ?></td>
                            <td><?php echo (int) $row['recommendations']; ?></td>
                            <td><?php echo (int) $row['document_checks']; ?></td>
                            <td><?php echo (int) $row['messages_sent']; ?></td>
                            <td><?php echo staff_h($row['last_login_ip'] ?: 'Not available'); ?></td>
                            <td><?php echo staff_h($row['last_login_at'] ?: 'Not available'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-workflow-panel">

    <h2>Monthly Archived Logs</h2>

    <div class="table-responsive mt-3">

        <table class="table table-bordered">

            <thead class="thead-dark">
                <tr>
                    <th>Archive File</th>
                    <th>Download</th>
                </tr>
            </thead>

            <tbody>

                <?php

                $archiveFolder = __DIR__ . '/log_archives';

                if (is_dir($archiveFolder)) {

                    $files = glob($archiveFolder . '/*.csv');

                    if ($files) {

                        foreach ($files as $file) {

                            $name = basename($file);

                            echo '
                            <tr>
                                <td>'.$name.'</td>
                                <td>
                                    <a href="log_archives/'.$name.'"
                                       class="btn btn-success btn-sm"
                                       download>
                                       Download CSV
                                    </a>
                                </td>
                            </tr>';
                        }

                    } else {

                        echo '
                        <tr>
                            <td colspan="2" class="text-center">
                                No archive files available.
                            </td>
                        </tr>';
                    }
                }

                ?>

            </tbody>

        </table>

    </div>

</section>
    <section class="admin-workflow-panel">
        <form method="get" class="form-inline mb-3">
            <label class="mr-2">Filter by staff</label>
            <select name="staff_id" class="form-control mr-2">
                <option value="0">All Staff</option>
                <?php foreach ($staff_rows as $staff): ?>
                    <option value="<?php echo (int) $staff['staff_id']; ?>" <?php echo $staff_filter === (int) $staff['staff_id'] ? 'selected' : ''; ?>><?php echo staff_h($staff['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary">Apply</button>
        </form>
        <div class="table-responsive">
            <table class="table table-bordered mb-0">
                <thead class="thead-dark"><tr><th>Date</th><th>Staff</th><th>Application</th><th>Action</th><th>IP Address</th><th>Description</th></tr></thead>
                <tbody>
                    <?php if (!$logs): ?><tr><td colspan="6" class="text-center text-muted">No staff activity found.</td></tr><?php endif; ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?php echo staff_h($log['created_at']); ?></td>
                            <td><?php echo staff_h($log['staff_name'] ?: 'System/Admin'); ?></td>
                            <td><?php echo $log['application_id'] ? '#' . (int) $log['application_id'] . ' - ' . staff_h($log['applicant_name']) : 'General'; ?></td>
                            <td><?php echo staff_h($log['action']); ?></td>
                            <td>
                                <strong><?php echo staff_h($log['ip_address'] ?: 'Not available'); ?></strong>
                                <?php if (!empty($log['user_agent'])): ?>
                                    <div class="small text-muted"><?php echo staff_h($log['user_agent']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo staff_h($log['description']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php include 'partials/footer.php'; ?>
