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
$freelancer_id = $_SESSION['FreelancerID'] ?? null;

// Safe Session Fallback: Fetch ClientID from dbo.Clients if missing in session
if ($role === 'Client' && empty($client_id)) {
    $cid_stmt = sqlsrv_query($conn, "SELECT ClientID FROM dbo.Clients WHERE UserID = ?", [$user_id]);
    if ($cid_stmt && ($cid_row = sqlsrv_fetch_array($cid_stmt, SQLSRV_FETCH_ASSOC))) {
        $client_id = intval($cid_row['ClientID']);
        $_SESSION['ClientID'] = $client_id;
    }
}

$project_id = isset($_GET['project_id']) && is_numeric($_GET['project_id']) ? intval($_GET['project_id']) : null;

// Handle Payment Submission before header.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_payment'])) {
    $assignment_id = intval($_POST['assignment_id']);
    $amount_paid = floatval($_POST['amount_paid']);
    $payment_method = $_POST['payment_method'];

    if ($assignment_id > 0 && $amount_paid > 0) {
        // Verify project ownership (p.ClientID = ?) before processing payment
        if ($role === 'Client') {
            $own_sql = "SELECT pa.AssignmentID 
                        FROM dbo.Project_Assignments pa
                        INNER JOIN dbo.Projects p ON pa.ProjectID = p.ProjectID
                        WHERE pa.AssignmentID = ? AND p.ClientID = ?";
            $own_stmt = sqlsrv_query($conn, $own_sql, [$assignment_id, $client_id]);
        } else {
            $own_sql = "SELECT AssignmentID FROM dbo.Project_Assignments WHERE AssignmentID = ?";
            $own_stmt = sqlsrv_query($conn, $own_sql, [$assignment_id]);
        }

        if ($own_stmt && sqlsrv_fetch_array($own_stmt, SQLSRV_FETCH_ASSOC)) {
            // Insert into dbo.Payments using UDF dbo.fn_CalculateServiceFee(?)
            // Member 4's trigger (trg_UpdateProjectStatusOnPayment) automatically sets Projects.ProjectStatus = 'Completed'
            $ins_sql = "INSERT INTO dbo.Payments (AssignmentID, AmountPaid, PlatformFee, PaymentMethod, PaymentStatus, PaymentDate)
                        VALUES (?, ?, dbo.fn_CalculateServiceFee(?), ?, 'Completed', GETDATE())";
            $ins_stmt = sqlsrv_query($conn, $ins_sql, [$assignment_id, $amount_paid, $amount_paid, $payment_method]);

            // Update Project_Assignments.CompletionDate = GETDATE()
            $upd_sql = "UPDATE dbo.Project_Assignments SET CompletionDate = ISNULL(CompletionDate, GETDATE()) WHERE AssignmentID = ?";
            $upd_stmt = sqlsrv_query($conn, $upd_sql, [$assignment_id]);

            if ($ins_stmt && $upd_stmt) {
                $redirect_url = "manage_payments.php?" . ($project_id ? "project_id=$project_id&" : "") . "msg=" . urlencode("Payment of $" . number_format($amount_paid, 2) . " completed! Project status is now Completed.");
                header("Location: $redirect_url");
                exit();
            } else {
                $redirect_url = "manage_payments.php?" . ($project_id ? "project_id=$project_id&" : "") . "err=" . urlencode("Failed to record payment.");
                header("Location: $redirect_url");
                exit();
            }
        } else {
            $redirect_url = "manage_payments.php?" . ($project_id ? "project_id=$project_id&" : "") . "err=" . urlencode("Unauthorized payment attempt.");
            header("Location: $redirect_url");
            exit();
        }
    }
}

