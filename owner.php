<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_role('owner');
$stmt = db()->prepare('SELECT
    COUNT(*) AS total,
    SUM(status = "approved") AS approved,
    SUM(status = "pending") AS pending,
    SUM(status = "rejected") AS rejected
    FROM workspaces WHERE owner_id = ?');
$stmt->execute([$user['id']]);
$workspaceStats = $stmt->fetch();

$stmt = db()->prepare('SELECT COUNT(*) FROM bookings b JOIN workspaces w ON w.id = b.workspace_id WHERE w.owner_id = ?');
$stmt->execute([$user['id']]);
$totalBookings = (int) $stmt->fetchColumn();
$stmt = db()->prepare('SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN workspaces w ON w.id = b.workspace_id WHERE w.owner_id = ? AND p.status = "paid"');
$stmt->execute([$user['id']]);
$revenue = (float) $stmt->fetchColumn();
$stmt = db()->prepare('SELECT b.*, w.name AS workspace_name, u.full_name AS customer_name FROM bookings b JOIN workspaces w ON w.id = b.workspace_id JOIN users u ON u.id = b.customer_id WHERE w.owner_id = ? ORDER BY b.created_at DESC LIMIT 8');
$stmt->execute([$user['id']]);
$recent = $stmt->fetchAll();

page_header('Owner Dashboard | Office Space Hub');
?>
<div class="dash">
    <aside class="dash-side"><?php dash_sidebar('dashboard', 'owner'); ?></aside>
    <main class="dash-main">
        <div class="dash-head">
            <div><h1>Owner dashboard</h1><p style="color:#475569">Only your workspaces and bookings are included.</p></div>
            <a href="<?= url('manage-workspaces.php') ?>" class="btn btn-primary"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add workspace</a>
        </div>
        <div class="stat-grid">
            <div class="stat"><div class="lab">Total workspaces</div><div class="val"><?= (int) $workspaceStats['total'] ?></div><div class="delta">All listings</div></div>
            <div class="stat"><div class="lab">Approved</div><div class="val"><?= (int) $workspaceStats['approved'] ?></div><div class="delta">Publicly visible</div></div>
            <div class="stat"><div class="lab">Pending</div><div class="val"><?= (int) $workspaceStats['pending'] ?></div><div class="delta">Awaiting admin</div></div>
            <div class="stat"><div class="lab">Revenue</div><div class="val"><?= money($revenue) ?></div><div class="delta"><?= $totalBookings ?> bookings</div></div>
        </div>
        <div class="card">
            <h3 style="margin-bottom:14px">Recent bookings</h3>
            <?php if (!$recent): ?><div class="empty"><h3>No bookings yet</h3><p>Approved spaces will receive bookings here.</p></div><?php endif; ?>
            <?php foreach ($recent as $booking): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid #e6e8ee">
                    <div><strong><?= e($booking['workspace_name']) ?></strong><br><span style="color:#475569;font-size:13px"><?= e($booking['customer_name']) ?> - <?= e($booking['start_datetime']) ?></span></div>
                    <span class="status <?= e($booking['status']) ?>"><?= e($booking['status']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>
<?php page_footer(); ?>

