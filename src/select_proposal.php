<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connect.php';

// Ensure user is logged in
if (!isset($_SESSION['UserID'])) {
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['UserID']);
$role = $_SESSION['UserRole'] ?? '';
$client_id = $_SESSION['ClientID'] ?? null;

// Safe Session Fallback: Fetch ClientID from dbo.Clients if missing in session
if ($role === 'Client' && empty($client_id)) {
    $cid_stmt = sqlsrv_query($conn, "SELECT ClientID FROM dbo.Clients WHERE UserID = ?", [$user_id]);
    if ($cid_stmt && ($cid_row = sqlsrv_fetch_array($cid_stmt, SQLSRV_FETCH_ASSOC))) {
        $client_id = intval($cid_row['ClientID']);
        $_SESSION['ClientID'] = $client_id;
    }
}

$project_id = isset($_GET['project_id']) && is_numeric($_GET['project_id']) ? intval($_GET['project_id']) : null;

// Handle "Accept & Assign" form submission before header.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accept_proposal'])) {
    $proposal_id = intval($_POST['proposal_id']);
    $target_project_id = intval($_POST['project_id']);

    // Verify ownership (p.ClientID = ?) for Clients before accepting proposal
    if ($role === 'Client') {
        $fetch_sql = "SELECT pr.FreelancerID 
                      FROM dbo.Proposals pr
                      INNER JOIN dbo.Projects p ON pr.ProjectID = p.ProjectID
                      WHERE pr.ProposalID = ? AND pr.ProjectID = ? AND pr.ProposalStatus = 'Pending' AND p.ClientID = ?";
        $fetch_params = [$proposal_id, $target_project_id, $client_id];
    } else {
        $fetch_sql = "SELECT FreelancerID FROM dbo.Proposals WHERE ProposalID = ? AND ProjectID = ? AND ProposalStatus = 'Pending'";
        $fetch_params = [$proposal_id, $target_project_id];
    }

    $fetch_stmt = sqlsrv_query($conn, $fetch_sql, $fetch_params);

    if ($fetch_stmt && ($prop_row = sqlsrv_fetch_array($fetch_stmt, SQLSRV_FETCH_ASSOC))) {
        $freelancer_id = $prop_row['FreelancerID'];

        // Start SQL Server transaction
        sqlsrv_begin_transaction($conn);

        // 1. Update chosen proposal to 'Accepted'
        $acc_sql = "UPDATE dbo.Proposals SET ProposalStatus = 'Accepted' WHERE ProposalID = ?";
        $acc_stmt = sqlsrv_query($conn, $acc_sql, [$proposal_id]);

        // 2. Reject other proposals for the same project
        $rej_sql = "UPDATE dbo.Proposals SET ProposalStatus = 'Rejected' WHERE ProjectID = ? AND ProposalID != ?";
        $rej_stmt = sqlsrv_query($conn, $rej_sql, [$target_project_id, $proposal_id]);

        // 3. Insert into dbo.Project_Assignments (Member 4's trigger updates Projects.ProjectStatus to 'In Progress')
        $ins_sql = "INSERT INTO dbo.Project_Assignments (ProjectID, FreelancerID, ProposalID, AssignedDate) VALUES (?, ?, ?, GETDATE())";
        $ins_stmt = sqlsrv_query($conn, $ins_sql, [$target_project_id, $freelancer_id, $proposal_id]);

        if ($acc_stmt && $rej_stmt && $ins_stmt) {
            sqlsrv_commit($conn);
            $redirect_url = "select_proposal.php?" . ($project_id ? "project_id=$project_id&" : "") . "msg=" . urlencode("Proposal accepted and freelancer assigned! Project status is now In Progress.");
            header("Location: $redirect_url");
            exit();
        } else {
            sqlsrv_rollback($conn);
            $redirect_url = "select_proposal.php?" . ($project_id ? "project_id=$project_id&" : "") . "err=" . urlencode("Error assigning proposal.");
            header("Location: $redirect_url");
            exit();
        }
    } else {
        $redirect_url = "select_proposal.php?" . ($project_id ? "project_id=$project_id&" : "") . "err=" . urlencode("Unauthorized action or proposal is no longer pending.");
        header("Location: $redirect_url");
        exit();
    }
}

// Fetch proposals (filtered by p.ClientID for Clients and optional project_id, using fn_GetFreelancerAvgRating UDF)
$sql = "SELECT pr.ProposalID, pr.ProjectID, p.ProjectTitle, pr.FreelancerID, 
               u.FullName AS FreelancerName, f.Headline,
               dbo.fn_GetFreelancerAvgRating(pr.FreelancerID) AS AvgRating,
               pr.BidAmount, pr.EstimatedDays, pr.CoverLetter, pr.ProposalStatus
        FROM dbo.Proposals pr
        INNER JOIN dbo.Projects p ON pr.ProjectID = p.ProjectID
        INNER JOIN dbo.Freelancers f ON pr.FreelancerID = f.FreelancerID
        INNER JOIN dbo.Users u ON f.UserID = u.UserID
        WHERE 1=1 ";

$params = [];
if ($role === 'Client') {
    $sql .= "AND p.ClientID = ? ";
    $params[] = $client_id ?? 0;
}
if ($project_id) {
    $sql .= "AND pr.ProjectID = ? ";
    $params[] = $project_id;
}
$sql .= "ORDER BY pr.SubmittedDate DESC";

