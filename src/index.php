<?php
require_once 'db_connect.php';
require_once 'includes/header.php';

$freelancerCount = 0;
$openProjectCount = 0;
$serviceCount = 0;
$latestProjects = [];
$featuredServices = [];

if ($conn) {
    $q1 = sqlsrv_query($conn, "SELECT COUNT(*) AS Total FROM dbo.Freelancers");
    if ($q1 && ($r1 = sqlsrv_fetch_array($q1, SQLSRV_FETCH_ASSOC))) {
        $freelancerCount = $r1['Total'];
    }

    $q2 = sqlsrv_query($conn, "SELECT COUNT(*) AS Total FROM dbo.Projects WHERE ProjectStatus = 'Open'");
    if ($q2 && ($r2 = sqlsrv_fetch_array($q2, SQLSRV_FETCH_ASSOC))) {
        $openProjectCount = $r2['Total'];
    }

    $q3 = sqlsrv_query($conn, "SELECT COUNT(*) AS Total FROM dbo.AI_Services");
    if ($q3 && ($r3 = sqlsrv_fetch_array($q3, SQLSRV_FETCH_ASSOC))) {
        $serviceCount = $r3['Total'];
    }

    $projSql = "SELECT TOP 3 ProjectID, Title, Description, Budget, Deadline, ProjectStatus 
                FROM dbo.Projects 
                WHERE ProjectStatus = 'Open' 
                ORDER BY ProjectID DESC";
    $projStmt = sqlsrv_query($conn, $projSql);
    if ($projStmt) {
        while ($row = sqlsrv_fetch_array($projStmt, SQLSRV_FETCH_ASSOC)) {
            $latestProjects[] = $row;
        }
    }

    $servSql = "SELECT TOP 3 s.ServiceID, s.Title, s.Description, s.BasePrice, s.DeliveryDays, u.FullName 
                FROM dbo.AI_Services s
                INNER JOIN dbo.Freelancers f ON s.FreelancerID = f.FreelancerID
                INNER JOIN dbo.Users u ON f.UserID = u.UserID
                ORDER BY s.ServiceID DESC";
    $servStmt = sqlsrv_query($conn, $servSql);
    if ($servStmt) {
        while ($row = sqlsrv_fetch_array($servStmt, SQLSRV_FETCH_ASSOC)) {
            $featuredServices[] = $row;
        }
    }
}

$role = $_SESSION['UserRole'] ?? '';
?>

