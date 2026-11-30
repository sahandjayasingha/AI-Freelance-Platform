<?php
require_once 'db_connect.php';
require_once 'includes/header.php';
$dbStatus = $conn ? "Database Connected" : "Connection Failed";
?>

<style>
    main {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
        padding: 60px 20px;
    }
    .status-badge {
        background-color: rgba(34, 197, 94, 0.15);
        color: #4ade80;
        border: 1px solid #22c55e;
        padding: 6px 16px;
        border-radius: 20px;
        font-size: 0.85rem;
        margin-bottom: 24px;
    }
    h1 {
        font-size: 2.8rem;
        max-width: 750px;
        margin-bottom: 16px;
        line-height: 1.2;
    }
    p {
        color: #94a3b8;
        max-width: 600px;
        font-size: 1.1rem;
        margin-bottom: 32px;
        line-height: 1.6;
    }
    .actions {
        display: flex;
        gap: 16px;
    }
    .btn-outline {
        border: 1px solid #475569;
        color: #f8fafc;
        padding: 12px 24px;
        border-radius: 6px;
        text-decoration: none;
        font-weight: 600;
    }
    .btn-outline:hover {
        border-color: #38bdf8;
        color: #38bdf8;
    }
    .btn-solid {
        background-color: #38bdf8;
        color: #0f172a;
        padding: 12px 24px;
        border-radius: 6px;
        text-decoration: none;
        font-weight: 600;
    }
    .btn-solid:hover {
        background-color: #0284c7;
        color: #ffffff;
    }
    footer {
        text-align: center;
        padding: 20px;
        background-color: #1e293b;
        color: #64748b;
        font-size: 0.9rem;
        border-top: 1px solid #334155;
    }
</style>

<main>
    <div class="status-badge">● System Online | <?php echo $dbStatus; ?></div>
    <h1>Hire Top AI Talent & Build Intelligent Solutions</h1>
    <p>Connect with verified machine learning engineers, data scientists, and AI developers for your next big project.</p>
    <div class="actions">
        <?php if (isset($_SESSION['UserRole']) && $_SESSION['UserRole'] === 'Client'): ?>
            <a href="post_project.php" class="btn-solid">Post a Project</a>
        <?php elseif (isset($_SESSION['UserRole']) && $_SESSION['UserRole'] === 'Freelancer'): ?>
            <a href="browse_projects.php" class="btn-solid">Browse Projects</a>
        <?php else: ?>
            <a href="register.php" class="btn-solid">Post a Project</a>
            <a href="browse_projects.php" class="btn-outline">Find Work</a>
        <?php endif; ?>
    </div>
</main>

<footer>
    &copy; 2026 AI Freelance Platform - Group Project
</footer>
</body>
</html>