<?php
// determine active page and user permissions for navigation links
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$loggedIn = function_exists('is_logged_in') && is_logged_in();
$adminUser = function_exists('is_admin') && is_admin();
$usernameDisplay = htmlspecialchars((string)($_SESSION['username'] ?? ''), ENT_QUOTES, 'UTF-8');

// build link class with active state for the current page
$navClass = static function (string $file) use ($currentPage): string {
    return $currentPage === $file ? 'clf-nav-link is-active' : 'clf-nav-link';
};
?>
<style>
    .clf-navbar {
        background: #111827;
        color: #f9fafb;
        border-bottom: 1px solid #1f2937;
        font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
        font-size: 14px;
        line-height: 1.4;
        width: 100%;
        box-sizing: border-box;
    }
    .clf-navbar *, .clf-navbar *::before, .clf-navbar *::after {
        box-sizing: border-box;
    }
    .clf-navbar-inner {
        max-width: 1200px;
        margin: 0 auto;
        padding: 10px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px 16px;
    }
    .clf-nav-brand {
        color: #ffffff;
        text-decoration: none;
        font-weight: 700;
        font-size: 17px;
        letter-spacing: -0.01em;
        white-space: nowrap;
    }
    .clf-nav-brand:hover {
        color: #e5e7eb;
    }
    .clf-nav-links {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }
    .clf-nav-link {
        color: #d1d5db;
        text-decoration: none;
        padding: 6px 10px;
        border-radius: 6px;
        font-weight: 500;
        white-space: nowrap;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .clf-nav-link:hover {
        background: #1f2937;
        color: #ffffff;
    }
    .clf-nav-link.is-active {
        background: #2563eb;
        color: #ffffff;
    }
    .clf-nav-link.is-admin-link {
        color: #fcd34d;
    }
    .clf-nav-link.is-admin-link:hover {
        background: #374151;
        color: #fde68a;
    }
    .clf-nav-link.is-admin-link.is-active {
        background: #d97706;
        color: #ffffff;
    }
    .clf-nav-logout {
        background: #dc2626;
        color: #ffffff;
        text-decoration: none;
        padding: 6px 12px;
        border-radius: 6px;
        font-weight: 600;
        white-space: nowrap;
        margin-left: 4px;
    }
    .clf-nav-logout:hover {
        background: #b91c1c;
        color: #ffffff;
    }
    .clf-nav-user {
        color: #9ca3af;
        font-size: 13px;
        padding: 0 4px;
        white-space: nowrap;
    }
</style>
<nav class="clf-navbar" aria-label="Main navigation">
    <div class="clf-navbar-inner">
        <a class="clf-nav-brand" href="<?= $loggedIn ? 'items.php' : 'index.php' ?>">Campus Lost &amp; Found</a>
        <div class="clf-nav-links">
            <a class="<?= $navClass('items.php') ?>" href="items.php">Items</a>
            <a class="<?= $navClass('map.php') ?>" href="map.php">Map</a>
            <?php if ($loggedIn): ?>
                <a class="<?= $navClass('my_claims.php') ?>" href="my_claims.php">My Claims</a>
                <a class="<?= $navClass('claims_review.php') ?>" href="claims_review.php">Review Claims</a>
                <a class="<?= $navClass('messages.php') ?>" href="messages.php">Messages</a>
                <a class="<?= $navClass('profile.php') ?>" href="profile.php">Profile</a>
                <?php if ($adminUser): ?>
                    <a class="<?= $navClass('manage_users.php') ?> is-admin-link" href="manage_users.php">Manage Users</a>
                    <a class="<?= $navClass('manage_categories.php') ?> is-admin-link" href="manage_categories.php">Manage Categories</a>
                    <a class="<?= $navClass('manage_reports.php') ?> is-admin-link" href="manage_reports.php">Manage Reports</a>
                <?php endif; ?>
                <?php if ($usernameDisplay !== ''): ?>
                    <span class="clf-nav-user">@<?= $usernameDisplay ?></span>
                <?php endif; ?>
                <a class="clf-nav-logout" href="logout.php">Log Out</a>
            <?php else: ?>
                <a class="<?= $navClass('login.php') ?>" href="login.php">Sign In</a>
                <a class="<?= $navClass('register.php') ?>" href="register.php">Create Account</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
