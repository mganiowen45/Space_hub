<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_role('customer');
$errors = [];
$workspaceId = (int) ($_REQUEST['workspace_id'] ?? 0);
$bookingType = (string) ($_REQUEST['booking_type'] ?? 'daily');
$startRaw = (string) ($_REQUEST['start'] ?? '');
$endRaw = (string) ($_REQUEST['end'] ?? '');
$workspace = get_workspace($workspaceId, true);

if (!$workspace || !in_array($bookingType, ['hourly', 'daily', 'monthly'], true) || $startRaw === '' || $endRaw === '') {
    flash('error', 'Choose a valid workspace and booking period.');
    redirect('browse.php');
}

try {
    $start = (new DateTimeImmutable($startRaw))->format('Y-m-d H:i:s');
    $end = (new DateTimeImmutable($endRaw))->format('Y-m-d H:i:s');
    if (new DateTimeImmutable($start) < new DateTimeImmutable('now')) {
        throw new InvalidArgumentException('Bookings cannot start in the past.');
    }
    $amounts = calculate_booking_amount($workspace, $bookingType, $start, $end);
} catch (Throwable $exception) {
    flash('error', $exception->getMessage());
    redirect('workspace.php?id=' . $workspaceId);
}

if (is_post()) {
    verify_csrf();
    $terms = isset($_POST['terms']);
    if (!$terms) {
        $errors[] = 'Confirm the booking terms before continuing.';
    }
    if (!workspace_is_available((int) $workspace['id'], $start, $end)) {
        $errors[] = 'This workspace is no longer available for the selected period.';
    }

    if (!$errors) {
        db()->beginTransaction();
        try {
            $stmt = db()->prepare('INSERT INTO bookings (booking_reference, customer_id, workspace_id, booking_type, start_datetime, end_datetime, quantity, unit_price, base_amount, service_fee, total_amount, status, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending", "pending")');
            $stmt->execute([
                booking_reference(),
                $user['id'],
                $workspace['id'],
                $bookingType,
                $start,
                $end,
                $amounts['quantity'],
                $amounts['unit_price'],
                $amounts['base_amount'],
                $amounts['service_fee'],
                $amounts['total_amount'],
            ]);
            $bookingId = (int) db()->lastInsertId();
            db()->commit();
            redirect('payment.php?booking_id=' . $bookingId);
        } catch (Throwable $exception) {
            db()->rollBack();
            error_log($exception->getMessage());
            $errors[] = 'Booking could not be created. Please try again.';
        }
    }
}

page_header('Confirm Booking | Office Space Hub');
?>
<section class="page-head">
    <div class="container">
        <h1>Confirm your booking</h1>
        <p>Step 1 of 2. Totals are calculated on the server.</p>
    </div>
</section>

<div class="container">
    <?php foreach ($errors as $error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endforeach; ?>
    <div class="summary-grid">
        <div>
            <div class="card">
                <h3>Booking summary</h3>
                <div style="display:flex;gap:14px;align-items:center;margin-bottom:14px">
                    <div style="width:80px;height:80px;border-radius:10px;background-image:url('<?= e(url(workspace_image($workspace))) ?>');background-size:cover"></div>
                    <div>
                        <strong style="font-size:16px"><?= e($workspace['name']) ?></strong><br>
                        <span style="color:#475569;font-size:13px"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= e($workspace['district']) ?></span>
                    </div>
                </div>
                <div class="kv"><span>Booking type</span><strong><?= e(ucfirst($bookingType)) ?></strong></div>
                <div class="kv"><span>Start</span><strong><?= e($start) ?></strong></div>
                <div class="kv"><span>End</span><strong><?= e($end) ?></strong></div>
                <div class="kv"><span>Quantity</span><strong><?= (int) $amounts['quantity'] ?></strong></div>
                <div class="kv"><span>Dimensions</span><strong><?= e($workspace['length_m']) ?> m x <?= e($workspace['width_m']) ?> m</strong></div>
            </div>
            <div class="card" style="margin-top:16px">
                <h3>Your information</h3>
                <div class="kv"><span>Name</span><strong><?= e($user['full_name']) ?></strong></div>
                <div class="kv"><span>Email</span><strong><?= e($user['email']) ?></strong></div>
                <div class="kv"><span>Phone</span><strong><?= e($user['phone']) ?></strong></div>
            </div>
        </div>

        <aside>
            <div class="card" style="position:sticky; top:88px">
                <h3>Payment summary</h3>
                <div class="kv"><span>Unit price</span><strong><?= money($amounts['unit_price']) ?></strong></div>
                <div class="kv"><span>Subtotal</span><strong><?= money($amounts['base_amount']) ?></strong></div>
                <div class="kv"><span>Service fee (8%)</span><strong><?= money($amounts['service_fee']) ?></strong></div>
                <div class="kv total"><span>Total</span><strong><?= money($amounts['total_amount']) ?></strong></div>
                <form method="post" class="form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="workspace_id" value="<?= (int) $workspace['id'] ?>">
                    <input type="hidden" name="booking_type" value="<?= e($bookingType) ?>">
                    <input type="hidden" name="start" value="<?= e($startRaw) ?>">
                    <input type="hidden" name="end" value="<?= e($endRaw) ?>">
                    <div class="check-row"><label><input type="checkbox" name="terms" value="1" required> I confirm this demo booking and cancellation policy.</label></div>
                    <button class="btn btn-primary btn-lg" style="width:100%" type="submit">Proceed to Payment</button>
                </form>
                <a href="<?= url('workspace.php?id=' . $workspace['id']) ?>" class="btn btn-ghost" style="width:100%;margin-top:8px;display:flex">Cancel</a>
            </div>
        </aside>
    </div>
</div>
<?php page_footer(); ?>

