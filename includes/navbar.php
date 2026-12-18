<?php
/**
 * Shared navigation for all public pages and the admin dashboard.
 *
 * Account actions are driven by the existing login session:
 * - Guests see Login and Register.
 * - Signed-in users see their name and Logout.
 * - Admins also see a shortcut to the admin dashboard.
 *
 * Keep this file outside /admin so the same navigation works across the site.
 */

// Usually started by includes/header.php before HTML output. This guard also
// makes the navbar safe if it is included directly by another page.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isLoggedIn = isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
$userName = trim((string) ($_SESSION['user_name'] ?? 'Player'));
$userRole = strtolower((string) ($_SESSION['user_role'] ?? 'user'));
$isAdmin = $isLoggedIn && $userRole === 'admin';

$navigationItems = [
    ['label' => 'Home', 'href' => '/inferno-legend/', 'icon' => 'bi-house-door'],
    ['label' => 'Tournaments', 'href' => '/inferno-legend/pages/tournaments.php', 'icon' => 'bi-trophy'],
    ['label' => 'Teams', 'href' => '/inferno-legend/pages/teams.php', 'icon' => 'bi-people'],
    ['label' => 'Leaderboard', 'href' => '/inferno-legend/pages/leaderboard.php', 'icon' => 'bi-bar-chart'],
    ['label' => 'Schedule', 'href' => '/inferno-legend/pages/schedule.php', 'icon' => 'bi-calendar-event'],
    ['label' => 'News', 'href' => '/inferno-legend/pages/news.php', 'icon' => 'bi-newspaper'],
    ['label' => 'Contact', 'href' => '/inferno-legend/pages/contact.php', 'icon' => 'bi-headset'],
];
?>

<nav class="navbar navbar-expand-lg inferno-navbar sticky-top" aria-label="Main navigation">
    <div class="container">
        <a class="navbar-brand inferno-brand" href="/inferno-legend/" aria-label="INFERNO LEGEND home">
            <span class="brand-flame" aria-hidden="true">🔥</span>
            <span class="brand-text">INFERNO <span>LEGEND</span></span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <?php foreach ($navigationItems as $item): ?>
                    <?php
                    $isActive = $currentPath === $item['href']
                        || ($item['label'] === 'Home' && $currentPath === '/inferno-legend/index.php');
                    ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $isActive ? ' active' : '' ?>"
                           href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                            <i class="bi <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                            <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </li>
                <?php endforeach; ?>

                <?php if ($isLoggedIn): ?>
                    <!-- Signed-in account actions -->
                    <?php if ($isAdmin): ?>
                        <li class="nav-item account-nav-item">
                            <a class="btn btn-account-dashboard" href="/inferno-legend/admin/index.php">
                                <i class="bi bi-speedometer2" aria-hidden="true"></i>
                                Admin Dashboard
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item account-nav-item">
                        <span class="nav-account-name" title="Signed in as <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-person-circle" aria-hidden="true"></i>
                            <span><?= htmlspecialchars($userName !== '' ? $userName : 'Player', ENT_QUOTES, 'UTF-8') ?></span>
                        </span>
                    </li>
                    <li class="nav-item account-nav-item">
                        <a class="btn btn-account-logout" href="/inferno-legend/auth/logout.php">
                            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                            Logout
                        </a>
                    </li>
                <?php else: ?>
                    <!-- Guest account actions -->
                    <li class="nav-item account-nav-item">
                        <a class="btn btn-account-register" href="/inferno-legend/auth/register.php">
                            Register
                        </a>
                    </li>
                    <li class="nav-item account-nav-item">
                        <a class="btn btn-inferno" href="/inferno-legend/auth/login.php">
                            <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                            Login
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
