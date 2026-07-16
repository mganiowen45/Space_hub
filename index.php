<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$stmt = db()->query('SELECT w.*, (SELECT image_path FROM workspace_images wi WHERE wi.workspace_id = w.id ORDER BY wi.is_primary DESC, wi.id ASC LIMIT 1) AS primary_image,
    COALESCE((SELECT AVG(rating) FROM reviews r WHERE r.workspace_id = w.id AND r.status = "visible"), 0) AS avg_rating
    FROM workspaces w WHERE w.status = "approved" ORDER BY w.created_at DESC LIMIT 6');
$featured = $stmt->fetchAll();

page_header(APP_NAME, 'home');
?>
<section class="hero">
    <div class="container hero-grid">
        <div>
            <div class="eyebrow"><i class="fa-solid fa-building" aria-hidden="true"></i> Office Space Hub</div>
            <h1>Find your next <span class="accent">workspace</span> in minutes.</h1>
            <p>Search approved offices, meeting rooms, and co-working spaces with clear dimensions, prices, and availability.</p>
            <form class="search-bar" method="get" action="<?= url('browse.php') ?>">
                <input name="q" placeholder="Search by location or workspace name">
                <select name="type">
                    <option value="">Any type</option>
                    <option>Co-working space</option>
                    <option>Private office</option>
                    <option>Meeting room</option>
                    <option>Conference hall</option>
                </select>
                <button class="btn btn-primary" type="submit"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Search</button>
            </form>
            <div class="hero-stats">
                <strong>12+</strong><span>Seeded spaces</span>
                <strong>3</strong><span>User roles</span>
                <strong>Demo</strong><span>Payments only</span>
            </div>
        </div>
        <div class="hero-card">
            <img src="<?= url('images/ws1.avif') ?>" alt="Bright co-working office">
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Featured workspaces</h2>
                <p>Approved spaces pulled directly from MySQL.</p>
            </div>
            <a href="<?= url('browse.php') ?>" class="btn btn-ghost">View all</a>
        </div>
        <div class="grid grid-3">
            <?php foreach ($featured as $workspace): ?>
                <article class="ws-card">
                    <a href="<?= url('workspace.php?id=' . $workspace['id']) ?>" style="display:contents">
                        <div class="ws-img" style="background-image:url('<?= e(url(workspace_image($workspace))) ?>')"></div>
                        <div class="ws-body">
                            <div class="ws-title">
                                <h3><?= e($workspace['name']) ?></h3>
                                <span class="ws-rating"><i class="fa-solid fa-star" aria-hidden="true"></i> <?= number_format((float) $workspace['avg_rating'], 1) ?></span>
                            </div>
                            <div class="ws-loc"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= e($workspace['district']) ?></div>
                            <div style="font-size:12px;color:#475569">
                                <i class="fa-solid fa-ruler-combined" aria-hidden="true"></i>
                                <?= e($workspace['length_m']) ?> m x <?= e($workspace['width_m']) ?> m, <?= e($workspace['area_sqm']) ?> m&sup2;
                            </div>
                            <div class="ws-foot">
                                <div class="ws-price"><?= money($workspace['price_per_day']) ?> <span>/ day</span></div>
                                <span class="btn btn-primary">View Details</span>
                            </div>
                        </div>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php page_footer(); ?>

