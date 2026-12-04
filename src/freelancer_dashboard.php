<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connect.php';

if (!isset($_SESSION['UserID']) || $_SESSION['UserRole'] !== 'Freelancer') {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['UserID'];

$flSql = "SELECT f.FreelancerID, f.Headline, f.HourlyRate, f.AverageRating, u.FullName, u.Email
          FROM Freelancers f
          INNER JOIN Users u ON f.UserID = u.UserID
          WHERE f.UserID = ?";
$flStmt = sqlsrv_query($conn, $flSql, array($userId));
$freelancer = ($flStmt) ? sqlsrv_fetch_array($flStmt, SQLSRV_FETCH_ASSOC) : null;

if (!$freelancer) {
    require_once 'includes/header.php';
    echo '<div class="container"><div class="alert-error">Freelancer profile not found. Please contact support.</div></div></body></html>';
    exit();
}

$freelancerId = $freelancer['FreelancerID'];
$_SESSION['FreelancerID'] = $freelancerId;

$activeJobsSql = "SELECT COUNT(*) AS Total
                  FROM Project_Assignments pa
                  INNER JOIN Projects p ON pa.ProjectID = p.ProjectID
                  WHERE pa.FreelancerID = ? AND p.ProjectStatus = 'In Progress'";
$activeStmt = sqlsrv_query($conn, $activeJobsSql, array($freelancerId));
$activeJobs = ($activeStmt && $row = sqlsrv_fetch_array($activeStmt, SQLSRV_FETCH_ASSOC)) ? (int)$row['Total'] : 0;

$pendingPropSql = "SELECT COUNT(*) AS Total
                   FROM Proposals
                   WHERE FreelancerID = ? AND ProposalStatus = 'Pending'";
$pendingStmt = sqlsrv_query($conn, $pendingPropSql, array($freelancerId));
$pendingProposals = ($pendingStmt && $row = sqlsrv_fetch_array($pendingStmt, SQLSRV_FETCH_ASSOC)) ? (int)$row['Total'] : 0;

$earningsSql = "SELECT ISNULL(SUM(pay.AmountPaid - pay.PlatformFee), 0) AS NetEarnings
                FROM Payments pay
                INNER JOIN Project_Assignments pa ON pay.AssignmentID = pa.AssignmentID
                WHERE pa.FreelancerID = ? AND pay.PaymentStatus = 'Completed'";
$earnStmt = sqlsrv_query($conn, $earningsSql, array($freelancerId));
$totalEarnings = ($earnStmt && $row = sqlsrv_fetch_array($earnStmt, SQLSRV_FETCH_ASSOC)) ? (float)$row['NetEarnings'] : 0.00;

$ratingSql = "SELECT AVG(CAST(Rating AS DECIMAL(3,2))) AS CalcRating, COUNT(*) AS ReviewCount
              FROM Reviews
              WHERE RevieweeUserID = ?";
$ratingStmt = sqlsrv_query($conn, $ratingSql, array($userId));
$ratingRow = ($ratingStmt) ? sqlsrv_fetch_array($ratingStmt, SQLSRV_FETCH_ASSOC) : null;
$averageRating = ($ratingRow && $ratingRow['ReviewCount'] > 0)
    ? (float)$ratingRow['CalcRating']
    : (float)$freelancer['AverageRating'];

$assignedSql = "SELECT p.ProjectID, p.ProjectTitle, p.Budget, p.Deadline, p.ProjectStatus,
                       pa.AssignedDate, c.CompanyName, u.FullName AS ClientName, pr.BidAmount
                FROM Project_Assignments pa
                INNER JOIN Projects p   ON pa.ProjectID = p.ProjectID
                INNER JOIN Clients c    ON p.ClientID = c.ClientID
                INNER JOIN Users u      ON c.UserID = u.UserID
                INNER JOIN Proposals pr ON pa.ProposalID = pr.ProposalID
                WHERE pa.FreelancerID = ?
                ORDER BY pa.AssignedDate DESC";
$assignedStmt = sqlsrv_query($conn, $assignedSql, array($freelancerId));
$assignedProjects = [];
if ($assignedStmt) {
    while ($row = sqlsrv_fetch_array($assignedStmt, SQLSRV_FETCH_ASSOC)) {
        $assignedProjects[] = $row;
    }
}

$openProjectsSql = "SELECT TOP 8 p.ProjectID, p.ProjectTitle, p.Budget, p.Deadline, p.PostedDate,
                           c.CompanyName, c.Country,
                           STRING_AGG(s.SkillName, ', ') AS RequiredSkills
                    FROM Projects p
                    INNER JOIN Clients c ON p.ClientID = c.ClientID
                    LEFT JOIN Project_Requirements prq ON p.ProjectID = prq.ProjectID
                    LEFT JOIN AI_Skills s ON prq.SkillID = s.SkillID
                    WHERE p.ProjectStatus = 'Open'
                      AND p.ProjectID NOT IN (
                          SELECT ProjectID FROM Proposals WHERE FreelancerID = ?
                      )
                    GROUP BY p.ProjectID, p.ProjectTitle, p.Budget, p.Deadline, p.PostedDate, c.CompanyName, c.Country
                    ORDER BY p.PostedDate DESC";
$openStmt = sqlsrv_query($conn, $openProjectsSql, array($freelancerId));
$openProjects = [];
if ($openStmt) {
    while ($row = sqlsrv_fetch_array($openStmt, SQLSRV_FETCH_ASSOC)) {
        $openProjects[] = $row;
    }
}

$proposalsSql = "SELECT pr.ProposalID, pr.BidAmount, pr.EstimatedDays, pr.ProposalStatus, pr.SubmittedDate,
                        p.ProjectID, p.ProjectTitle, p.Budget AS ClientBudget
                 FROM Proposals pr
                 INNER JOIN Projects p ON pr.ProjectID = p.ProjectID
                 WHERE pr.FreelancerID = ?
                 ORDER BY pr.SubmittedDate DESC";
$propStmt = sqlsrv_query($conn, $proposalsSql, array($freelancerId));
$submittedProposals = [];
if ($propStmt) {
    while ($row = sqlsrv_fetch_array($propStmt, SQLSRV_FETCH_ASSOC)) {
        $submittedProposals[] = $row;
    }
}

function formatSqlDate($dateVal) {
    if ($dateVal instanceof DateTime) {
        return $dateVal->format('Y-m-d');
    }
    return $dateVal ? htmlspecialchars((string)$dateVal) : 'N/A';
}

require_once 'includes/header.php';
?>

<style>
    .drawer-backdrop {
        position: fixed;
        inset: 0;
        background-color: rgba(15, 23, 42, 0.72);
        z-index: 998;
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.25s ease, visibility 0.25s ease;
    }
    .drawer-backdrop.open {
        opacity: 1;
        visibility: visible;
    }

    .nav-drawer {
        position: fixed;
        top: 0;
        left: 0;
        width: 290px;
        max-width: 82vw;
        height: 100vh;
        background-color: #1e293b;
        border-right: 1px solid #334155;
        z-index: 999;
        transform: translateX(-100%);
        transition: transform 0.28s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex;
        flex-direction: column;
        box-shadow: 6px 0 24px rgba(0, 0, 0, 0.45);
    }
    .nav-drawer.open {
        transform: translateX(0);
    }

    .drawer-header {
        background: linear-gradient(135deg, rgba(56, 189, 248, 0.22), rgba(2, 132, 199, 0.14));
        border-bottom: 1px solid #334155;
        border-bottom-right-radius: 20px;
        padding: 28px 22px 22px 22px;
        position: relative;
    }
    .drawer-close-btn {
        position: absolute;
        top: 14px;
        right: 14px;
        background: transparent;
        border: none;
        color: #cbd5e1;
        font-size: 1.4rem;
        line-height: 1;
        cursor: pointer;
        padding: 4px 8px;
        border-radius: 6px;
    }
    .drawer-close-btn:hover {
        background-color: rgba(56, 189, 248, 0.15);
        color: #38bdf8;
    }
    .drawer-avatar {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background-color: #38bdf8;
        color: #0f172a;
        font-weight: 700;
        font-size: 1.2rem;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 14px;
    }
    .drawer-user-name {
        color: #38bdf8;
        font-size: 1.2rem;
        font-weight: 700;
        margin: 0 0 4px 0;
    }
    .drawer-user-email {
        color: #cbd5e1;
        font-size: 0.86rem;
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
        gap: 16px;
        padding: 13px 20px 13px 22px;
        color: #cbd5e1;
        text-decoration: none;
        font-size: 0.96rem;
        font-weight: 600;
        border-radius: 0 999px 999px 0;
        transition: background-color 0.2s ease, color 0.2s ease;
    }
    .drawer-item svg {
        width: 21px;
        height: 21px;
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
        margin: 8px 0 8px 22px;
    }
    .drawer-item.logout-link {
        color: #ef4444;
    }
    .drawer-item.logout-link:hover {
        background-color: rgba(239, 68, 68, 0.15);
        color: #ef4444;
    }

    .drawer-toggle-btn {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background-color: #1e293b;
        color: #38bdf8;
        border: 1px solid #334155;
        padding: 10px 14px;
        border-radius: 8px;
        font-size: 0.95rem;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.2s, border-color 0.2s;
    }
    .drawer-toggle-btn:hover {
        background-color: rgba(56, 189, 248, 0.15);
        border-color: #38bdf8;
    }

    .dash-header {
        display: flex;
        align-items: center;
        gap: 16px;
        margin-bottom: 24px;
        flex-wrap: wrap;
    }
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 16px;
        margin-bottom: 28px;
    }
    .kpi-card {
        background-color: #1e293b;
        border: 1px solid #334155;
        border-radius: 8px;
        padding: 18px 20px;
    }
    .kpi-label {
        color: #94a3b8;
        font-size: 0.85rem;
        margin-bottom: 6px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .kpi-value {
        font-size: 1.75rem;
        font-weight: 700;
        color: #f8fafc;
    }
    .dash-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 12px;
        font-size: 0.92rem;
    }
    .dash-table th {
        text-align: left;
        padding: 10px 12px;
        color: #94a3b8;
        border-bottom: 1px solid #475569;
        font-weight: 600;
    }
    .dash-table td {
        padding: 12px;
        border-bottom: 1px solid #334155;
        color: #cbd5e1;
        vertical-align: middle;
    }
    .badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 600;
    }
    .badge-success { background-color: rgba(34, 197, 94, 0.15); color: #22c55e; border: 1px solid #22c55e; }
    .badge-warning { background-color: rgba(245, 158, 11, 0.15); color: #f59e0b; border: 1px solid #f59e0b; }
    .badge-danger  { background-color: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid #ef4444; }
    .badge-info    { background-color: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid #38bdf8; }
    .btn-sm {
        display: inline-block;
        background-color: #38bdf8;
        color: #0f172a;
        padding: 6px 12px;
        border-radius: 5px;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.85rem;
    }
    .btn-sm:hover {
        background-color: #0284c7;
        color: #f8fafc;
    }
</style>

<div id="drawerBackdrop" class="drawer-backdrop" onclick="toggleNavDrawer(false)"></div>

<aside id="freelancerNavDrawer" class="nav-drawer" aria-label="Freelancer Navigation Drawer">
    <div class="drawer-header">
        <button type="button" class="drawer-close-btn" onclick="toggleNavDrawer(false)" aria-label="Close menu">&times;</button>
        <div class="drawer-avatar">
            <?php echo strtoupper(substr(trim($freelancer['FullName']), 0, 1)); ?>
        </div>
        <h3 class="drawer-user-name"><?php echo htmlspecialchars($freelancer['FullName']); ?></h3>
        <p class="drawer-user-email"><?php echo htmlspecialchars($freelancer['Email']); ?></p>
    </div>

    <nav class="drawer-menu">
        <a href="freelancer_dashboard.php" class="drawer-item active">
            <svg viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
            <span>Dashboard</span>
        </a>

        <a href="freelancer_profile.php" class="drawer-item">
            <svg viewBox="0 0 24 24"><path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/></svg>
            <span>Edit Profile</span>
        </a>

        <a href="manage_skills.php" class="drawer-item">
            <svg viewBox="0 0 24 24"><path d="M9 21c0 .5.4 1 1 1h4c.6 0 1-.5 1-1v-1H9v1zm3-19C8.1 2 5 5.1 5 9c0 2.4 1.2 4.5 3 5.7V17c0 .5.4 1 1 1h6c.6 0 1-.5 1-1v-2.3c1.8-1.3 3-3.4 3-5.7 0-3.9-3.1-7-7-7z"/></svg>
            <span>My AI Skills</span>
        </a>

        <a href="manage_services.php" class="drawer-item">
            <svg viewBox="0 0 24 24"><path d="M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.4z"/></svg>
            <span>My AI Services</span>
        </a>

        <a href="browse_projects.php" class="drawer-item">
            <svg viewBox="0 0 24 24"><path d="M20 6h-4V4c0-1.1-.9-2-2-2h-4c-1.1 0-2 .9-2 2v2H4c-1.1 0-2 .9-2 2v11c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-6 0h-4V4h4v2z"/></svg>
            <span>Browse All Projects</span>
        </a>

        <div class="drawer-divider"></div>

        <a href="logout.php" class="drawer-item logout-link">
            <svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
            <span>Logout</span>
        </a>
    </nav>
</aside>

<div class="container">
    <div class="dash-header">
        <button type="button" class="drawer-toggle-btn" onclick="toggleNavDrawer(true)" aria-label="Open navigation menu">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor">
                <path d="M3 6h18v2H3V6zm0 5h18v2H3v-2zm0 5h18v2H3v-2z"/>
            </svg>
            <span>Menu</span>
        </button>

        <div>
            <h2 style="color: #38bdf8; margin: 0 0 4px 0;">
                Welcome back, <?php echo htmlspecialchars($freelancer['FullName']); ?>
            </h2>
            <p style="color: #94a3b8; margin: 0; font-size: 0.95rem;">
                <?php echo htmlspecialchars($freelancer['Headline']); ?> &bull; Rate: $<?php echo number_format((float)$freelancer['HourlyRate'], 2); ?>/hr
            </p>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">Active Jobs</div>
            <div class="kpi-value" style="color: #38bdf8;"><?php echo $activeJobs; ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Pending Proposals</div>
            <div class="kpi-value" style="color: #f59e0b;"><?php echo $pendingProposals; ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Total Earnings</div>
            <div class="kpi-value" style="color: #22c55e;">$<?php echo number_format($totalEarnings, 2); ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Average Rating</div>
            <div class="kpi-value" style="color: #f8fafc;">&#9733; <?php echo number_format($averageRating, 2); ?></div>
        </div>
    </div>

    <div class="card" style="margin-bottom: 24px;">
        <h3 style="color: #38bdf8; margin-top: 0;">Assigned Projects</h3>
        <?php if (count($assignedProjects) > 0): ?>
            <div style="overflow-x: auto;">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th>Project Title</th>
                            <th>Client / Company</th>
                            <th>Agreed Bid</th>
                            <th>Deadline</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assignedProjects as $proj): ?>
                            <?php
                                $statusClass = 'badge-info';
                                if ($proj['ProjectStatus'] === 'Completed') $statusClass = 'badge-success';
                                elseif ($proj['ProjectStatus'] === 'In Progress') $statusClass = 'badge-warning';
                                elseif ($proj['ProjectStatus'] === 'Cancelled') $statusClass = 'badge-danger';
                            ?>
                            <tr>
                                <td style="color: #f8fafc; font-weight: 600;"><?php echo htmlspecialchars($proj['ProjectTitle']); ?></td>
                                <td><?php echo htmlspecialchars($proj['CompanyName'] ?: $proj['ClientName']); ?></td>
                                <td style="color: #22c55e; font-weight: 600;">$<?php echo number_format((float)$proj['BidAmount'], 2); ?></td>
                                <td><?php echo formatSqlDate($proj['Deadline']); ?></td>
                                <td><span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($proj['ProjectStatus']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="color: #94a3b8; margin-bottom: 0;">You do not have any assigned projects yet. Submit proposals on open projects below to get started.</p>
        <?php endif; ?>
    </div>

    <div class="card" style="margin-bottom: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
            <h3 style="color: #38bdf8; margin: 0;">Available Open Projects</h3>
            <span style="color: #94a3b8; font-size: 0.85rem;">Showing latest open opportunities</span>
        </div>

        <?php if (count($openProjects) > 0): ?>
            <div style="overflow-x: auto;">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th>Project Title</th>
                            <th>Required AI Skills</th>
                            <th>Client</th>
                            <th>Budget</th>
                            <th>Deadline</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($openProjects as $open): ?>
                            <tr>
                                <td style="color: #f8fafc; font-weight: 600;"><?php echo htmlspecialchars($open['ProjectTitle']); ?></td>
                                <td><?php echo htmlspecialchars($open['RequiredSkills'] ?: 'General AI'); ?></td>
                                <td><?php echo htmlspecialchars(($open['CompanyName'] ?: 'Client') . ' (' . $open['Country'] . ')'); ?></td>
                                <td style="color: #22c55e; font-weight: 600;">$<?php echo number_format((float)$open['Budget'], 2); ?></td>
                                <td><?php echo formatSqlDate($open['Deadline']); ?></td>
                                <td>
                                    <a href="submit_proposal.php?project_id=<?php echo (int)$open['ProjectID']; ?>" class="btn-sm">Apply</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="color: #94a3b8; margin-bottom: 0;">No new open projects available right now.</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3 style="color: #38bdf8; margin-top: 0;">Submitted Proposals</h3>
        <?php if (count($submittedProposals) > 0): ?>
            <div style="overflow-x: auto;">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th>Project</th>
                            <th>Client Budget</th>
                            <th>Your Bid</th>
                            <th>Est. Delivery</th>
                            <th>Submitted On</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($submittedProposals as $prop): ?>
                            <?php
                                $propBadge = 'badge-warning';
                                if ($prop['ProposalStatus'] === 'Accepted') $propBadge = 'badge-success';
                                elseif ($prop['ProposalStatus'] === 'Rejected') $propBadge = 'badge-danger';
                            ?>
                            <tr>
                                <td style="color: #f8fafc; font-weight: 600;"><?php echo htmlspecialchars($prop['ProjectTitle']); ?></td>
                                <td>$<?php echo number_format((float)$prop['ClientBudget'], 2); ?></td>
                                <td style="color: #38bdf8; font-weight: 600;">$<?php echo number_format((float)$prop['BidAmount'], 2); ?></td>
                                <td><?php echo (int)$prop['EstimatedDays']; ?> days</td>
                                <td><?php echo formatSqlDate($prop['SubmittedDate']); ?></td>
                                <td><span class="badge <?php echo $propBadge; ?>"><?php echo htmlspecialchars($prop['ProposalStatus']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="color: #94a3b8; margin-bottom: 0;">You haven't submitted any proposals yet.</p>
        <?php endif; ?>
    </div>
</div>

<script>
    function toggleNavDrawer(show) {
        const drawer = document.getElementById('freelancerNavDrawer');
        const backdrop = document.getElementById('drawerBackdrop');
        if (show) {
            drawer.classList.add('open');
            backdrop.classList.add('open');
        } else {
            drawer.classList.remove('open');
            backdrop.classList.remove('open');
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            toggleNavDrawer(false);
        }
    });
</script>
</body>
</html>