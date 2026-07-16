<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$id = (int) ($_GET['id'] ?? 0);
$workspace = get_workspace($id, true);
if (!$workspace) {
    http_response_code(404);
    page_header('Workspace not found');
    echo '<div class="container"><div class="empty"><h3>Workspace not found</h3><p>This workspace is not available publicly.</p></div></div>';
    page_footer();
    exit;
}

$user = current_user();
if (is_post()) {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'favourite') {
        $user = require_role('customer');
        if (has_favourite((int) $user['id'], (int) $workspace['id'])) {
            $stmt = db()->prepare('DELETE FROM favourites WHERE user_id = ? AND workspace_id = ?');
            $stmt->execute([$user['id'], $workspace['id']]);
            flash('success', 'Removed from favourites.');
        } else {
            $stmt = db()->prepare('INSERT IGNORE INTO favourites (user_id, workspace_id) VALUES (?, ?)');
            $stmt->execute([$user['id'], $workspace['id']]);
            flash('success', 'Saved to favourites.');
        }
        redirect('workspace.php?id=' . $workspace['id']);
    }
    if ($action === 'review') {
        $user = require_role('customer');
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $rating = (int) ($_POST['rating'] ?? 0);
        $comment = trim((string) ($_POST['comment'] ?? ''));
        $stmt = db()->prepare('SELECT * FROM bookings WHERE id = ? AND customer_id = ? AND workspace_id = ? AND status = "completed"');
        $stmt->execute([$bookingId, $user['id'], $workspace['id']]);
        $booking = $stmt->fetch();
        if (!$booking || $rating < 1 || $rating > 5 || strlen($comment) < 5 || strlen($comment) > 800) {
            flash('error', 'Review requires a completed booking, rating, and useful comment.');
        } else {
            $stmt = db()->prepare('INSERT INTO reviews (booking_id, customer_id, workspace_id, rating, comment) VALUES (?, ?, ?, ?, ?)');
            try {
                $stmt->execute([$bookingId, $user['id'], $workspace['id'], $rating, $comment]);
                flash('success', 'Review submitted. Thank you.');
            } catch (PDOException) {
                flash('error', 'This booking has already been reviewed.');
            }
        }
        redirect('workspace.php?id=' . $workspace['id']);
    }
}

$imagesStmt = db()->prepare('SELECT * FROM workspace_images WHERE workspace_id = ? ORDER BY is_primary DESC, id ASC');
$imagesStmt->execute([$workspace['id']]);
$images = $imagesStmt->fetchAll();
if (!$images) {
    $images = [['image_path' => 'images/ws.avif']];
}
$amenities = get_workspace_amenities((int) $workspace['id']);
$reviewsStmt = db()->prepare('SELECT r.*, u.full_name FROM reviews r JOIN users u ON u.id = r.customer_id WHERE r.workspace_id = ? AND r.status = "visible" ORDER BY r.created_at DESC');
$reviewsStmt->execute([$workspace['id']]);
$reviews = $reviewsStmt->fetchAll();
$reviewableBookings = [];
if ($user && $user['role'] === 'customer') {
    $stmt = db()->prepare('SELECT b.* FROM bookings b LEFT JOIN reviews r ON r.booking_id = b.id WHERE b.customer_id = ? AND b.workspace_id = ? AND b.status = "completed" AND r.id IS NULL');
    $stmt->execute([$user['id'], $workspace['id']]);
    $reviewableBookings = $stmt->fetchAll();
}

