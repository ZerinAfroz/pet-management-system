<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole('admin');

$pageTitle = 'Audit Logs - Pet Management';
$currentPage = 'audit';

$result = mysqli_query($DbConnect, "SELECT al.*, u.username FROM audit_logs al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT 100");
$logs = mysqli_fetch_all($result, MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="container">
    <h1>Audit Logs</h1>
    <div class="card">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr><th>Date</th><th>User</th><th>Action</th><th>Table</th><th>Record</th><th>Details</th><th>IP</th></tr>
                </thead>
                <tbody>
                    <?php if (!empty($logs)): ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo sanitize($log['created_at']); ?></td>
                                <td><?php echo sanitize($log['username'] ?? 'Unknown'); ?></td>
                                <td><span class="status-badge status-<?php echo $log['action'] === 'DELETE' ? 'cancelled' : ($log['action'] === 'CREATE' ? 'completed' : 'confirmed'); ?>"><?php echo sanitize($log['action']); ?></span></td>
                                <td><?php echo sanitize($log['table_name']); ?></td>
                                <td><?php echo sanitize($log['record_id'] ?? '-'); ?></td>
                                <td><?php echo sanitize($log['details'] ?? '-'); ?></td>
                                <td><?php echo sanitize($log['ip_address']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" style="text-align:center;">No audit logs yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
