<?php


session_start();

$dbCandidates = [
    __DIR__ . '/db_connect.php',
    __DIR__ . '/../db_connect.php',
    __DIR__ . '/config/db_connect.php',
    __DIR__ . '/../config/db_connect.php',
    __DIR__ . '/includes/db_connect.php',
    __DIR__ . '/../includes/db_connect.php',
];
$dbLoaded = false;
foreach ($dbCandidates as $candidate) {
    if (file_exists($candidate)) {
        require_once $candidate;
        $dbLoaded = true;
        break;
    }
}
if (!$dbLoaded) {
    die('Error: db_connect.php not found.');
}

$headerCandidates = [
    __DIR__ . '/../includes/header.php',
    __DIR__ . '/includes/header.php',
    __DIR__ . '/header.php',
    __DIR__ . '/../header.php',
];
foreach ($headerCandidates as $hCandidate) {
    if (file_exists($hCandidate)) {
        require_once $hCandidate;
        break;
    }
}


$paymentRows      = [];
$totalAgreedValue = 0.0;
$totalPlatformFee = 0.0;
$projectStatusMap = [];

$payStmt = sqlsrv_query($conn, "SELECT * FROM dbo.vw_ProjectPaymentSummary ORDER BY ProjectID DESC");
if ($payStmt) {
    while ($row = sqlsrv_fetch_array($payStmt, SQLSRV_FETCH_ASSOC)) {
        $paymentRows[] = $row;
        $totalAgreedValue += (float) ($row['AgreedPrice'] ?? 0);
        $totalPlatformFee += (float) ($row['PlatformFee'] ?? 0);

        $status = (string) ($row['ProjectStatus'] ?? 'Unknown');
        if (!isset($projectStatusMap[$status])) {
            $projectStatusMap[$status] = ['count' => 0, 'value' => 0.0];
        }
        $projectStatusMap[$status]['count']++;
        $projectStatusMap[$status]['value'] += (float) ($row['AgreedPrice'] ?? 0);
    }
}


