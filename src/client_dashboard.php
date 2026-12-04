<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connect.php';

if (!isset($_SESSION['UserID'])) {
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['UserID']);
$client_id = $_SESSION['ClientID'] ?? null;

$user_sql = "SELECT u.FullName, c.ClientID, c.CompanyName
             FROM dbo.Users u
             LEFT JOIN dbo.Clients c ON u.UserID = c.UserID
             WHERE u.UserID = ?";
$user_stmt = sqlsrv_query($conn, $user_sql, [$user_id]);
$user_info = $user_stmt ? sqlsrv_fetch_array($user_stmt, SQLSRV_FETCH_ASSOC) : null;

$full_name = $user_info['FullName'] ?? ($_SESSION['FullName'] ?? 'Client');
$company_name = $user_info['CompanyName'] ?? 'Client Account';

if (!$client_id && !empty($user_info['ClientID'])) {
    $client_id = intval($user_info['ClientID']);
    $_SESSION['ClientID'] = $client_id;
}

$projects = [];
$stats = [
    'total' => 0,
    'open' => 0,
    'in_progress' => 0,
    'completed' => 0,
    'total_spent' => 0.00
];

if ($client_id) {
    $proj_sql = "SELECT p.ProjectID, p.ProjectTitle, p.Budget, p.Deadline, p.ProjectStatus, p.PostedDate,
                        (SELECT COUNT(*) FROM dbo.Proposals pr WHERE pr.ProjectID = p.ProjectID) AS ProposalCount
                 FROM dbo.Projects p
                 WHERE p.ClientID = ?
                 ORDER BY p.PostedDate DESC";
    $proj_stmt = sqlsrv_query($conn, $proj_sql, [$client_id]);

    if ($proj_stmt) {
        while ($row = sqlsrv_fetch_array($proj_stmt, SQLSRV_FETCH_ASSOC)) {
            $projects[] = $row;
            $stats['total']++;
            if ($row['ProjectStatus'] === 'Open') $stats['open']++;
            elseif ($row['ProjectStatus'] === 'In Progress') $stats['in_progress']++;
            elseif ($row['ProjectStatus'] === 'Completed') $stats['completed']++;
        }
    }

    $spent_sql = "SELECT ISNULL(SUM(pay.AmountPaid), 0) AS TotalSpent
                  FROM dbo.Payments pay
                  INNER JOIN dbo.Project_Assignments pa ON pay.AssignmentID = pa.AssignmentID
                  INNER JOIN dbo.Projects p ON pa.ProjectID = p.ProjectID
                  WHERE p.ClientID = ? AND pay.PaymentStatus = 'Completed'";
    $spent_stmt = sqlsrv_query($conn, $spent_sql, [$client_id]);
    if ($spent_stmt && ($spent_row = sqlsrv_fetch_array($spent_stmt, SQLSRV_FETCH_ASSOC))) {
        $stats['total_spent'] = floatval($spent_row['TotalSpent']);
    }
}

require_once 'includes/header.php';
?>

<style>
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 18px;
        margin-bottom: 28px;
    }
    .stat-card {
        background-color: #1e293b;
        border: 1px solid #334155;
        border-radius: 10px;
        padding: 20px;
    }
    .panel-box {
        background-color: #1e293b;
        border: 1px solid #334155;
        border-radius: 10px;
        padding: 24px;
        margin-bottom: 25px;
    }
</style>

