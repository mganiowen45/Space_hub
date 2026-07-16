<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_role('customer');
$bookingId = (int) ($_GET['booking_id'] ?? $_POST['booking_id'] ?? 0);
$stmt = db()->prepare('SELECT b.*, w.name AS workspace_name, w.owner_id, w.address, w.length_m, w.width_m, w.area_sqm FROM bookings b JOIN workspaces w ON w.id = b.workspace_id WHERE b.id = ? AND b.customer_id = ? LIMIT 1');
$stmt->execute([$bookingId, $user['id']]);
$booking = $stmt->fetch();
if (!$booking) {
    http_response_code(404);
    exit('Booking not found.');
}
if ($booking['payment_status'] === 'paid') {
    redirect('receipt.php?booking_id=' . $booking['id']);
}

$errors = [];
$method = (string) ($_POST['payment_method'] ?? 'card');

if (is_post()) {
    verify_csrf();
    if (!in_array($method, ['card', 'mobile_money', 'paypal'], true)) {
        $errors[] = 'Choose a valid payment method.';
    }

    $provider = 'Demo Payment';
    $masked = '';

    if ($method === 'card') {
        $number = preg_replace('/\D/', '', (string) ($_POST['card_number'] ?? ''));
        $name = trim((string) ($_POST['card_name'] ?? ''));
        $month = (int) ($_POST['exp_month'] ?? 0);
        $year = (int) ($_POST['exp_year'] ?? 0);
        $cvv = (string) ($_POST['cvv'] ?? '');
        $expiry = DateTimeImmutable::createFromFormat('Y-m-d', sprintf('%04d-%02d-01', $year, $month));
        if ($name === '' || strlen($number) < 13 || strlen($number) > 19 || !ctype_digit($number) || !luhn_valid($number)) {
            $errors[] = 'Enter a valid demo card number.';
        }
        if (!$expiry || $month < 1 || $month > 12 || $expiry->modify('last day of this month') < new DateTimeImmutable('today')) {
            $errors[] = 'Card expiry must be a valid future month.';
        }
        if (!preg_match('/^\d{3,4}$/', $cvv)) {
            $errors[] = 'CVV must be 3 or 4 digits.';
        }
        $provider = 'Demo Card';
        $masked = mask_account('card', $number);
    } elseif ($method === 'mobile_money') {
        $phone = normalize_phone((string) ($_POST['mobile_phone'] ?? ''));
        $provider = (string) ($_POST['provider'] ?? 'Mobile Money');
        if (!valid_tz_phone($phone)) {
            $errors[] = 'Enter a valid Tanzanian mobile money number.';
        }
        $masked = mask_account('mobile_money', $phone);
    } elseif ($method === 'paypal') {
        $paypalEmail = trim((string) ($_POST['paypal_email'] ?? ''));
        if (!filter_var($paypalEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid PayPal demo email.';
        }
        $provider = 'PayPal Demo';
        $masked = $paypalEmail;
    }

    if (!$errors) {
        db()->beginTransaction();
        try {
            $stmt = db()->prepare('INSERT INTO payments (payment_reference, booking_id, user_id, payment_method, provider_name, masked_account, amount, status, transaction_message, paid_at) VALUES (?, ?, ?, ?, ?, ?, ?, "paid", "Demo payment approved. No real funds were transferred.", NOW())');
            $stmt->execute([payment_reference(), $booking['id'], $user['id'], $method, $provider, $masked, $booking['total_amount']]);
            $stmt = db()->prepare('UPDATE bookings SET status = "confirmed", payment_status = "paid" WHERE id = ?');
            $stmt->execute([$booking['id']]);
            notify_user((int) $user['id'], 'Payment successful', 'Your booking ' . $booking['booking_reference'] . ' is confirmed.', 'payment', (int) $booking['id']);
            notify_user((int) $booking['owner_id'], 'New booking received', $booking['workspace_name'] . ' received a confirmed booking.', 'booking', (int) $booking['id']);
            db()->commit();
            flash('success', 'Demo payment successful.');
            redirect('receipt.php?booking_id=' . $booking['id']);
        } catch (Throwable $exception) {
            db()->rollBack();
            error_log($exception->getMessage());
            $errors[] = 'Payment could not be recorded. Please try again.';
        }
    }
}

page_header('Demo Payment | Office Space Hub');
?>
<section class="page-head">
    <div class="container">
        <h1>Secure payment</h1>
        <p>Step 2 of 2. Demo Payment: No real funds will be transferred.</p>
    </div>
</section>

<div class="container">
    <?php foreach ($errors as $error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endforeach; ?>
    <div class="summary-grid">
        <div class="card">
            <h3>Choose payment method</h3>
            <form id="payForm" class="form" method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                <div class="pay-tabs">
                    <label class="pay-tab"><input type="radio" name="payment_method" value="card" <?= $method === 'card' ? 'checked' : '' ?>> <i class="fa-solid fa-credit-card" aria-hidden="true"></i> Card</label>
                    <label class="pay-tab"><input type="radio" name="payment_method" value="mobile_money" <?= $method === 'mobile_money' ? 'checked' : '' ?>> <i class="fa-solid fa-mobile-screen" aria-hidden="true"></i> Mobile money</label>
                    <label class="pay-tab"><input type="radio" name="payment_method" value="paypal" <?= $method === 'paypal' ? 'checked' : '' ?>> <i class="fa-brands fa-paypal" aria-hidden="true"></i> PayPal</label>
                </div>

                <div data-pay-section="card">
                    <div class="field"><label>Name on card</label><input name="card_name"></div>
                    <div class="field"><label>Card number</label><input name="card_number" maxlength="23" inputmode="numeric" placeholder="4242 4242 4242 4242"></div>
                    <div class="row-2">
                        <div class="field"><label>Expiry month</label><input name="exp_month" type="number" min="1" max="12" placeholder="12"></div>
                        <div class="field"><label>Expiry year</label><input name="exp_year" type="number" min="<?= date('Y') ?>" max="<?= date('Y') + 20 ?>" placeholder="<?= date('Y') + 1 ?>"></div>
                    </div>
                    <div class="field"><label>CVV</label><input name="cvv" maxlength="4" inputmode="numeric" data-digits-only></div>
                </div>

                <div data-pay-section="mobile_money">
                    <div class="field"><label>Provider</label><select name="provider"><option>M-Pesa</option><option>Airtel Money</option><option>Tigo Pesa</option><option>HaloPesa</option></select></div>
                    <div class="field"><label>Phone number</label><input name="mobile_phone" inputmode="numeric" maxlength="10" data-digits-only placeholder="0712345678"></div>
                </div>

                <div data-pay-section="paypal">
                    <div class="field"><label>PayPal demo email</label><input type="email" name="paypal_email" placeholder="demo@example.com"></div>
                </div>

                <button class="btn btn-primary btn-lg" type="submit"><i class="fa-solid fa-lock" aria-hidden="true"></i> Pay Now</button>
            </form>
        </div>

        <aside>
            <div class="card" style="position:sticky;top:88px">
                <h3>Payment summary</h3>
                <div class="kv"><span>Booking</span><strong><?= e($booking['booking_reference']) ?></strong></div>
                <div class="kv"><span>Workspace</span><strong><?= e($booking['workspace_name']) ?></strong></div>
                <div class="kv total"><span>Total amount</span><strong><?= money($booking['total_amount']) ?></strong></div>
                <p style="font-size:13px;color:#475569;margin-top:12px">Demo credentials are validated but no CVV, PIN, or password is stored.</p>
            </div>
        </aside>
    </div>
</div>
<script>
const sections = document.querySelectorAll("[data-pay-section]");
function syncPaymentFields() {
  const method = document.querySelector('input[name="payment_method"]:checked').value;
  sections.forEach((section) => {
    const visible = section.dataset.paySection === method;
    section.style.display = visible ? "block" : "none";
    section.querySelectorAll("input,select").forEach((input) => input.disabled = !visible);
  });
}
document.querySelectorAll('input[name="payment_method"]').forEach((item) => item.addEventListener("change", syncPaymentFields));
syncPaymentFields();
</script>
<?php page_footer(); ?>