$freelancerPerfRows = [];
$perfStmt = sqlsrv_query($conn, "
    SELECT *
    FROM dbo.vw_FreelancerPerformance
    ORDER BY TotalEarnings DESC, AverageRating DESC
");
if ($perfStmt) {
    while ($row = sqlsrv_fetch_array($perfStmt, SQLSRV_FETCH_ASSOC)) {
        $freelancerPerfRows[] = $row;
    }
}


$skillSearchTerm = isset($_GET['skill']) ? trim($_GET['skill']) : 'AI';
$skillSearchRows = [];
$sp1Exists       = false;

$checkSp1 = sqlsrv_query($conn, "SELECT OBJECT_ID('dbo.sp_SearchFreelancersBySkill', 'P') AS sp_id");
if ($checkSp1 && ($r1 = sqlsrv_fetch_array($checkSp1, SQLSRV_FETCH_ASSOC)) && !empty($r1['sp_id'])) {
    $sp1Exists = true;
    $sp1Stmt = sqlsrv_query($conn, "{CALL dbo.sp_SearchFreelancersBySkill(?)}", [$skillSearchTerm]);
    if ($sp1Stmt) {
        do {
            while ($row = sqlsrv_fetch_array($sp1Stmt, SQLSRV_FETCH_ASSOC)) {
                $skillSearchRows[] = $row;
            }
        } while (sqlsrv_next_result($sp1Stmt));
    }
}


$skillReportRows = [];
$sp2Exists       = false;

$checkSp2 = sqlsrv_query($conn, "SELECT OBJECT_ID('dbo.sp_GetSkillServiceReport', 'P') AS sp_id");
if ($checkSp2 && ($r2 = sqlsrv_fetch_array($checkSp2, SQLSRV_FETCH_ASSOC)) && !empty($r2['sp_id'])) {
    $sp2Exists = true;
    $sp2Stmt = sqlsrv_query($conn, "{CALL dbo.sp_GetSkillServiceReport}");
    if ($sp2Stmt) {
        do {
            while ($row = sqlsrv_fetch_array($sp2Stmt, SQLSRV_FETCH_ASSOC)) {
                $skillReportRows[] = $row;
            }
        } while (sqlsrv_next_result($sp2Stmt));
    }
}
?>

<main class="container py-4" style="background-color: #0f172a; color: #e2e8f0; min-height: 80vh;">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1" style="color: #38bdf8;">Manager &amp; Decision-Maker Dashboard</h1>
            <p class="mb-0" style="color: #94a3b8;">Platform revenue, project status breakdown, freelancer performance, and skill reports.</p>
        </div>
        <a href="reviews.php" class="btn btn-sm" style="background-color: #1e293b; color: #38bdf8; border: 1px solid #38bdf8;">
            Manage Reviews
        </a>
    </div>

    
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card p-3" style="background-color: #1e293b; border: 1px solid #334155; color: #e2e8f0;">
                <div class="small" style="color: #94a3b8;">Total Platform Fee Revenue</div>
                <div class="h3 mt-1 mb-0" style="color: #38bdf8;">$<?= number_format($totalPlatformFee, 2) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-3" style="background-color: #1e293b; border: 1px solid #334155; color: #e2e8f0;">
                <div class="small" style="color: #94a3b8;">Total Project / Payment Value</div>
                <div class="h3 mt-1 mb-0" style="color: #e2e8f0;">$<?= number_format($totalAgreedValue, 2) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-3" style="background-color: #1e293b; border: 1px solid #334155; color: #e2e8f0;">
                <div class="small" style="color: #94a3b8;">Tracked Projects</div>
                <div class="h3 mt-1 mb-0" style="color: #38bdf8;"><?= count($paymentRows) ?></div>
            </div>
        </div>
    </div>

    
    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card p-4 h-100" style="background-color: #1e293b; border: 1px solid #334155; color: #e2e8f0;">
                <h2 class="h5 mb-3" style="color: #38bdf8;">Project Status Summary</h2>
                <div class="table-responsive">
                    <table class="table table-dark table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Projects</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($projectStatusMap as $statusLabel => $metrics): ?>
                                <tr>
                                    <td><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= (int) $metrics['count'] ?></td>
                                    <td>$<?= number_format((float) $metrics['value'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card p-4 h-100" style="background-color: #1e293b; border: 1px solid #334155; color: #e2e8f0;">
                <h2 class="h5 mb-3" style="color: #38bdf8;">Top Freelancer Analytics (vw_FreelancerPerformance)</h2>
                <div class="table-responsive">
                    <table class="table table-dark table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Freelancer</th>
                                <th>Completed</th>
                                <th>Total Earnings</th>
                                <th>Avg Rating</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($freelancerPerfRows as $perf): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) ($perf['FreelancerName'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= (int) ($perf['CompletedProjectsCount'] ?? 0) ?></td>
                                    <td>$<?= number_format((float) ($perf['TotalEarnings'] ?? 0), 2) ?></td>
                                    <td style="color: #38bdf8;"><?= number_format((float) ($perf['AverageRating'] ?? 0), 2) ?> / 5.00</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    
    <div class="card p-4 mb-4" style="background-color: #1e293b; border: 1px solid #334155; color: #e2e8f0;">
        <h2 class="h5 mb-3" style="color: #38bdf8;">Project Payment Summary (vw_ProjectPaymentSummary)</h2>
        <div class="table-responsive">
            <table class="table table-dark table-striped table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Project</th>
                        <th>Client</th>
                        <th>Freelancer</th>
                        <th>Amount / Budget</th>
                        <th>Platform Fee</th>
                        <th>Payment Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($paymentRows as $pRow): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) ($pRow['ProjectTitle'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($pRow['ClientName'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($pRow['FreelancerName'] ?? 'Unassigned'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>$<?= number_format((float) ($pRow['AgreedPrice'] ?? 0), 2) ?></td>
                            <td>$<?= number_format((float) ($pRow['PlatformFee'] ?? 0), 2) ?></td>
                            <td><?= htmlspecialchars((string) ($pRow['PaymentStatus'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card p-4 h-100" style="background-color: #1e293b; border: 1px solid #334155; color: #e2e8f0;">
                <h2 class="h5 mb-2" style="color: #38bdf8;">Freelancers by Skill (sp_SearchFreelancersBySkill)</h2>
                <form method="GET" action="manager_dashboard.php" class="d-flex gap-2 mb-3">
                    <input type="text" name="skill" class="form-control form-control-sm" style="background-color: #0f172a; color: #e2e8f0; border-color: #475569;" value="<?= htmlspecialchars($skillSearchTerm, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g., AI, Python, NLP">
                    <button type="submit" class="btn btn-sm" style="background-color: #38bdf8; color: #0f172a;">Search</button>
                </form>
                <?php if (!$sp1Exists): ?>
                    <p class="small mb-0" style="color: #94a3b8;">Stored procedure <code>sp_SearchFreelancersBySkill</code> has not been created in the database yet.</p>
                <?php elseif (empty($skillSearchRows)): ?>
                    <p class="small mb-0" style="color: #94a3b8;">No matching records returned.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-dark table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <?php foreach (array_keys($skillSearchRows[0]) as $colName): ?>
                                        <th><?= htmlspecialchars((string) $colName, ENT_QUOTES, 'UTF-8') ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($skillSearchRows as $sRow): ?>
                                    <tr>
                                        <?php foreach ($sRow as $val): ?>
                                            <td><?= htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8') ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card p-4 h-100" style="background-color: #1e293b; border: 1px solid #334155; color: #e2e8f0;">
                <h2 class="h5 mb-3" style="color: #38bdf8;">Skill Service Report (sp_GetSkillServiceReport)</h2>
                <?php if (!$sp2Exists): ?>
                    <p class="small mb-0" style="color: #94a3b8;">Stored procedure <code>sp_GetSkillServiceReport</code> has not been created in the database yet.</p>
                <?php elseif (empty($skillReportRows)): ?>
                    <p class="small mb-0" style="color: #94a3b8;">No report rows returned.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-dark table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <?php foreach (array_keys($skillReportRows[0]) as $colName): ?>
                                        <th><?= htmlspecialchars((string) $colName, ENT_QUOTES, 'UTF-8') ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($skillReportRows as $rRow): ?>
                                    <tr>
                                        <?php foreach ($rRow as $val): ?>
                                            <td><?= htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8') ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>