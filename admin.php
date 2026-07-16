<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_role('admin');
$stats = [
    'users' => (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'customers' => (int) db()->query('SELECT COUNT(*) FROM users WHERE role = "customer"')->fetchColumn(),
    'owners' => (int) db()->query('SELECT COUNT(*) FROM users WHERE role = "owner"')->fetchColumn(),
    'workspaces' => (int) db()->query('SELECT COUNT(*) FROM workspaces')->fetchColumn(),
    'pending' => (int) db()->query('SELECT COUNT(*) FROM workspaces WHERE status = "pending"')->fetchColumn(),
    'bookings' => (int) db()->query('SELECT COUNT(*) FROM bookings')->fetchColumn(),
    'payments' => (int) db()->query('SELECT COUNT(*) FROM payments WHERE status = "paid"')->fetchColumn(),
    'revenue' => (float) db()->query('SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = "paid"')->fetchColumn(),
];
$pending = db()->query('SELECT w.*, u.full_name AS owner_name FROM workspaces w JOIN users u ON u.id = w.owner_id WHERE w.status = "pending" ORDER BY w.created_at DESC LIMIT 8')->fetchAll();
$recentBookings = db()->query('SELECT b.*, w.name AS workspace_name, u.full_name AS customer_name FROM bookings b JOIN workspaces w ON w.id = b.workspace_id JOIN users u ON u.id = b.customer_id ORDER BY b.created_at DESC LIMIT 8')->fetchAll();
$recentPayments = db()->query('SELECT p.*, u.full_name FROM payments p JOIN users u ON u.id = p.user_id ORDER BY p.created_at DESC LIMIT 6')->fetchAll();
$contactMessages = db()->query('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 6')->fetchAll();

page_header('Admin Dashboard | Office Space Hub');
?>
<div class="dash">
    <aside class="dash-side"><?php dash_sidebar('dashboard', 'admin'); ?></aside>
    <main class="dash-main">
        <div class="dash-head">
            <div><h1>Administrator dashboard</h1><p style="color:#475569">System statistics from the database.</p></div>
            <a href="<?= url('manage-workspaces.php') ?>" class="btn btn-primary">Approval queue</a>
        </div>
        <div class="stat-grid">
            <div class="stat"><div class="lab">Users</div><div class="val"><?= $stats['users'] ?></div><div class="delta"><?= $stats['customers'] ?> customers, <?= $stats['owners'] ?> owners</div></div>
            <div class="stat"><div class="lab">Workspaces</div><div class="val"><?= $stats['workspaces'] ?></div><div class="delta"><?= $stats['pending'] ?> pending</div></div>
            <div class="stat"><div class="lab">Bookings</div><div class="val"><?= $stats['bookings'] ?></div><div class="delta">All statuses</div></div>
            <div class="stat"><div class="lab">Demo revenue</div><div class="val"><?= money($stats['revenue']) ?></div><div class="delta"><?= $stats['payments'] ?> paid records</div></div>
        </div>

        <div class="summary-grid">
            <div class="card">
                <h3 style="margin-bottom:14px">Workspace approval queue</h3>
                <?php if (!$pending): ?><p style="color:#475569">No pending workspaces.</p><?php endif; ?>
                <?php foreach ($pending as $workspace): ?>
                    <div style="padding:12px 0;border-bottom:1px solid #e6e8ee">
                        <strong><?= e($workspace['name']) ?></strong><br>
                        <span style="color:#475569;font-size:13px"><?= e($workspace['owner_name']) ?> - <?= e($workspace['district']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="card">
                <h3 style="margin-bottom:14px">Recent bookings</h3>
                <?php foreach ($recentBookings as $booking): ?>
                    <div style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid #e6e8ee">
                        <div><strong><?= e($booking['workspace_name']) ?></strong><br><span style="color:#475569;font-size:13px"><?= e($booking['customer_name']) ?></span></div>
                        <span class="status <?= e($booking['status']) ?>"><?= e($booking['status']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="summary-grid" style="margin-top:18px">
            <div class="card">
                <h3 style="margin-bottom:14px">Simulated payment records</h3>
                <?php foreach ($recentPayments as $payment): ?>
                    <div style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid #e6e8ee">
                        <div><strong><?= e($payment['payment_reference']) ?></strong><br><span style="color:#475569;font-size:13px"><?= e($payment['full_name']) ?> - <?= e($payment['payment_method']) ?></span></div>
                        <span><?= money($payment['amount']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="card">
                <h3 style="margin-bottom:14px">Contact messages</h3>
                <?php foreach ($contactMessages as $message): ?>
                    <div style="padding:12px 0;border-bottom:1px solid #e6e8ee">
                        <strong><?= e($message['subject']) ?></strong><br>
                        <span style="color:#475569;font-size:13px"><?= e($message['full_name']) ?> - <?= e($message['status']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>
<?php page_footer(); ?>
