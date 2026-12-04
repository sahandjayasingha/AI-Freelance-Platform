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
        'browse_projects.php'
    ];
} elseif ($isLoggedIn && $userRole === 'Client') {
    $drawerPages = [
        'client_dashboard.php',
        'client_profile.php',
        'post_project.php',
        'my_projects.php'
    ];
}

$hasDrawer = in_array($currentPage, $drawerPages, true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Freelance Hub</title>
    <style>
        :root {
            --header-height: 73px;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body {
            background-color: #0f172a;
            color: #f8fafc;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        header {
            position: sticky;
            top: 0;
            z-index: 1000;
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 28px;
            background-color: #1e293b;
            border-bottom: 1px solid #334155;
        }
        .header-left {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: #38bdf8;
            text-decoration: none;
        }
        nav {
            display: flex;
            align-items: center;
            gap: 22px;
        }
        nav a {
            color: #cbd5e1;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }
        nav a:hover {
            color: #38bdf8;
        }
        .btn-nav {
            background-color: #38bdf8;
            color: #0f172a !important;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
        }
        .btn-nav:hover {
            background-color: #0284c7;
            color: #ffffff !important;
        }
        .btn-logout {
            background-color: #ef4444;
            color: #ffffff !important;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
        }
        .mobile-drawer-btn {
            display: none;
            align-items: center;
            justify-content: center;
            background-color: #0f172a;
            color: #38bdf8;
            border: 1px solid #334155;
            padding: 7px 10px;
            border-radius: 6px;
            cursor: pointer;
        }
        @media (max-width: 900px) {
            .mobile-drawer-btn {
                display: inline-flex;
            }
        }
        .container {
            width: 100%;
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
            flex: 1;
        }
        .card {
            background-color: #1e293b;
            border: 1px solid #334155;
            border-radius: 10px;
            padding: 30px;
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #cbd5e1;
            font-size: 0.95rem;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px 14px;
            background-color: #0f172a;
            border: 1px solid #475569;
            border-radius: 6px;
            color: #f8fafc;
            font-size: 1rem;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: #38bdf8;
        }
        .btn-submit {
            width: 100%;
            padding: 12px;
            background-color: #38bdf8;
            color: #0f172a;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-submit:hover {
            background-color: #0284c7;
            color: #ffffff;
        }
        .alert-error {
            background-color: rgba(239, 68, 68, 0.15);
            border: 1px solid #ef4444;
            color: #fca5a5;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .alert-success {
            background-color: rgba(34, 197, 94, 0.15);
            border: 1px solid #22c55e;
            color: #86efac;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body class="<?php echo $hasDrawer ? 'has-drawer' : ''; ?>">
    <header id="mainTopHeader">
        <div class="header-left">
            <?php if ($hasDrawer): ?>
                <button type="button" class="mobile-drawer-btn" onclick="toggleNavDrawer()" aria-label="Toggle navigation menu">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M3 6h18v2H3V6zm0 5h18v2H3v-2zm0 5h18v2H3v-2z"/>
                    </svg>
                </button>
            <?php endif; ?>
            <a href="index.php" class="logo">AI Freelance Hub</a>
        </div>
        <nav>
            <a href="index.php">Home</a>
            <?php if ($isLoggedIn): ?>
                <?php if ($userRole === 'Client'): ?>
                    <a href="client_dashboard.php">Dashboard</a>
                <?php elseif ($userRole === 'Freelancer'): ?>
                    <a href="freelancer_dashboard.php">Dashboard</a>
                <?php else: ?>
                    <a href="admin_dashboard.php">Admin Panel</a>
                <?php endif; ?>
                <a href="browse_projects.php">Browse Projects</a>
                <a href="browse_freelancers.php">Find Freelancers</a>
                <a href="logout.php" class="btn-logout">Logout (<?php echo htmlspecialchars($_SESSION['FullName']); ?>)</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php" class="btn-nav">Register</a>
            <?php endif; ?>
        </nav>
    </header>
    <?php require_once __DIR__ . '/side_drawer.php'; ?>