<div class="container" style="padding-top: 30px; padding-bottom: 40px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 25px;">
        <div>
            <h1 style="color: #38bdf8; margin: 0; font-size: 1.75em;">
                Welcome back, <?= htmlspecialchars($full_name) ?>
            </h1>
            <p style="color: #94a3b8; margin: 5px 0 0 0; font-size: 0.92em;">
                <?= htmlspecialchars($company_name) ?> - Manage your AI projects, proposals, and payments
            </p>
        </div>
        <a href="post_project.php" style="background-color: #38bdf8; color: #0f172a; font-weight: bold; padding: 10px 18px; border-radius: 6px; text-decoration: none;">
            Post a Project
        </a>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div style="color: #94a3b8; font-size: 0.78em; text-transform: uppercase; letter-spacing: 0.5px;">Total Projects</div>
            <div style="color: #38bdf8; font-size: 1.8em; font-weight: bold; margin-top: 8px;"><?= $stats['total'] ?></div>
        </div>
        <div class="stat-card">
            <div style="color: #94a3b8; font-size: 0.78em; text-transform: uppercase; letter-spacing: 0.5px;">Open Projects</div>
            <div style="color: #facc15; font-size: 1.8em; font-weight: bold; margin-top: 8px;"><?= $stats['open'] ?></div>
        </div>
        <div class="stat-card">
            <div style="color: #94a3b8; font-size: 0.78em; text-transform: uppercase; letter-spacing: 0.5px;">In Progress</div>
            <div style="color: #a855f7; font-size: 1.8em; font-weight: bold; margin-top: 8px;"><?= $stats['in_progress'] ?></div>
        </div>
        <div class="stat-card">
            <div style="color: #94a3b8; font-size: 0.78em; text-transform: uppercase; letter-spacing: 0.5px;">Total Spent</div>
            <div style="color: #22c55e; font-size: 1.8em; font-weight: bold; margin-top: 8px;">$<?= number_format($stats['total_spent'], 2) ?></div>
        </div>
    </div>

    <div class="panel-box">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
            <h3 style="color: #38bdf8; margin: 0;">My Posted Projects</h3>
            <span style="color: #94a3b8; font-size: 0.85em;">Showing your active and past projects</span>
        </div>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; color: #f8fafc;">
                <thead>
                    <tr style="border-bottom: 1px solid #334155; text-align: left; color: #94a3b8; font-size: 0.88em;">
                        <th style="padding: 12px;">Project Title</th>
                        <th style="padding: 12px;">Budget</th>
                        <th style="padding: 12px;">Deadline</th>
                        <th style="padding: 12px;">Proposals</th>
                        <th style="padding: 12px;">Status</th>
                        <th style="padding: 12px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($projects) > 0): ?>
                        <?php foreach ($projects as $p): ?>
                            <?php
                                $deadline_str = 'N/A';
                                if (!empty($p['Deadline'])) {
                                    $deadline_str = ($p['Deadline'] instanceof DateTime) ? $p['Deadline']->format('Y-m-d') : substr((string)$p['Deadline'], 0, 10);
                                }
                            ?>
                            <tr style="border-bottom: 1px solid #334155; font-size: 0.92em;">
                                <td style="padding: 14px 12px; font-weight: 600;">
                                    <?= htmlspecialchars($p['ProjectTitle']) ?>
                                </td>
                                <td style="padding: 14px 12px; color: #22c55e; font-weight: bold;">
                                    $<?= number_format($p['Budget'], 2) ?>
                                </td>
                                <td style="padding: 14px 12px; color: #cbd5e1;">
                                    <?= htmlspecialchars($deadline_str) ?>
                                </td>
                                <td style="padding: 14px 12px; color: #38bdf8; font-weight: bold;">
                                    <?= $p['ProposalCount'] ?>
                                </td>
                                <td style="padding: 14px 12px;">
                                    <?php if ($p['ProjectStatus'] === 'Open'): ?>
                                        <span style="background-color: rgba(56, 189, 248, 0.15); color: #38bdf8; padding: 4px 10px; border-radius: 12px; font-size: 0.82em;">Open</span>
                                    <?php elseif ($p['ProjectStatus'] === 'In Progress'): ?>
                                        <span style="background-color: rgba(250, 204, 21, 0.15); color: #facc15; padding: 4px 10px; border-radius: 12px; font-size: 0.82em;">In Progress</span>
                                    <?php else: ?>
                                        <span style="background-color: rgba(34, 197, 94, 0.15); color: #22c55e; padding: 4px 10px; border-radius: 12px; font-size: 0.82em;">Completed</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 14px 12px;">
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                        <a href="select_proposal.php?project_id=<?= $p['ProjectID'] ?>" style="background-color: #38bdf8; color: #0f172a; font-weight: bold; padding: 6px 12px; border-radius: 5px; text-decoration: none; font-size: 0.82em;">
                                            Proposals
                                        </a>
                                        <?php if ($p['ProjectStatus'] === 'In Progress'): ?>
                                            <a href="manage_payments.php?project_id=<?= $p['ProjectID'] ?>" style="background-color: #22c55e; color: #0f172a; font-weight: bold; padding: 6px 12px; border-radius: 5px; text-decoration: none; font-size: 0.82em;">
                                                Pay
                                            </a>
                                        <?php elseif ($p['ProjectStatus'] === 'Completed'): ?>
                                            <a href="reviews.php?project_id=<?= $p['ProjectID'] ?>" style="border: 1px solid #facc15; color: #facc15; padding: 5px 11px; border-radius: 5px; text-decoration: none; font-size: 0.82em;">
                                                Review
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="padding: 25px; text-align: center; color: #94a3b8;">
                                No projects posted yet. Click <strong>Post a Project</strong> to create your first AI project.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>