// 1. Fetch active assignments joined with Projects, Proposals, Freelancers, and Users
$assign_sql = "SELECT pa.AssignmentID, p.ProjectID, p.ProjectTitle, p.ProjectStatus,
                      u.FullName AS FreelancerName, pr.BidAmount AS AgreedAmount,
                      dbo.fn_CalculateServiceFee(pr.BidAmount) AS CalculatedFee,
                      (pr.BidAmount - dbo.fn_CalculateServiceFee(pr.BidAmount)) AS NetFreelancerPayout,
                      ISNULL((SELECT SUM(AmountPaid) FROM dbo.Payments WHERE AssignmentID = pa.AssignmentID AND PaymentStatus = 'Completed'), 0) AS TotalPaidSoFar
               FROM dbo.Project_Assignments pa
               INNER JOIN dbo.Projects p ON pa.ProjectID = p.ProjectID
               INNER JOIN dbo.Freelancers f ON pa.FreelancerID = f.FreelancerID
               INNER JOIN dbo.Users u ON f.UserID = u.UserID
               INNER JOIN dbo.Proposals pr ON pa.ProposalID = pr.ProposalID
               WHERE 1=1 ";

$assign_params = [];
if ($role === 'Client') {
    $assign_sql .= "AND p.ClientID = ? ";
    $assign_params[] = $client_id ?? 0;
}
if ($project_id) {
    $assign_sql .= "AND p.ProjectID = ? ";
    $assign_params[] = $project_id;
}
$assign_sql .= "ORDER BY pa.AssignedDate DESC";

$assign_stmt = sqlsrv_query($conn, $assign_sql, $assign_params);
$assignments = [];
if ($assign_stmt) {
    while ($row = sqlsrv_fetch_array($assign_stmt, SQLSRV_FETCH_ASSOC)) {
        $assignments[] = $row;
    }
}

// 2. Fetch Payment History
$hist_sql = "SELECT pay.PaymentID, pay.AssignmentID, p.ProjectID, p.ProjectTitle, u.FullName AS FreelancerName,
                    pay.AmountPaid, pay.PlatformFee, (pay.AmountPaid - pay.PlatformFee) AS NetPayout,
                    pay.PaymentMethod, pay.PaymentStatus, pay.PaymentDate
             FROM dbo.Payments pay
             INNER JOIN dbo.Project_Assignments pa ON pay.AssignmentID = pa.AssignmentID
             INNER JOIN dbo.Projects p ON pa.ProjectID = p.ProjectID
             INNER JOIN dbo.Freelancers f ON pa.FreelancerID = f.FreelancerID
             INNER JOIN dbo.Users u ON f.UserID = u.UserID
             WHERE 1=1 ";

$hist_params = [];
if ($role === 'Client') {
    $hist_sql .= "AND p.ClientID = ? ";
    $hist_params[] = $client_id ?? 0;
} elseif ($role === 'Freelancer' && $freelancer_id) {
    $hist_sql .= "AND pa.FreelancerID = ? ";
    $hist_params[] = $freelancer_id;
}
if ($project_id) {
    $hist_sql .= "AND p.ProjectID = ? ";
    $hist_params[] = $project_id;
}
$hist_sql .= "ORDER BY pay.PaymentDate DESC";

