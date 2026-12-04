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
$_SESSION['Email'] = $freelancer['Email'];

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
    .dash-header {
        margin-bottom: 24px;
    }
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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

<div class="container">
    <div class="dash-header">
        <h2 style="color: #38bdf8; margin: 0 0 4px 0;">
            Welcome back, <?php echo htmlspecialchars($freelancer['FullName']); ?>
        </h2>
        <p style="color: #94a3b8; margin: 0; font-size: 0.95rem;">
            <?php echo htmlspecialchars($freelancer['Headline']); ?> &bull; Rate: $<?php echo number_format((float)$freelancer['HourlyRate'], 2); ?>/hr
        </p>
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
</body>
</html>