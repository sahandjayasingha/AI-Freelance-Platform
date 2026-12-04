<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = basename($_SERVER['PHP_SELF']);
$userRole    = $_SESSION['UserRole'] ?? '';
$isLoggedIn  = isset($_SESSION['UserID']);

$drawerPages = [];
if ($isLoggedIn && $userRole === 'Freelancer') {
    $drawerPages = [
        'freelancer_dashboard.php',
        'freelancer_profile.php',
        'manage_skills.php',
        'manage_services.php',
        'browse_projects.php',
        'reviews.php'
    ];
} elseif ($isLoggedIn && $userRole === 'Client') {
    $drawerPages = [
        'client_dashboard.php',
        'post_project.php',
        'select_proposal.php',
        'manage_payments.php',
        'reviews.php',
        'client_profile.php',
        'browse_freelancers.php',
        'my_projects.php'
    ];
}

$showDrawer = in_array($currentPage, $drawerPages, true);

if ($showDrawer):
    $drawerEmail = $_SESSION['Email'] ?? '';
    if (empty($drawerEmail) && isset($conn) && $conn) {
        $emailStmt = sqlsrv_query($conn, "SELECT Email FROM Users WHERE UserID = ?", array($_SESSION['UserID']));
        if ($emailStmt && $emailRow = sqlsrv_fetch_array($emailStmt, SQLSRV_FETCH_ASSOC)) {
            $drawerEmail = $emailRow['Email'];
            $_SESSION['Email'] = $drawerEmail;
        }
    }
