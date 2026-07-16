<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_login();
$bookingId = (int) ($_GET['booking_id'] ?? 0);
$sql = 'SELECT b.*, w.name AS workspace_name, w.address, w.length_m, w.width_m, w.area_sqm, u.full_name, u.email, p.payment_reference, p.payment_method, p.provider_name, p.masked_account, p.status AS payment_record_status, p.paid_at
    FROM bookings b
    JOIN workspaces w ON w.id = b.workspace_id
    JOIN users u ON u.id = b.customer_id
    LEFT JOIN payments p ON p.booking_id = b.id
    WHERE b.id = ?';
$params = [$bookingId];
if ($user['role'] === 'customer') {
    $sql .= ' AND b.customer_id = ?';
    $params[] = $user['id'];
} elseif ($user['role'] === 'owner') {
    $sql .= ' AND w.owner_id = ?';
    $params[] = $user['id'];
}
$stmt = db()->prepare($sql . ' LIMIT 1');
$stmt->execute($params);
$booking = $stmt->fetch();
if (!$booking) {
    http_response_code(404);
    exit('Receipt not found.');
}

page_header('Receipt | Office Space Hub');
?>
<section class="page-head">
    <div class="container">
        <h1>Payment receipt</h1>
        <p>Printable demo payment record.</p>
    </div>
</section>
<div class="container">
    <div class="card">
        <div class="dash-head">
            <div>
                <h2>Office Space Hub</h2>
                <p style="color:#475569">Demo Payment Receipt. No real funds were transferred.</p>
            </div>
            <button class="btn btn-primary" onclick="window.print()"><i class="fa-solid fa-print" aria-hidden="true"></i> Print</button>
        </div>
        <div class="summary-grid">
            <div>
                <div class="kv"><span>Payment reference</span><strong><?= e($booking['payment_reference'] ?? 'Pending') ?></strong></div>
                <div class="kv"><span>Booking reference</span><strong><?= e($booking['booking_reference']) ?></strong></div>
                <div class="kv"><span>Customer</span><strong><?= e($booking['full_name']) ?></strong></div>
                <div class="kv"><span>Email</span><strong><?= e($booking['email']) ?></strong></div>
                <div class="kv"><span>Workspace</span><strong><?= e($booking['workspace_name']) ?></strong></div>
                <div class="kv"><span>Address</span><strong><?= e($booking['address']) ?></strong></div>
                <div class="kv"><span>Dimensions</span><strong><?= e($booking['length_m']) ?> m x <?= e($booking['width_m']) ?> m (<?= e($booking['area_sqm']) ?> m&sup2;)</strong></div>
            </div>
            <div>
                <div class="kv"><span>Booking type</span><strong><?= e($booking['booking_type']) ?></strong></div>
                <div class="kv"><span>Period</span><strong><?= e($booking['start_datetime']) ?> to <?= e($booking['end_datetime']) ?></strong></div>
                <div class="kv"><span>Unit price</span><strong><?= money($booking['unit_price']) ?></strong></div>
                <div class="kv"><span>Base amount</span><strong><?= money($booking['base_amount']) ?></strong></div>
                <div class="kv"><span>Service fee</span><strong><?= money($booking['service_fee']) ?></strong></div>
                <div class="kv total"><span>Total</span><strong><?= money($booking['total_amount']) ?></strong></div>
                <div class="kv"><span>Payment method</span><strong><?= e($booking['payment_method'] ?? 'Pending') ?></strong></div>
                <div class="kv"><span>Masked account</span><strong><?= e($booking['masked_account'] ?? 'N/A') ?></strong></div>
                <div class="kv"><span>Status</span><strong><?= e($booking['payment_record_status'] ?? $booking['payment_status']) ?></strong></div>
                <div class="kv"><span>Paid at</span><strong><?= e($booking['paid_at'] ?? 'Pending') ?></strong></div>
            </div>
        </div>
    </div>
</div>
<?php page_footer(); ?>

