<?php
$page_title = 'Membership Applications';
include 'partials/header.php';

$search = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$params = [];
$where = [];

if ($search !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR CAST(id AS CHAR) LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}

if ($status !== '' && in_array($status, staff_statuses(), true)) {
    $where[] = 'status = ?';
    $params[] = $status;
}

$sql = 'SELECT id, membership_type, name, email, phone, category, status, created_at FROM library_membership';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="staff-shell">
    <section class="staff-hero">
        <div>
            <span class="staff-kicker">Review Queue</span>
            <h1>Membership Applications</h1>
            <p>Search, filter, open applicant profiles, update review status, and submit staff recommendations.</p>
        </div>
    </section>

    <section class="staff-panel">
        <form method="get" class="form-row align-items-end">
            <div class="col-lg-5 mb-3">
                <label>Search Applications</label>
                <input type="search" name="q" class="form-control" value="<?php echo staff_h($search); ?>" placeholder="Name, email, phone, or application ID">
            </div>
            <div class="col-lg-4 mb-3">
                <label>Filter By Status</label>
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <?php foreach (staff_statuses() as $option): ?>
                        <option value="<?php echo staff_h($option); ?>" <?php echo $status === $option ? 'selected' : ''; ?>><?php echo staff_h($option); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-3 mb-3">
                <button class="btn btn-primary"><i class="fas fa-search mr-2"></i>Apply</button>
                <a href="applications.php" class="btn btn-light border">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered staff-table mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Applicant</th>
                        <th>Type</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th>Applied</th>
                        <th>Open</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$applications): ?>
                        <tr><td colspan="7" class="text-center text-muted">No applications match the current filters.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($applications as $app): ?>
                        <?php $app_status = $app['status'] ?: 'Pending'; ?>
                        <tr>
                            <td>#<?php echo (int) $app['id']; ?></td>
                            <td>
                                <strong><?php echo staff_h($app['name']); ?></strong>
                                <div class="small text-muted"><?php echo staff_h($app['category']); ?></div>
                            </td>
                            <td><?php echo staff_h($app['membership_type']); ?></td>
                            <td>
                                <?php echo staff_h($app['email']); ?>
                                <div class="small text-muted"><?php echo staff_h($app['phone']); ?></div>
                            </td>
                            <td><span class="status-badge <?php echo staff_h(staff_status_class($app_status)); ?>"><?php echo staff_h($app_status); ?></span></td>
                            <td><?php echo staff_h($app['created_at']); ?></td>
                            <td><a class="btn btn-sm btn-outline-primary" href="application_detail.php?id=<?php echo (int) $app['id']; ?>">Open Profile</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php include 'partials/footer.php'; ?>
