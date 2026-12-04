
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connect.php';

if (!function_exists('m4_query')) {
    function m4_query($conn, $sql, $params = []) {
        $stmt = sqlsrv_query($conn, $sql, $params);
        if ($stmt === false) {
            die('Database error: ' . htmlspecialchars(print_r(sqlsrv_errors(), true)));
        }
        return $stmt;
    }
}

if (!function_exists('m4_date')) {
    function m4_date($d) {
        return $d instanceof DateTime ? $d->format('Y-m-d') : htmlspecialchars((string)$d);
    }
}

if (!isset($_SESSION['UserID']) || ($_SESSION['UserRole'] ?? '') !== 'Client') {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['ClientID'])) {
    $stmt = m4_query($conn, "SELECT ClientID FROM dbo.Clients WHERE UserID = ?", [(int)$_SESSION['UserID']]);
    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

    if (!$row) {
        header("Location: login.php");
        exit;
    }

    $_SESSION['ClientID'] = (int)$row['ClientID'];
}

$clientId = (int)$_SESSION['ClientID'];

$stmt = m4_query($conn,
    "SELECT COUNT(*) AS Total,
            COALESCE(SUM(CASE WHEN ProjectStatus = 'In Progress' THEN 1 ELSE 0 END), 0) AS Active,
            COALESCE(SUM(CASE WHEN ProjectStatus = 'Completed' THEN 1 ELSE 0 END), 0) AS Completed
     FROM Projects WHERE ClientID = ?",
    [$clientId]);

$kpi = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

$stmt = m4_query($conn,
    "SELECT COALESCE(SUM(pay.AmountPaid), 0) AS TotalSpent
     FROM Payments pay
     JOIN Project_Assignments a ON a.AssignmentID = pay.AssignmentID
     JOIN Projects p ON p.ProjectID = a.ProjectID
     WHERE p.ClientID = ? AND pay.PaymentStatus = 'Completed'",
    [$clientId]);

$totalSpent = (float)sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)['TotalSpent'];

$stmt = m4_query($conn,
    "SELECT p.ProjectID, p.ProjectTitle, p.Budget, p.Deadline, p.ProjectStatus,
            (SELECT COUNT(*) FROM Proposals pr WHERE pr.ProjectID = p.ProjectID) AS ProposalCount
     FROM Projects p
     WHERE p.ClientID = ?
     ORDER BY p.PostedDate DESC",
    [$clientId]);

$projects = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $projects[] = $row;
}

$statusColor = [
    'Open' => '#38bdf8',
    'In Progress' => '#f59e0b',
    'Completed' => '#22c55e',
    'Cancelled' => '#ef4444'
];

require_once 'includes/header.php';
?>

<div class="container">

    <?php if (isset($_GET['posted'])): ?>
        <div class="alert-success">Your project was posted successfully!</div>
    <?php endif; ?>

    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h2 style="color:#38bdf8;">Client Dashboard</h2>
        <a href="post_project.php" class="btn-submit"
           style="width:auto; padding:10px 22px; text-decoration:none; display:inline-block;">+ Post a New Project</a>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:16px; margin-bottom:20px;">

        <div class="card" style="text-align:center;">
            <p style="color:#94a3b8;">Total Projects</p>
            <h2 style="color:#38bdf8;"><?= (int)$kpi['Total'] ?></h2>
        </div>

        <div class="card" style="text-align:center;">
            <p style="color:#94a3b8;">Active Projects</p>
            <h2 style="color:#f59e0b;"><?= (int)$kpi['Active'] ?></h2>
        </div>

        <div class="card" style="text-align:center;">
            <p style="color:#94a3b8;">Completed Projects</p>
            <h2 style="color:#22c55e;"><?= (int)$kpi['Completed'] ?></h2>
        </div>

        <div class="card" style="text-align:center;">
            <p style="color:#94a3b8;">Total Spent</p>
            <h2 style="color:#f8fafc;">$<?= number_format($totalSpent, 2) ?></h2>
        </div>

    </div>

    <div class="card">
        <h3 style="color:#38bdf8; margin-bottom:16px;">My Posted Projects</h3>

        <?php if (count($projects) === 0): ?>

            <p style="color:#94a3b8;">You haven't posted any projects yet.</p>

        <?php else: ?>

        <table style="width:100%; border-collapse:collapse;">

            <tr style="color:#94a3b8; text-align:left; border-bottom:1px solid #334155;">
                <th style="padding:10px;">Title</th>
                <th>Budget</th>
                <th>Deadline</th>
                <th>Status</th>
                <th>Proposals</th>
                <th>Actions</th>
            </tr>

            <?php foreach ($projects as $p): ?>

            <tr style="border-bottom:1px solid #334155;">

                <td style="padding:10px;">
                    <?= htmlspecialchars($p['ProjectTitle']) ?>
                </td>

                <td>
                    $<?= number_format((float)$p['Budget'], 2) ?>
                </td>

                <td>
                    <?= m4_date($p['Deadline']) ?>
                </td>

                <td style="color:<?= $statusColor[$p['ProjectStatus']] ?? '#cbd5e1' ?>; font-weight:600;">
                    <?= htmlspecialchars($p['ProjectStatus']) ?>
                </td>

                <td>
                    <?= (int)$p['ProposalCount'] ?>
                </td>

                <td style="white-space:nowrap;">

                    <?php if ($p['ProjectStatus'] === 'Open'): ?>
                        <a href="select_proposal.php?project_id=<?= (int)$p['ProjectID'] ?>" style="color:#38bdf8;">View Proposals</a>
                    <?php endif; ?>

                    <?php if ($p['ProjectStatus'] === 'In Progress'): ?>
                        <a href="manage_payments.php?project_id=<?= (int)$p['ProjectID'] ?>" style="color:#22c55e;">Make Payment</a>
                    <?php endif; ?>

                    <?php if ($p['ProjectStatus'] === 'Completed'): ?>
                        <a href="reviews.php?project_id=<?= (int)$p['ProjectID'] ?>" style="color:#f59e0b;">Leave Review</a>
                    <?php endif; ?>

                </td>

            </tr>

            <?php endforeach; ?>

        </table>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