$hist_stmt = sqlsrv_query($conn, $hist_sql, $hist_params);
$payment_history = [];
if ($hist_stmt) {
    while ($row = sqlsrv_fetch_array($hist_stmt, SQLSRV_FETCH_ASSOC)) {
        $payment_history[] = $row;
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

    <!-- Active Assignment & Payment Summary Card -->
    <div class="card" style="margin-bottom: 25px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <div>
                <h2 style="color: #38bdf8; margin: 0;">
                    <?= $project_id ? "Assignment & Payment Summary (Project #$project_id)" : "Project Assignment & Payment Summary" ?>
                </h2>
                <p style="color: #94a3b8; font-size: 0.9em; margin-top: 5px;">
                    Platform service fee (10%) is calculated via <code>dbo.fn_CalculateServiceFee</code>.
                </p>
            </div>
            <a href="client_dashboard.php" style="border: 1px solid #475569; color: #cbd5e1; padding: 8px 14px; border-radius: 6px; text-decoration: none;">
                &larr; Back to Dashboard
            </a>
        </div>

        <?php if (count($assignments) > 0): ?>
            <?php foreach ($assignments as $a): 
                $remaining = max(0, $a['AgreedAmount'] - $a['TotalPaidSoFar']);
            ?>
            <div style="background-color: #0f172a; border: 1px solid #334155; border-radius: 8px; padding: 18px; margin-bottom: 15px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <div>
                        <span style="color: #38bdf8; font-weight: bold;">Assignment #<?= $a['AssignmentID'] ?></span> — 
                        <strong style="color: #f8fafc; font-size: 1.1em;"><?= htmlspecialchars($a['ProjectTitle']) ?></strong>
                        <span style="color: #94a3b8; font-size: 0.9em;">(Freelancer: <?= htmlspecialchars($a['FreelancerName']) ?>)</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="background-color: <?= $a['ProjectStatus'] === 'Completed' ? 'rgba(34, 197, 94, 0.2)' : 'rgba(56, 189, 248, 0.2)' ?>; 
                                     color: <?= $a['ProjectStatus'] === 'Completed' ? '#22c55e' : '#38bdf8' ?>; 
                                     padding: 4px 12px; border-radius: 12px; font-size: 0.85em; font-weight: bold;">
                            Status: <?= htmlspecialchars($a['ProjectStatus']) ?>
                        </span>

                        <?php if ($a['ProjectStatus'] === 'Completed'): ?>
                            <a href="reviews.php?project_id=<?= $a['ProjectID'] ?>" 
                               style="background-color: #38bdf8; color: #0f172a; font-weight: bold; padding: 5px 12px; border-radius: 6px; text-decoration: none; font-size: 0.85em;">
                                Leave a Review &rarr;
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Summary Metrics -->
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 15px;">
                    <div style="background-color: #1e293b; padding: 10px; border-radius: 6px;">
                        <div style="color: #94a3b8; font-size: 0.8em;">Agreed Bid (100%)</div>
                        <div style="color: #f8fafc; font-weight: bold; font-size: 1.1em;">$<?= number_format($a['AgreedAmount'], 2) ?></div>
                    </div>
                    <div style="background-color: #1e293b; padding: 10px; border-radius: 6px;">
                        <div style="color: #94a3b8; font-size: 0.8em;">Platform Fee (10%)</div>
                        <div style="color: #ef4444; font-weight: bold; font-size: 1.1em;">-$<?= number_format($a['CalculatedFee'], 2) ?></div>
                    </div>
                    <div style="background-color: #1e293b; padding: 10px; border-radius: 6px;">
                        <div style="color: #94a3b8; font-size: 0.8em;">Freelancer Net (90%)</div>
                        <div style="color: #22c55e; font-weight: bold; font-size: 1.1em;">$<?= number_format($a['NetFreelancerPayout'], 2) ?></div>
                    </div>
                    <div style="background-color: #1e293b; padding: 10px; border-radius: 6px;">
                        <div style="color: #94a3b8; font-size: 0.8em;">Paid / Remaining</div>
                        <div style="color: #38bdf8; font-weight: bold; font-size: 1.1em;">$<?= number_format($a['TotalPaidSoFar'], 2) ?> / $<?= number_format($remaining, 2) ?></div>
                    </div>
                </div>

                <!-- Submit Payment Form -->
                <?php if ($role !== 'Freelancer'): ?>
                <form method="POST" action="manage_payments.php<?= $project_id ? '?project_id=' . $project_id : '' ?>" 
                      style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 12px; align-items: end; border-top: 1px solid #334155; padding-top: 12px;">
                    <input type="hidden" name="assignment_id" value="<?= $a['AssignmentID'] ?>">

                    <div>
                        <label style="display: block; color: #cbd5e1; font-size: 0.85em; margin-bottom: 4px;">Amount to Pay ($)</label>
                        <input type="number" step="0.01" min="1" name="amount_paid" 
                               value="<?= $remaining > 0 ? number_format($remaining, 2, '.', '') : number_format($a['AgreedAmount'], 2, '.', '') ?>" 
                               required style="width: 100%; padding: 8px; background-color: #1e293b; color: #f8fafc; border: 1px solid #475569; border-radius: 5px;">
                    </div>

                    <div>
                        <label style="display: block; color: #cbd5e1; font-size: 0.85em; margin-bottom: 4px;">Payment Method</label>
                        <select name="payment_method" required style="width: 100%; padding: 8px; background-color: #1e293b; color: #f8fafc; border: 1px solid #475569; border-radius: 5px;">
                            <option value="Credit Card">Credit Card</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="PayPal">PayPal</option>
                            <option value="Crypto">Crypto</option>
                        </select>
                    </div>

                    <div>
                        <button type="submit" name="submit_payment" 
                                style="background-color: #22c55e; color: #0f172a; font-weight: bold; padding: 9px 18px; border: none; border-radius: 5px; cursor: pointer;">
                            Submit Payment
                        </button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color: #94a3b8;">No active project assignment found. Please accept a proposal first.</p>
        <?php endif; ?>
    </div>

    <!-- Payment Transaction History Table -->
    <div class="card">
        <h2 style="color: #38bdf8; margin-bottom: 15px;">Payment History</h2>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; color: #f8fafc;">
                <thead>
                    <tr style="border-bottom: 2px solid #475569; text-align: left; color: #94a3b8;">
                        <th style="padding: 12px;">Payment ID</th>
                        <th style="padding: 12px;">Project</th>
                        <th style="padding: 12px;">Freelancer</th>
                        <th style="padding: 12px;">Amount Paid (100%)</th>
                        <th style="padding: 12px;">Platform Fee (10%)</th>
                        <th style="padding: 12px;">Freelancer Net (90%)</th>
                        <th style="padding: 12px;">Method</th>
                        <th style="padding: 12px;">Status</th>
                        <th style="padding: 12px;">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($payment_history) > 0): ?>
                        <?php foreach ($payment_history as $pay): ?>
                            <tr style="border-bottom: 1px solid #334155;">
                                <td style="padding: 12px; color: #38bdf8; font-weight: bold;">#<?= $pay['PaymentID'] ?></td>
                                <td style="padding: 12px; font-weight: 600;"><?= htmlspecialchars($pay['ProjectTitle']) ?></td>
                                <td style="padding: 12px; color: #cbd5e1;"><?= htmlspecialchars($pay['FreelancerName']) ?></td>
                                <td style="padding: 12px;">$<?= number_format($pay['AmountPaid'], 2) ?></td>
                                <td style="padding: 12px; color: #ef4444;">-$<?= number_format($pay['PlatformFee'], 2) ?></td>
                                <td style="padding: 12px; color: #22c55e; font-weight: bold;">$<?= number_format($pay['NetPayout'], 2) ?></td>
                                <td style="padding: 12px; color: #cbd5e1;"><?= htmlspecialchars($pay['PaymentMethod']) ?></td>
                                <td style="padding: 12px;">
                                    <span style="background-color: rgba(34, 197, 94, 0.2); color: #22c55e; padding: 4px 10px; border-radius: 12px; font-size: 0.85em; font-weight: 600;">
                                        <?= htmlspecialchars($pay['PaymentStatus']) ?>
                                    </span>
                                </td>
                                <td style="padding: 12px; color: #94a3b8; font-size: 0.85em;">
                                    <?= ($pay['PaymentDate'] instanceof DateTime) ? $pay['PaymentDate']->format('Y-m-d H:i') : htmlspecialchars($pay['PaymentDate']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="padding: 20px; text-align: center; color: #94a3b8;">No payments recorded yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>