?>
<style>
    .nav-drawer {
        position: fixed;
        top: var(--header-height, 73px);
        left: 0;
        width: 270px;
        height: calc(100vh - var(--header-height, 73px));
        background-color: #1e293b;
        border-right: 1px solid #334155;
        z-index: 950;
        display: flex;
        flex-direction: column;
        box-shadow: 4px 4px 18px rgba(0, 0, 0, 0.35);
    }
    .drawer-header {
        background: linear-gradient(135deg, rgba(56, 189, 248, 0.22), rgba(2, 132, 199, 0.14));
        border-bottom: 1px solid #334155;
        border-bottom-right-radius: 20px;
        padding: 22px 20px 18px 20px;
    }
    .drawer-avatar {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background-color: #38bdf8;
        color: #0f172a;
        font-weight: 700;
        font-size: 1.1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 10px;
    }
    .drawer-user-name {
        color: #38bdf8;
        font-size: 1.08rem;
        font-weight: 700;
        margin: 0 0 4px 0;
    }
    .drawer-user-email {
        color: #cbd5e1;
        font-size: 0.83rem;
        margin: 0;
        word-break: break-all;
    }
    .drawer-menu {
        padding: 14px 12px 14px 0;
        display: flex;
        flex-direction: column;
        gap: 6px;
        flex: 1;
        overflow-y: auto;
    }
    .drawer-item {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 18px 12px 20px;
        color: #cbd5e1;
        text-decoration: none;
        font-size: 0.94rem;
        font-weight: 600;
        border-radius: 0 999px 999px 0;
        transition: background-color 0.2s ease, color 0.2s ease;
    }
    .drawer-item svg {
        width: 20px;
        height: 20px;
        flex-shrink: 0;
        fill: currentColor;
    }
    .drawer-item:hover,
    .drawer-item.active {
        background-color: rgba(56, 189, 248, 0.18);
        color: #38bdf8;
    }
    .drawer-divider {
        height: 1px;
        background-color: #334155;
        margin: 8px 0 8px 20px;
    }
    .drawer-item.logout-link {
        color: #ef4444;
    }
    .drawer-item.logout-link:hover {
        background-color: rgba(239, 68, 68, 0.15);
        color: #ef4444;
    }
    .drawer-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background-color: rgba(15, 23, 42, 0.72);
        z-index: 940;
    }

    @media (min-width: 901px) {
        body.has-drawer {
            padding-left: 270px !important;
        }
        body.has-drawer #mainTopHeader {
            margin-left: -270px !important;
            width: calc(100% + 270px) !important;
        }
        body.has-drawer .container,
        body.has-drawer main,
        body.has-drawer .page-wrapper {
            max-width: 1150px !important;
            width: 100% !important;
            margin-left: auto !important;
            margin-right: auto !important;
            padding-left: 28px !important;
            padding-right: 28px !important;
            box-sizing: border-box !important;
        }
    }

    @media (max-width: 900px) {
        body.has-drawer {
            padding-left: 0 !important;
        }
        body.has-drawer .container,
        body.has-drawer main {
            width: 100% !important;
            margin-left: auto !important;
            padding: 0 20px !important;
        }
        .nav-drawer {
            transform: translateX(-100%);
            transition: transform 0.28s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .nav-drawer.open {
            transform: translateX(0);
        }
        .drawer-backdrop.open {
            display: block;
        }
    }
</style>

<div id="drawerBackdrop" class="drawer-backdrop" onclick="toggleNavDrawer(false)"></div>

<aside id="leftNavDrawer" class="nav-drawer" aria-label="Navigation Drawer">
    <div class="drawer-header">
        <div class="drawer-avatar">
            <?php echo strtoupper(substr(trim($_SESSION['FullName']), 0, 1)); ?>
        </div>
        <h3 class="drawer-user-name"><?php echo htmlspecialchars($_SESSION['FullName']); ?></h3>
        <?php if (!empty($drawerEmail)): ?>
            <p class="drawer-user-email"><?php echo htmlspecialchars($drawerEmail); ?></p>
        <?php endif; ?>
    </div>

    <nav class="drawer-menu">
        <?php if ($userRole === 'Freelancer'): ?>
            <a href="freelancer_dashboard.php" class="drawer-item <?php echo $currentPage === 'freelancer_dashboard.php' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
                <span>Dashboard</span>
            </a>
            <a href="freelancer_profile.php" class="drawer-item <?php echo $currentPage === 'freelancer_profile.php' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24"><path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/></svg>
                <span>Edit Profile</span>
            </a>
            <a href="manage_skills.php" class="drawer-item <?php echo $currentPage === 'manage_skills.php' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24"><path d="M9 21c0 .5.4 1 1 1h4c.6 0 1-.5 1-1v-1H9v1zm3-19C8.1 2 5 5.1 5 9c0 2.4 1.2 4.5 3 5.7V17c0 .5.4 1 1 1h6c.6 0 1-.5 1-1v-2.3c1.8-1.3 3-3.4 3-5.7 0-3.9-3.1-7-7-7z"/></svg>
                <span>My AI Skills</span>
            </a>
            <a href="manage_services.php" class="drawer-item <?php echo $currentPage === 'manage_services.php' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24"><path d="M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.4z"/></svg>
                <span>My AI Services</span>
            </a>
            <a href="browse_projects.php" class="drawer-item <?php echo $currentPage === 'browse_projects.php' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24"><path d="M20 6h-4V4c0-1.1-.9-2-2-2h-4c-1.1 0-2 .9-2 2v2H4c-1.1 0-2 .9-2 2v11c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-6 0h-4V4h4v2z"/></svg>
                <span>Browse All Projects</span>
            </a>
        <?php elseif ($userRole === 'Client'): ?>
            <a href="client_dashboard.php" class="drawer-item <?php echo $currentPage === 'client_dashboard.php' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
                <span>Dashboard</span>
            </a>
            <a href="post_project.php" class="drawer-item <?php echo $currentPage === 'post_project.php' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                <span>Post New Project</span>
            </a>
            <a href="select_proposal.php" class="drawer-item <?php echo $currentPage === 'select_proposal.php' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg>
                <span>Manage Proposals</span>
            </a>
            <a href="manage_payments.php" class="drawer-item <?php echo $currentPage === 'manage_payments.php' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24"><path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/></svg>
                <span>Manage Payments</span>
            </a>
            <a href="reviews.php" class="drawer-item <?php echo $currentPage === 'reviews.php' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
                <span>Project Reviews</span>
            </a>
            <a href="client_profile.php" class="drawer-item <?php echo $currentPage === 'client_profile.php' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24"><path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/></svg>
                <span>Edit Profile</span>
            </a>
            <a href="browse_freelancers.php" class="drawer-item <?php echo $currentPage === 'browse_freelancers.php' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                <span>Find Freelancers</span>
            </a>
        <?php endif; ?>

        <div class="drawer-divider"></div>

        <a href="logout.php" class="drawer-item logout-link">
            <svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
            <span>Logout</span>
        </a>
    </nav>
</aside>

<script>
    document.body.classList.add('has-drawer');

    function syncDrawerHeight() {
        const topHeader = document.getElementById('mainTopHeader');
        if (topHeader) {
            document.documentElement.style.setProperty('--header-height', topHeader.offsetHeight + 'px');
        }
    }
    syncDrawerHeight();
    window.addEventListener('DOMContentLoaded', syncDrawerHeight);
    window.addEventListener('resize', syncDrawerHeight);

    function toggleNavDrawer(forceState) {
        const drawer = document.getElementById('leftNavDrawer');
        const backdrop = document.getElementById('drawerBackdrop');
        const shouldOpen = (typeof forceState === 'boolean') ? forceState : !drawer.classList.contains('open');
        drawer.classList.toggle('open', shouldOpen);
        backdrop.classList.toggle('open', shouldOpen);
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') toggleNavDrawer(false);
    });
</script>
<?php endif; ?>