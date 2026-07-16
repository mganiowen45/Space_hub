<?php
declare(strict_types=1);

function page_header(string $title = APP_NAME, string $active = ''): void
{
    $user = current_user();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($title) ?></title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
        <link rel="stylesheet" href="<?= url('style.css') ?>">
        <script defer src="<?= url('assets/app.js') ?>"></script>
    </head>
    <body>
    <header class="navbar">
        <div class="container nav-inner">
            <a href="<?= url('index.php') ?>" class="logo">
                <span class="logo-mark">OS</span><span>Office Space <strong>Hub</strong></span>
            </a>

            <nav class="nav-links" id="navLinks">
                <?= nav_link('index.php', 'Home', $active === 'home') ?>
                <?= nav_link('browse.php', 'Browse', $active === 'browse') ?>
                <?= nav_link('contact.php', 'About', $active === 'about') ?>
                <?= nav_link('contact.php#contact', 'Contact', $active === 'contact') ?>
            </nav>

            <div class="nav-actions">
                <?php if ($user): ?>
                    <a href="<?= url(role_home($user['role'])) ?>" class="btn btn-ghost">
                        <i class="fa-solid fa-user" aria-hidden="true"></i> Hi, <?= e(strtok($user['full_name'], ' ')) ?>
                    </a>
                    <a href="<?= url('logout.php') ?>" class="btn btn-primary">
                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Logout
                    </a>
                <?php else: ?>
                    <a href="<?= url('login.php') ?>" class="btn btn-ghost">Login</a>
                    <a href="<?= url('register.php') ?>" class="btn btn-primary">Register</a>
                <?php endif; ?>
                <button class="hamburger" id="hamburger" aria-label="Menu">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </header>
    <?php render_flash(); ?>
    <?php
}

function nav_link(string $href, string $label, bool $active = false): string
{
    return '<a href="' . e(url($href)) . '" class="' . ($active ? 'active' : '') . '">' . e($label) . '</a>';
}

function page_footer(): void
{
    ?>
    <footer class="footer">
        <div class="container footer-grid">
            <div>
                <a href="<?= url('index.php') ?>" class="logo logo-light">
                    <span class="logo-mark">OS</span><span>Office Space <strong>Hub</strong></span>
                </a>
                <p class="muted">Commercial office and co-working space booking platform.</p>
            </div>
            <div>
                <h4>Contact</h4>
                <p class="muted">hello@officespacehub.com<br>+255 612 733 711<br>Shaaban Robert St, Floor 4</p>
            </div>
            <div>
                <h4>Explore</h4>
                <ul>
                    <li><a href="<?= url('browse.php') ?>">Browse spaces</a></li>
                    <li><a href="<?= url('contact.php') ?>">About</a></li>
                    <li><a href="<?= url('contact.php#contact') ?>">Contact</a></li>
                    <li><a href="<?= url('register.php') ?>">List your space</a></li>
                </ul>
            </div>
            <div>
                <h4>Follow</h4>
                <div class="socials">
                    <a href="#" aria-label="X"><i class="fa-brands fa-x-twitter" aria-hidden="true"></i></a>
                    <a href="#" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in" aria-hidden="true"></i></a>
                    <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f" aria-hidden="true"></i></a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">&copy; <?= date('Y') ?> Office Space Hub. All rights reserved.</div>
    </footer>
    </body>
    </html>
    <?php
}

function dash_sidebar(string $active, string $role): void
{
    $menus = [
        'customer' => [
            ['h' => 'Account'],
            ['i' => 'fa-chart-line', 't' => 'Dashboard', 'k' => 'dashboard', 'href' => 'dashboard.php'],
            ['i' => 'fa-calendar-days', 't' => 'My Bookings', 'k' => 'bookings', 'href' => 'bookings.php'],
            ['i' => 'fa-heart', 't' => 'Favourites', 'k' => 'favorites', 'href' => 'favorites.php'],
            ['i' => 'fa-bell', 't' => 'Notifications', 'k' => 'notifications', 'href' => 'notification.php'],
            ['i' => 'fa-gear', 't' => 'Profile Settings', 'k' => 'profile', 'href' => 'profile.php'],
        ],
        'owner' => [
            ['h' => 'Owner'],
            ['i' => 'fa-chart-line', 't' => 'Dashboard', 'k' => 'dashboard', 'href' => 'owner.php'],
            ['i' => 'fa-building', 't' => 'My Listings', 'k' => 'listings', 'href' => 'manage-workspaces.php'],
            ['i' => 'fa-calendar-days', 't' => 'Bookings', 'k' => 'bookings', 'href' => 'bookings.php'],
            ['i' => 'fa-bell', 't' => 'Notifications', 'k' => 'notifications', 'href' => 'notification.php'],
            ['i' => 'fa-gear', 't' => 'Profile Settings', 'k' => 'profile', 'href' => 'profile.php'],
        ],
        'admin' => [
            ['h' => 'Admin'],
            ['i' => 'fa-chart-line', 't' => 'Dashboard', 'k' => 'dashboard', 'href' => 'admin.php'],
            ['i' => 'fa-users', 't' => 'Users', 'k' => 'users', 'href' => 'manage-users.php'],
            ['i' => 'fa-building', 't' => 'Workspaces', 'k' => 'workspaces', 'href' => 'manage-workspaces.php'],
            ['i' => 'fa-calendar-days', 't' => 'Bookings', 'k' => 'bookings', 'href' => 'bookings.php'],
            ['i' => 'fa-bell', 't' => 'Notifications', 'k' => 'notifications', 'href' => 'notification.php'],
            ['i' => 'fa-gear', 't' => 'Profile Settings', 'k' => 'profile', 'href' => 'profile.php'],
        ],
    ];

    foreach ($menus[$role] ?? $menus['customer'] as $item) {
        if (isset($item['h'])) {
            echo '<h4>' . e($item['h']) . '</h4>';
            continue;
        }
        echo '<a href="' . e(url($item['href'])) . '" class="' . ($active === $item['k'] ? 'active' : '') . '"><span><i class="fa-solid ' . e($item['i']) . '" aria-hidden="true"></i></span>' . e($item['t']) . '</a>';
    }

    echo '<a href="' . e(url('logout.php')) . '" style="margin-top:18px"><span><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i></span>Logout</a>';
}
