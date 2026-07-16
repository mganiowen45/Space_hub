<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_role('customer');

if (is_post() && ($_POST['action'] ?? '') === 'mark_read') {
    verify_csrf();
    $stmt = db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    redirect('dashboard.php');
}

$stats = [];
$stmt = db()->prepare('SELECT COUNT(*) FROM bookings WHERE customer_id = ?');
$stmt->execute([$user['id']]);
$stats['total'] = (int) $stmt->fetchColumn();
$stmt = db()->prepare('SELECT COUNT(*) FROM bookings WHERE customer_id = ? AND status = "confirmed" AND start_datetime >= NOW()');
$stmt->execute([$user['id']]);
$stats['upcoming'] = (int) $stmt->fetchColumn();
$stmt = db()->prepare('SELECT COUNT(*) FROM bookings WHERE customer_id = ? AND status = "completed"');
$stmt->execute([$user['id']]);
$stats['completed'] = (int) $stmt->fetchColumn();
$stmt = db()->prepare('SELECT COUNT(*) FROM favourites WHERE user_id = ?');
$stmt->execute([$user['id']]);
$stats['favourites'] = (int) $stmt->fetchColumn();

$stmt = db()->prepare('SELECT b.*, w.name AS workspace_name FROM bookings b JOIN workspaces w ON w.id = b.workspace_id WHERE b.customer_id = ? ORDER BY b.created_at DESC LIMIT 5');
$stmt->execute([$user['id']]);
$recent = $stmt->fetchAll();

page_header('Customer Dashboard | Office Space Hub');
?>
<div class="dash">
    <aside class="dash-side"><?php dash_sidebar('dashboard', 'customer'); ?></aside>
    <main class="dash-main">
        <div class="dash-head">
            <div>
                <h1>Welcome back, <?= e(strtok($user['full_name'], ' ')) ?></h1>
                <p style="color:#475569">Here is what is happening with your bookings.</p>
            </div>
            <a href="<?= url('browse.php') ?>" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Browse spaces</a>
        </div>

        <div class="stat-grid">
            <div class="stat"><div class="lab">Total bookings</div><div class="val"><?= $stats['total'] ?></div><div class="delta">All time</div></div>
            <div class="stat"><div class="lab">Upcoming</div><div class="val"><?= $stats['upcoming'] ?></div><div class="delta">Confirmed future bookings</div></div>
            <div class="stat"><div class="lab">Completed</div><div class="val"><?= $stats['completed'] ?></div><div class="delta">Ready for reviews</div></div>
            <div class="stat"><div class="lab">Favourites</div><div class="val"><?= $stats['favourites'] ?></div><div class="delta">Saved workspaces</div></div>
        </div>

        <div class="card">
            <h3 style="margin-bottom:14px">Recent activity</h3>
            <?php if (!$recent): ?>
                <div class="empty"><h3>No bookings yet</h3><p>Browse spaces and book your first workspace.</p><a href="<?= url('browse.php') ?>" class="btn btn-primary" style="margin-top:14px">Browse</a></div>
            <?php endif; ?>
            <?php foreach ($recent as $booking): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid #e6e8ee">
                    <div>
                        <strong><?= e($booking['workspace_name']) ?></strong><br>
                        <span style="color:#475569;font-size:13px"><?= e($booking['start_datetime']) ?> - <?= money($booking['total_amount']) ?></span>
                    </div>
                    <span class="status <?= e($booking['status']) ?>"><?= e($booking['status']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>
<?php page_footer(); ?>