page_header($workspace['name'] . ' | Office Space Hub');
?>
<div class="container detail-wrap">
    <div class="gallery">
        <?php foreach (array_slice($images, 0, 5) as $image): ?>
            <div style="background-image:url('<?= e(url($image['image_path'])) ?>')"></div>
        <?php endforeach; ?>
    </div>

    <div class="detail-grid">
        <div class="detail-main">
            <h1><?= e($workspace['name']) ?></h1>
            <div class="detail-meta">
                <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= e($workspace['district']) ?>, <?= e($workspace['region']) ?></span>
                <span><i class="fa-solid fa-star" aria-hidden="true"></i> <?= number_format((float) $workspace['avg_rating'], 1) ?> (<?= (int) $workspace['review_count'] ?> reviews)</span>
                <span><i class="fa-solid fa-users" aria-hidden="true"></i> Up to <?= (int) $workspace['capacity'] ?> people</span>
                <span><i class="fa-solid fa-ruler-combined" aria-hidden="true"></i> <?= e($workspace['area_sqm']) ?> m&sup2;</span>
            </div>

            <div class="detail-section">
                <h2>About this space</h2>
                <p style="color:#475569"><?= e($workspace['description']) ?></p>
            </div>

            <div class="detail-section">
                <h2>Room dimensions</h2>
                <p><strong>Dimensions:</strong> <?= e($workspace['length_m']) ?> m x <?= e($workspace['width_m']) ?> m</p>
                <p><strong>Floor area:</strong> <?= e($workspace['area_sqm']) ?> m&sup2;</p>
            </div>

            <div class="detail-section">
                <h2>Amenities</h2>
                <div class="amenities">
                    <?php foreach ($amenities as $amenity): ?>
                        <div class="amenity"><i class="<?= e($amenity['icon_class']) ?>" aria-hidden="true"></i> <?= e($amenity['name']) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="detail-section">
                <h2>Availability</h2>
                <div class="calendar">
                    <?php foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $day): ?><div class="dow"><?= $day ?></div><?php endforeach; ?>
                    <?php for ($i = 0; $i < 28; $i++): ?>
                        <?php
                        $date = (new DateTimeImmutable())->modify("+{$i} day");
                        $blocked = !workspace_is_available((int) $workspace['id'], $date->format('Y-m-d 00:00:00'), $date->format('Y-m-d 23:59:59'));
                        ?>
                        <div class="day <?= $blocked ? 'busy' : 'free' ?>"><?= $date->format('j') ?></div>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="detail-section">
                <h2>Reviews</h2>
                <?php if (!$reviews): ?><p style="color:#475569">No reviews yet.</p><?php endif; ?>
                <?php foreach ($reviews as $review): ?>
                    <div class="review">
                        <div class="review-head">
                            <strong><?= e($review['full_name']) ?></strong>
                            <span class="review-stars"><?= str_repeat('<i class="fa-solid fa-star" aria-hidden="true"></i>', (int) $review['rating']) ?></span>
                        </div>
                        <p><?= e($review['comment']) ?></p>
                    </div>
                <?php endforeach; ?>

                <?php if ($reviewableBookings): ?>
                    <form class="form card" method="post" style="margin-top:16px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="review">
                        <h3>Leave a review</h3>
                        <div class="row-2">
                            <div class="field"><label>Completed booking</label><select name="booking_id"><?php foreach ($reviewableBookings as $booking): ?><option value="<?= (int) $booking['id'] ?>"><?= e($booking['booking_reference']) ?></option><?php endforeach; ?></select></div>
                            <div class="field"><label>Rating</label><input type="number" name="rating" min="1" max="5" required></div>
                        </div>
                        <div class="field"><label>Comment</label><textarea name="comment" rows="3" maxlength="800" required></textarea></div>
                        <button class="btn btn-primary" type="submit">Submit review</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <aside>
            <div class="book-card">
                <div class="price"><?= money($workspace['price_per_day']) ?> <span>/ day</span></div>
                <p style="color:#475569;font-size:13px;margin-top:4px">Demo payments only. No real funds are transferred.</p>
                <hr>
                <form method="get" action="<?= url('checkout.php') ?>" class="form">
                    <input type="hidden" name="workspace_id" value="<?= (int) $workspace['id'] ?>">
                    <div class="field">
                        <label>Booking type</label>
                        <select name="booking_type" required>
                            <option value="hourly">Hourly - <?= money($workspace['price_per_hour']) ?></option>
                            <option value="daily" selected>Daily - <?= money($workspace['price_per_day']) ?></option>
                            <option value="monthly">Monthly - <?= money($workspace['price_per_month']) ?></option>
                        </select>
                    </div>
                    <div class="field"><label>Start</label><input type="datetime-local" name="start" required min="<?= date('Y-m-d\TH:i') ?>"></div>
                    <div class="field"><label>End</label><input type="datetime-local" name="end" required min="<?= date('Y-m-d\TH:i') ?>"></div>
                    <button class="btn btn-primary btn-lg" type="submit">Book Now</button>
                </form>
                <?php if ($user && $user['role'] === 'customer'): ?>
                    <form method="post" class="form" style="margin-top:8px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="favourite">
                        <button class="btn btn-ghost" type="submit" style="width:100%">
                            <i class="fa-<?= has_favourite((int) $user['id'], (int) $workspace['id']) ? 'solid' : 'regular' ?> fa-heart" aria-hidden="true"></i>
                            <?= has_favourite((int) $user['id'], (int) $workspace['id']) ? 'Remove favourite' : 'Save to favourites' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div>
<?php page_footer(); ?>

