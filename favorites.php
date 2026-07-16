<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_role('customer');

if (is_post()) {
    verify_csrf();
    $workspaceId = (int) ($_POST['workspace_id'] ?? 0);
    $stmt = db()->prepare('DELETE FROM favourites WHERE user_id = ? AND workspace_id = ?');
    $stmt->execute([$user['id'], $workspaceId]);
    flash('success', 'Removed from favourites.');
    redirect('favorites.php');
}

$stmt = db()->prepare('SELECT w.*, (SELECT image_path FROM workspace_images wi WHERE wi.workspace_id = w.id ORDER BY wi.is_primary DESC, wi.id ASC LIMIT 1) AS primary_image,
    COALESCE((SELECT AVG(rating) FROM reviews r WHERE r.workspace_id = w.id AND r.status = "visible"), 0) AS avg_rating
    FROM favourites f JOIN workspaces w ON w.id = f.workspace_id WHERE f.user_id = ? ORDER BY f.created_at DESC');
$stmt->execute([$user['id']]);
$workspaces = $stmt->fetchAll();

page_header('Favourites | Office Space Hub');
?>
<div class="dash">
    <aside class="dash-side"><?php dash_sidebar('favorites', 'customer'); ?></aside>
    <main class="dash-main">
        <div class="dash-head"><h1>My favourites</h1><a href="<?= url('browse.php') ?>" class="btn btn-primary">Browse spaces</a></div>
        <div class="grid grid-3">
            <?php if (!$workspaces): ?><div class="empty" style="grid-column:1/-1"><h3>No favourites yet</h3><p>Save a workspace to keep track of it.</p></div><?php endif; ?>
            <?php foreach ($workspaces as $workspace): ?>
                <article class="ws-card">
                    <a href="<?= url('workspace.php?id=' . $workspace['id']) ?>" style="display:contents">
                        <div class="ws-img" style="background-image:url('<?= e(url(workspace_image($workspace))) ?>')"></div>
                        <div class="ws-body">
                            <div class="ws-title"><h3><?= e($workspace['name']) ?></h3><span class="ws-rating"><i class="fa-solid fa-star" aria-hidden="true"></i> <?= number_format((float) $workspace['avg_rating'], 1) ?></span></div>
                            <div class="ws-loc"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= e($workspace['district']) ?></div>
                        </div>
                    </a>
                    <form method="post" style="padding:0 18px 18px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="workspace_id" value="<?= (int) $workspace['id'] ?>">
                        <button class="btn btn-ghost" type="submit">Remove</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    </main>
</div>
<?php page_footer(); ?>