<style>
    main {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 60px 20px;
    }
    .hero {
        text-align: center;
        max-width: 800px;
        margin-bottom: 48px;
    }
    .hero h1 {
        font-size: 2.8rem;
        margin-bottom: 16px;
        line-height: 1.2;
        color: #f8fafc;
    }
    .hero p {
        color: #94a3b8;
        font-size: 1.1rem;
        margin-bottom: 32px;
        line-height: 1.6;
    }
    .actions {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 16px;
    }
    .btn-outline {
        border: 1px solid #475569;
        color: #f8fafc;
        padding: 12px 24px;
        border-radius: 6px;
        text-decoration: none;
        font-weight: 600;
        transition: 0.2s;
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
        transition: 0.2s;
    }
    .btn-solid:hover {
        background-color: #0284c7;
        color: #ffffff;
    }
    .stats-bar {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        width: 100%;
        max-width: 1000px;
        margin-bottom: 56px;
    }
    .stat-card {
        background-color: #1e293b;
        border: 1px solid #334155;
        border-radius: 10px;
        padding: 24px;
        text-align: center;
    }
    .stat-card h2 {
        font-size: 2.2rem;
        color: #38bdf8;
        margin: 0 0 6px;
    }
    .stat-card span {
        color: #94a3b8;
        font-size: 0.95rem;
    }
    .section {
        width: 100%;
        max-width: 1000px;
        margin-bottom: 48px;
    }
    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        border-bottom: 1px solid #334155;
        padding-bottom: 12px;
    }
    .section-header h3 {
        font-size: 1.35rem;
        color: #f8fafc;
        margin: 0;
    }
    .section-header a {
        color: #38bdf8;
        text-decoration: none;
        font-size: 0.9rem;
        font-weight: 600;
    }
    .grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
        gap: 20px;
    }
    .card {
        background-color: #1e293b;
        border: 1px solid #334155;
        border-radius: 10px;
        padding: 22px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .card h4 {
        color: #f8fafc;
        font-size: 1.1rem;
        margin: 0 0 10px;
    }
    .card p {
        color: #94a3b8;
        font-size: 0.92rem;
        line-height: 1.5;
        margin: 0 0 18px;
    }
    .card-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 14px;
        border-top: 1px solid #334155;
        font-size: 0.88rem;
    }
    .price-tag {
        color: #4ade80;
        font-weight: 700;
        font-size: 1rem;
    }
    .sub-tag {
        color: #94a3b8;
    }
    .empty-box {
        background-color: #1e293b;
        border: 1px dashed #334155;
        border-radius: 10px;
        padding: 28px;
        text-align: center;
        color: #94a3b8;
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
    <section class="hero">
        <h1>Hire Top AI Talent &amp; Build Intelligent Solutions</h1>
        <p>Connect with verified machine learning engineers, data scientists, and AI developers for your next big project.</p>
        <div class="actions">
            <?php if ($role === 'Client'): ?>
                <a href="post_project.php" class="btn-solid">Post a Project</a>
                <a href="browse_freelancers.php" class="btn-outline">Find Freelancers</a>
            <?php elseif ($role === 'Freelancer'): ?>
                <a href="browse_projects.php" class="btn-solid">Browse Projects</a>
                <a href="manage_services.php" class="btn-outline">Manage My Services</a>
            <?php elseif ($role === 'Admin'): ?>
                <a href="admin_dashboard.php" class="btn-solid">Admin Control Panel</a>
                <a href="manager_dashboard.php" class="btn-outline">Platform Analytics</a>
            <?php else: ?>
                <a href="browse_freelancers.php" class="btn-solid">Find Freelancers</a>
                <a href="browse_projects.php" class="btn-outline">Browse Projects</a>
            <?php endif; ?>
        </div>
    </section>

    <section class="stats-bar">
        <div class="stat-card">
            <h2><?php echo (int)$freelancerCount; ?></h2>
            <span>Verified AI Specialists</span>
        </div>
        <div class="stat-card">
            <h2><?php echo (int)$openProjectCount; ?></h2>
            <span>Open AI Projects</span>
        </div>
        <div class="stat-card">
            <h2><?php echo (int)$serviceCount; ?></h2>
            <span>Ready-to-Hire AI Services</span>
        </div>
    </section>

    <section class="section">
        <div class="section-header">
            <h3>Latest Open Projects</h3>
            <a href="browse_projects.php">View All &rarr;</a>
        </div>
        <?php if (count($latestProjects) > 0): ?>
            <div class="grid">
                <?php foreach ($latestProjects as $proj): ?>
                    <div class="card">
                        <div>
                            <h4><?php echo htmlspecialchars($proj['Title']); ?></h4>
                            <p><?php echo htmlspecialchars(mb_strimwidth($proj['Description'] ?? '', 0, 110, '...')); ?></p>
                        </div>
                        <div class="card-meta">
                            <span class="price-tag">$<?php echo number_format((float)$proj['Budget'], 2); ?></span>
                            <span class="sub-tag">
                                <?php
                                if ($proj['Deadline'] instanceof DateTime) {
                                    echo 'Due: ' . $proj['Deadline']->format('Y-m-d');
                                } else {
                                    echo 'Status: ' . htmlspecialchars($proj['ProjectStatus']);
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-box">No open projects available right now. Clients can post a new AI project anytime.</div>
        <?php endif; ?>
    </section>

    <section class="section">
        <div class="section-header">
            <h3>Featured AI Services</h3>
            <a href="browse_freelancers.php">Explore &rarr;</a>
        </div>
        <?php if (count($featuredServices) > 0): ?>
            <div class="grid">
                <?php foreach ($featuredServices as $srv): ?>
                    <div class="card">
                        <div>
                            <h4><?php echo htmlspecialchars($srv['Title']); ?></h4>
                            <p><?php echo htmlspecialchars(mb_strimwidth($srv['Description'] ?? '', 0, 110, '...')); ?></p>
                        </div>
                        <div class="card-meta">
                            <span class="price-tag">From $<?php echo number_format((float)$srv['BasePrice'], 2); ?></span>
                            <span class="sub-tag">By <?php echo htmlspecialchars($srv['FullName']); ?> (<?php echo (int)$srv['DeliveryDays']; ?>d)</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-box">No AI services listed yet. Freelancers can publish service packages from their dashboard.</div>
        <?php endif; ?>
    </section>
</main>

<footer>
    &copy; 2026 AI Freelance Hub. All rights reserved.
</footer>
</body>
</html>