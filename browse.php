<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$q = trim((string) ($_GET['q'] ?? ''));
$type = trim((string) ($_GET['type'] ?? ''));
$district = trim((string) ($_GET['district'] ?? ''));
$maxPrice = (float) ($_GET['max_price'] ?? 3000000);
$capacity = max(0, (int) ($_GET['capacity'] ?? 0));
$sort = (string) ($_GET['sort'] ?? 'newest');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 6;
$offset = ($page - 1) * $perPage;

$where = ['w.status = "approved"'];
$params = [];
if ($q !== '') {
    $where[] = '(w.name LIKE ? OR w.description LIKE ? OR w.district LIKE ? OR w.region LIKE ?)';
    array_push($params, "%{$q}%", "%{$q}%", "%{$q}%", "%{$q}%");
}
if ($type !== '') {
    $where[] = 'w.workspace_type = ?';
    $params[] = $type;
}
if ($district !== '') {
    $where[] = 'w.district = ?';
    $params[] = $district;
}
if ($maxPrice > 0) {
    $where[] = 'w.price_per_day <= ?';
    $params[] = $maxPrice;
}
if ($capacity > 0) {
    $where[] = 'w.capacity >= ?';
    $params[] = $capacity;
}

$order = match ($sort) {
    'price_low' => 'w.price_per_day ASC',
    'price_high' => 'w.price_per_day DESC',
    'rating' => 'avg_rating DESC',
    default => 'w.created_at DESC',
};

$whereSql = implode(' AND ', $where);
$countStmt = db()->prepare("SELECT COUNT(*) FROM workspaces w WHERE {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));

$sql = "SELECT w.*, (SELECT image_path FROM workspace_images wi WHERE wi.workspace_id = w.id ORDER BY wi.is_primary DESC, wi.id ASC LIMIT 1) AS primary_image,
    COALESCE((SELECT AVG(rating) FROM reviews r WHERE r.workspace_id = w.id AND r.status = 'visible'), 0) AS avg_rating
    FROM workspaces w WHERE {$whereSql} ORDER BY {$order} LIMIT {$perPage} OFFSET {$offset}";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$workspaces = $stmt->fetchAll();

$types = db()->query('SELECT DISTINCT workspace_type FROM workspaces WHERE status = "approved" ORDER BY workspace_type')->fetchAll(PDO::FETCH_COLUMN);
$districts = db()->query('SELECT DISTINCT district FROM workspaces WHERE status = "approved" ORDER BY district')->fetchAll(PDO::FETCH_COLUMN);

page_header('Browse Workspaces | Office Space Hub', 'browse');
?>
<section class="page-head">
    <div class="container">
        <h1>Browse workspaces</h1>
        <p>Find the perfect space for your team, meeting, or event.</p>
    </div>
</section>

<div class="container">
    <div class="listing-wrap">
        <aside class="filters">
            <h3>Filters</h3>
            <form method="get" class="form">
                <div class="filter-block">
                    <h4>Search</h4>
                    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Location or name">
                </div>
                <div class="filter-block">
                    <h4>Workspace type</h4>
                    <select name="type">
                        <option value="">All types</option>
                        <?php foreach ($types as $item): ?><option <?= $type === $item ? 'selected' : '' ?>><?= e($item) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-block">
                    <h4>District</h4>
                    <select name="district">
                        <option value="">All districts</option>
                        <?php foreach ($districts as $item): ?><option <?= $district === $item ? 'selected' : '' ?>><?= e($item) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-block">
                    <h4>Maximum day price</h4>
                    <input type="number" name="max_price" min="0" step="1000" value="<?= e((string) $maxPrice) ?>">
                </div>
                <div class="filter-block">
                    <h4>Minimum capacity</h4>
                    <input type="number" name="capacity" min="0" value="<?= e((string) $capacity) ?>">
                </div>
                <button class="btn btn-primary" type="submit"><i class="fa-solid fa-filter" aria-hidden="true"></i> Apply filters</button>
            </form>
        </aside>

        <div>
            <div class="results-head">
                <h2><span><?= $total ?></span> workspaces</h2>
                <form method="get">
                    <input type="hidden" name="q" value="<?= e($q) ?>">
                    <input type="hidden" name="type" value="<?= e($type) ?>">
                    <input type="hidden" name="district" value="<?= e($district) ?>">
                    <input type="hidden" name="max_price" value="<?= e((string) $maxPrice) ?>">
                    <input type="hidden" name="capacity" value="<?= e((string) $capacity) ?>">
                    <select name="sort" onchange="this.form.submit()">
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                        <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                        <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Top rated</option>
                    </select>
                </form>
            </div>

            <div class="grid grid-3">
                <?php if (!$workspaces): ?>
                    <div class="empty" style="grid-column:1/-1"><h3>No matches</h3><p>Try widening your filters.</p></div>
                <?php endif; ?>
                <?php foreach ($workspaces as $workspace): ?>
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

            <div class="pagination">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <?php $query = array_merge($_GET, ['page' => $i]); ?>
                    <a class="<?= $i === $page ? 'on' : '' ?>" href="<?= url('browse.php?' . http_build_query($query)) ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        </div>
    </div>
</div>
<?php page_footer(); ?>

