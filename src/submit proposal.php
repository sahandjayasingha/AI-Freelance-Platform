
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

if (!isset($_SESSION['UserID']) || ($_SESSION['UserRole'] ?? '') !== 'Freelancer') {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['FreelancerID'])) {
    $stmt = m4_query($conn, "SELECT FreelancerID FROM dbo.Freelancers WHERE UserID = ?", [(int)$_SESSION['UserID']]);
    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

    if (!$row) {
        header("Location: login.php");
        exit;
    }

    $_SESSION['FreelancerID'] = (int)$row['FreelancerID'];
}

$freelancerId = (int)$_SESSION['FreelancerID'];
$projectId = (int)($_GET['project_id'] ?? $_POST['project_id'] ?? 0);
$error = '';

$stmt = m4_query($conn,
    "SELECT ProjectID, ProjectTitle, Description, Budget, Deadline
     FROM Projects WHERE ProjectID = ? AND ProjectStatus = 'Open'",
    [$projectId]);

$project = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$project) {
    header("Location: browse_projects.php");
    exit;
}

$stmt = m4_query($conn,
    "SELECT 1 FROM Proposals WHERE ProjectID = ? AND FreelancerID = ?",
    [$projectId, $freelancerId]);

$alreadyApplied = sqlsrv_has_rows($stmt);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$alreadyApplied) {
    $cover = trim($_POST['cover_letter'] ?? '');
    $bid = (float)($_POST['bid_amount'] ?? 0);
    $days = (int)($_POST['estimated_days'] ?? 0);

    if ($cover === '' || $bid <= 0 || $days <= 0) {
        $error = 'Please fill in all fields with valid values.';
    } else {
        $stmt = sqlsrv_query($conn,
            "INSERT INTO Proposals (ProjectID, FreelancerID, BidAmount, EstimatedDays, CoverLetter, ProposalStatus)
             VALUES (?, ?, ?, ?, ?, 'Pending')",
            [$projectId, $freelancerId, $bid, $days, $cover]);

        if ($stmt !== false) {
            header("Location: browse_projects.php?proposal=submitted");
            exit;
        }

        $error = 'Could not submit your proposal. Please try again.';
    }
}

require_once 'includes/header.php';
?>

<div class="container">

    <div class="card">

        <h2 style="color:#38bdf8; margin-bottom:8px;">
            <?= htmlspecialchars($project['ProjectTitle']) ?>
        </h2>

        <p style="color:#cbd5e1; margin-bottom:10px;">
            <?= nl2br(htmlspecialchars($project['Description'])) ?>
        </p>

        <p style="color:#94a3b8; font-size:14px;">
            Budget:
            <span style="color:#22c55e;">
                $<?= number_format((float)$project['Budget'], 2) ?>
            </span>

            &nbsp;|&nbsp;

            Deadline: <?= m4_date($project['Deadline']) ?>
        </p>

    </div>

    <div class="card">

        <h2 style="color:#38bdf8; margin-bottom:20px;">
            Submit Your Proposal
        </h2>

        <?php if ($error): ?>
            <div class="alert-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($alreadyApplied): ?>

            <div class="alert-error">
                You have already submitted a proposal for this project.
            </div>

        <?php else: ?>

            <form method="POST">

                <input type="hidden" name="project_id" value="<?= $projectId ?>">

                <div class="form-group">
                    <label>Bid Amount ($)</label>
                    <input type="number" name="bid_amount" step="0.01" min="1" required
                           value="<?= htmlspecialchars($_POST['bid_amount'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Estimated Delivery (days)</label>
                    <input type="number" name="estimated_days" min="1" required
                           value="<?= htmlspecialchars($_POST['estimated_days'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Cover Letter</label>
                    <textarea name="cover_letter" rows="6" required><?= htmlspecialchars($_POST['cover_letter'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn-submit">
                    Submit Proposal
                </button>

            </form>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