$stmt = sqlsrv_query($conn, $sql, $params);
$proposals = [];
if ($stmt) {
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $proposals[] = $row;
    }
}

require_once 'includes/header.php';
?>

<div class="container">
    <!-- Alerts -->
    <?php if (isset($_GET['msg'])): ?>
        <div style="background-color: rgba(34, 197, 94, 0.15); border: 1px solid #22c55e; color: #22c55e; padding: 12px; border-radius: 6px; margin-bottom: 20px;">
            <?= htmlspecialchars($_GET['msg']) ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['err'])): ?>
        <div style="background-color: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #ef4444; padding: 12px; border-radius: 6px; margin-bottom: 20px;">
            <?= htmlspecialchars($_GET['err']) ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <div>
                <h2 style="color: #38bdf8; margin: 0;">
                    <?= $project_id ? "Proposals for Project #$project_id" : "Submitted Project Proposals" ?>
                </h2>
                <p style="color: #94a3b8; font-size: 0.9em; margin-top: 5px;">
                    Review freelancer bids, average ratings, and cover letters to assign your project.
                </p>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="client_dashboard.php" style="border: 1px solid #475569; color: #cbd5e1; padding: 8px 14px; border-radius: 6px; text-decoration: none;">
                    &larr; Dashboard
                </a>
                <?php if ($project_id): ?>
                    <a href="manage_payments.php?project_id=<?= $project_id ?>" style="background-color: #38bdf8; color: #0f172a; font-weight: bold; padding: 8px 16px; border-radius: 6px; text-decoration: none;">
                        Manage Payment &rarr;
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; color: #f8fafc;">
                <thead>
                    <tr style="border-bottom: 2px solid #475569; text-align: left; color: #94a3b8;">
                        <th style="padding: 12px;">Project ID</th>
                        <th style="padding: 12px;">Freelancer (ID)</th>
                        <th style="padding: 12px;">Avg Rating</th>
                        <th style="padding: 12px;">Bid Amount</th>
                        <th style="padding: 12px;">Est. Days</th>
                        <th style="padding: 12px;">Cover Letter</th>
                        <th style="padding: 12px;">Status</th>
                        <th style="padding: 12px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($proposals) > 0): ?>
                        <?php foreach ($proposals as $row): ?>
                            <tr style="border-bottom: 1px solid #334155;">
                                <td style="padding: 12px;">
                                    <div style="color: #38bdf8; font-weight: bold;">#<?= $row['ProjectID'] ?></div>
                                    <div style="font-size: 0.85em; color: #cbd5e1;"><?= htmlspecialchars($row['ProjectTitle']) ?></div>
                                </td>
                                <td style="padding: 12px;">
                                    <div style="font-weight: 600;"><?= htmlspecialchars($row['FreelancerName']) ?> (#<?= $row['FreelancerID'] ?>)</div>
                                    <div style="color: #94a3b8; font-size: 0.8em;"><?= htmlspecialchars($row['Headline']) ?></div>
                                </td>
                                <td style="padding: 12px; color: #facc15; font-weight: bold;">
                                    ★ <?= number_format($row['AvgRating'], 2) ?>
                                </td>
                                <td style="padding: 12px; color: #38bdf8; font-weight: bold;">
                                    $<?= number_format($row['BidAmount'], 2) ?>
                                </td>
                                <td style="padding: 12px; color: #cbd5e1;"><?= $row['EstimatedDays'] ?> days</td>
                                <td style="padding: 12px; color: #cbd5e1; max-width: 260px; font-size: 0.9em;">
                                    <?= htmlspecialchars($row['CoverLetter']) ?>
                                </td>
                                <td style="padding: 12px;">
                                    <?php if ($row['ProposalStatus'] === 'Accepted'): ?>
                                        <span style="background-color: rgba(34, 197, 94, 0.2); color: #22c55e; padding: 4px 10px; border-radius: 12px; font-size: 0.85em; font-weight: 600;">
                                            Accepted
                                        </span>
                                    <?php elseif ($row['ProposalStatus'] === 'Rejected'): ?>
                                        <span style="background-color: rgba(239, 68, 68, 0.2); color: #ef4444; padding: 4px 10px; border-radius: 12px; font-size: 0.85em;">
                                            Rejected
                                        </span>
                                    <?php else: ?>
                                        <span style="background-color: rgba(56, 189, 248, 0.2); color: #38bdf8; padding: 4px 10px; border-radius: 12px; font-size: 0.85em;">
                                            Pending
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 12px;">
                                    <?php if ($row['ProposalStatus'] === 'Pending' && ($role === 'Client' || $role === 'Admin')): ?>
                                        <form method="POST" action="select_proposal.php<?= $project_id ? '?project_id=' . $project_id : '' ?>" style="margin: 0;" onsubmit="return confirm('Accept this proposal and assign the freelancer?');">
                                            <input type="hidden" name="proposal_id" value="<?= $row['ProposalID'] ?>">
                                            <input type="hidden" name="project_id" value="<?= $row['ProjectID'] ?>">
                                            <button type="submit" name="accept_proposal" style="background-color: #22c55e; color: #0f172a; font-weight: bold; padding: 6px 12px; border: none; border-radius: 5px; cursor: pointer; font-size: 0.85em;">
                                                Accept
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color: #94a3b8; font-size: 0.85em;">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="padding: 20px; text-align: center; color: #94a3b8;">No proposals found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>