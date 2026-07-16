<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_login();

if (is_post()) {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $bookingId = (int) ($_POST['booking_id'] ?? 0);

    if ($action === 'cancel') {
        $reason = trim((string) ($_POST['reason'] ?? 'Customer requested cancellation'));
        $stmt = db()->prepare('SELECT b.*, w.owner_id FROM bookings b JOIN workspaces w ON w.id = b.workspace_id WHERE b.id = ? AND b.customer_id = ? LIMIT 1');
        $stmt->execute([$bookingId, $user['id']]);
        $booking = $stmt->fetch();
        if (!$booking || !in_array($booking['status'], ['pending', 'confirmed'], true) || new DateTimeImmutable($booking['start_datetime']) < new DateTimeImmutable()) {
            flash('error', 'Only your own upcoming pending or confirmed bookings can be cancelled.');
        } else {
            db()->beginTransaction();
            $stmt = db()->prepare('UPDATE bookings SET status = "cancelled", payment_status = IF(payment_status = "paid", "refunded", payment_status), cancellation_reason = ? WHERE id = ?');
            $stmt->execute([$reason, $bookingId]);
            $stmt = db()->prepare('UPDATE payments SET status = "refunded", transaction_message = "Demo refund recorded" WHERE booking_id = ? AND status = "paid"');
            $stmt->execute([$bookingId]);
            notify_user((int) $user['id'], 'Booking cancelled', 'Your booking ' . $booking['booking_reference'] . ' was cancelled.', 'booking', $bookingId);
            notify_user((int) $booking['owner_id'], 'Booking cancelled', 'A customer cancelled booking ' . $booking['booking_reference'] . '.', 'booking', $bookingId);
            db()->commit();
            flash('success', 'Booking cancelled.');
        }
        redirect('bookings.php');
    }

    if ($action === 'owner_status' && $user['role'] === 'owner') {
        $status = (string) ($_POST['status'] ?? '');
        if (in_array($status, ['confirmed', 'completed', 'rejected'], true)) {
            $stmt = db()->prepare('UPDATE bookings b JOIN workspaces w ON w.id = b.workspace_id SET b.status = ? WHERE b.id = ? AND w.owner_id = ?');
            $stmt->execute([$status, $bookingId, $user['id']]);
            flash('success', 'Booking status updated.');
        }
        redirect('bookings.php');
    }
}

$where = '';
$params = [];
if ($user['role'] === 'customer') {
    $where = 'WHERE b.customer_id = ?';
    $params[] = $user['id'];
} elseif ($user['role'] === 'owner') {
    $where = 'WHERE w.owner_id = ?';
    $params[] = $user['id'];
}
$stmt = db()->prepare("SELECT b.*, w.name AS workspace_name, w.owner_id, u.full_name AS customer_name, u.email AS customer_email, u.phone AS customer_phone
    FROM bookings b JOIN workspaces w ON w.id = b.workspace_id JOIN users u ON u.id = b.customer_id {$where} ORDER BY b.created_at DESC");
$stmt->execute($params);
$bookings = $stmt->fetchAll();

page_header('Bookings | Office Space Hub');
?>
<div class="dash">
    <aside class="dash-side"><?php dash_sidebar('bookings', $user['role']); ?></aside>
    <main class="dash-main">
        <div class="dash-head">
            <div>
                <h1><?= $user['role'] === 'customer' ? 'My bookings' : 'Bookings' ?></h1>
                <p style="color:#475569">Booking records are loaded from MySQL.</p>
            </div>
            <?php if ($user['role'] === 'customer'): ?><a href="<?= url('browse.php') ?>" class="btn btn-primary">New booking</a><?php endif; ?>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Reference</th><th>Workspace</th><th>Customer</th><th>Period</th><th>Total</th><th>Status</th><th>Payment</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$bookings): ?><tr><td colspan="8" class="empty">No bookings found.</td></tr><?php endif; ?>
                <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td><?= e($booking['booking_reference']) ?></td>
                        <td><?= e($booking['workspace_name']) ?></td>
                        <td><?= e($booking['customer_name']) ?><br><small><?= e($booking['customer_email']) ?></small></td>
                        <td><?= e($booking['start_datetime']) ?><br><small><?= e($booking['end_datetime']) ?></small></td>
                        <td><?= money($booking['total_amount']) ?></td>
                        <td><span class="status <?= e($booking['status']) ?>"><?= e($booking['status']) ?></span></td>
                        <td><?= e($booking['payment_status']) ?></td>
                        <td>
                            <a class="btn btn-ghost" href="<?= url('receipt.php?booking_id=' . $booking['id']) ?>">Receipt</a>
                            <?php if ($user['role'] === 'customer' && in_array($booking['status'], ['pending', 'confirmed'], true) && new DateTimeImmutable($booking['start_datetime']) > new DateTimeImmutable()): ?>
                                <form method="post" style="margin-top:6px">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                    <input type="hidden" name="reason" value="Customer cancelled from dashboard">
                                    <button class="btn btn-ghost" data-confirm="Cancel this booking?" type="submit">Cancel</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($user['role'] === 'owner' && in_array($booking['status'], ['pending', 'confirmed'], true)): ?>
                                <form method="post" style="margin-top:6px">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="owner_status">
                                    <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                    <select name="status"><option>confirmed</option><option>completed</option><option>rejected</option></select>
                                    <button class="btn btn-primary" type="submit">Update</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
<?php page_footer(); ?>

