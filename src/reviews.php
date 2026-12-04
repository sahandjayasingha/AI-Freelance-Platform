  <?php
/**
 * PUSL2019 Coursework - Member 6
 * File: src/reviews.php
 * Purpose: Submit star ratings (1-5) and comments for completed projects,
 *          and view existing reviews.
 */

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

$successMessage = '';
$errorMessage   = '';

// Use logged-in session user if set; otherwise allow selection from dropdown
$sessionUserId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $projectId      = isset($_POST['project_id']) ? (int) $_POST['project_id'] : 0;
    $reviewerUserId = $sessionUserId > 0 ? $sessionUserId : (isset($_POST['reviewer_user_id']) ? (int) $_POST['reviewer_user_id'] : 0);
    $revieweeUserId = isset($_POST['reviewee_user_id']) ? (int) $_POST['reviewee_user_id'] : 0;
    $rating         = isset($_POST['rating']) ? (int) $_POST['rating'] : 0;
    $comment        = isset($_POST['comment']) ? trim($_POST['comment']) : '';

    if ($projectId <= 0 || $reviewerUserId <= 0 || $revieweeUserId <= 0) {
        $errorMessage = 'Please select a completed project, reviewer, and recipient.';
    } elseif ($reviewerUserId === $revieweeUserId) {
        $errorMessage = 'Reviewer and reviewee cannot be the same user.';
    } elseif ($rating < 1 || $rating > 5) {
        $errorMessage = 'Rating must be between 1 and 5 stars.';
    } elseif ($comment === '') {
        $errorMessage = 'Please enter a review comment.';
    } else {
        // Confirm the selected project is Completed
        $checkSql  = "SELECT ProjectStatus FROM dbo.Projects WHERE ProjectID = ?";
        $checkStmt = sqlsrv_query($conn, $checkSql, [$projectId]);
        $projRow   = $checkStmt ? sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC) : null;

        if (!$projRow || strcasecmp((string) $projRow['ProjectStatus'], 'Completed') !== 0) {
            $errorMessage = 'Reviews can only be submitted for Completed projects.';
        } else {
            $insertSql = "
                INSERT INTO dbo.Reviews (ProjectID, ReviewerUserID, RevieweeUserID, Rating, Comment, ReviewDate)
                VALUES (?, ?, ?, ?, ?, GETDATE())
            ";
            $insertStmt = sqlsrv_query($conn, $insertSql, [
                $projectId,
                $reviewerUserId,
                $revieweeUserId,
                $rating,
                $comment
            ]);

            if ($insertStmt === false) {
                $errorMessage = 'Could not save review. Please check your inputs and database connection.';
            } else {
                $successMessage = 'Review submitted successfully.';
            }
        }
    }
}

// Fetch completed projects
$completedProjects = [];
$projStmt = sqlsrv_query($conn, "
    SELECT ProjectID, ProjectTitle
    FROM dbo.Projects
    WHERE ProjectStatus = 'Completed'
    ORDER BY ProjectID DESC
");
if ($projStmt) {
    while ($row = sqlsrv_fetch_array($projStmt, SQLSRV_FETCH_ASSOC)) {
        $completedProjects[] = $row;
    }
}

// Fetch users
$users = [];
$userStmt = sqlsrv_query($conn, "
    SELECT UserID, FullName, UserRole
    FROM dbo.Users
    ORDER BY FullName ASC
");
if ($userStmt) {
    while ($row = sqlsrv_fetch_array($userStmt, SQLSRV_FETCH_ASSOC)) {
        $users[] = $row;
    }
}

// Optional filter by project
$filterProjectId = isset($_GET['filter_project_id']) ? (int) $_GET['filter_project_id'] : 0;

$reviewsSql = "
    SELECT
        r.ReviewID,
        r.ProjectID,
        p.ProjectTitle,
        rev.FullName AS ReviewerName,
        ree.FullName AS RevieweeName,
        r.Rating,
        r.Comment,
        r.ReviewDate
    FROM dbo.Reviews r
    LEFT JOIN dbo.Projects p ON r.ProjectID = p.ProjectID
    LEFT JOIN dbo.Users rev ON r.ReviewerUserID = rev.UserID
    LEFT JOIN dbo.Users ree ON r.RevieweeUserID = ree.UserID
";
$reviewsParams = [];
if ($filterProjectId > 0) {
    $reviewsSql .= " WHERE r.ProjectID = ?";
    $reviewsParams[] = $filterProjectId;
}
$reviewsSql .= " ORDER BY r.ReviewDate DESC, r.ReviewID DESC";

$reviews = [];
$revStmt = sqlsrv_query($conn, $reviewsSql, $reviewsParams);
if ($revStmt) {
    while ($row = sqlsrv_fetch_array($revStmt, SQLSRV_FETCH_ASSOC)) {
        $reviews[] = $row;
    }
}
?>

<main class="container py-4" style="background-color: #0f172a; color: #e2e8f0; min-height: 80vh;">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1" style="color: #38bdf8;">Project Reviews &amp; Ratings</h1>
            <p class="mb-0" style="color: #94a3b8;">Submit 1–5 star ratings and feedback for completed projects.</p>
        </div>
        <a href="manager_dashboard.php" class="btn btn-sm" style="background-color: #1e293b; color: #38bdf8; border: 1px solid #38bdf8;">
            Open Manager Dashboard
        </a>
    </div>

    <?php if ($successMessage !== ''): ?>
        <div class="alert alert-success" role="alert">
            <?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card p-4" style="background-color: #1e293b; border: 1px solid #334155; color: #e2e8f0;">
                <h2 class="h5 mb-3" style="color: #38bdf8;">Submit a Review</h2>
                <form method="POST" action="reviews.php">
                    <div class="mb-3">
                        <label for="project_id" class="form-label">Completed Project</label>
                        <select id="project_id" name="project_id" class="form-select" style="background-color: #0f172a; color: #e2e8f0; border-color: #475569;" required>
                            <option value="">-- Select Completed Project --</option>
                            <?php foreach ($completedProjects as $proj): ?>
                                <option value="<?= (int) $proj['ProjectID'] ?>">
                                    #<?= (int) $proj['ProjectID'] ?> - <?= htmlspecialchars((string) $proj['ProjectTitle'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if ($sessionUserId <= 0): ?>
                        <div class="mb-3">
                            <label for="reviewer_user_id" class="form-label">Reviewer</label>
                            <select id="reviewer_user_id" name="reviewer_user_id" class="form-select" style="background-color: #0f172a; color: #e2e8f0; border-color: #475569;" required>
                                <option value="">-- Select Reviewer --</option>
                                <?php foreach ($users as $u): ?>
                                    <option value="<?= (int) $u['UserID'] ?>">
                                        <?= htmlspecialchars((string) $u['FullName'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string) $u['UserRole'], ENT_QUOTES, 'UTF-8') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="reviewee_user_id" class="form-label">Reviewee</label>
                        <select id="reviewee_user_id" name="reviewee_user_id" class="form-select" style="background-color: #0f172a; color: #e2e8f0; border-color: #475569;" required>
                            <option value="">-- Select Reviewee --</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?= (int) $u['UserID'] ?>">
                                    <?= htmlspecialchars((string) $u['FullName'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string) $u['UserRole'], ENT_QUOTES, 'UTF-8') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="rating" class="form-label">Star Rating (1 to 5)</label>
                        <select id="rating" name="rating" class="form-select" style="background-color: #0f172a; color: #e2e8f0; border-color: #475569;" required>
                            <option value="5">5 Stars - Excellent</option>
                            <option value="4">4 Stars - Good</option>
                            <option value="3">3 Stars - Satisfactory</option>
                            <option value="2">2 Stars - Needs Improvement</option>
                            <option value="1">1 Star - Poor</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="comment" class="form-label">Review Comment</label>
                        <textarea id="comment" name="comment" rows="4" class="form-control" style="background-color: #0f172a; color: #e2e8f0; border-color: #475569;" placeholder="Write your review feedback..." required></textarea>
                    </div>

                    <button type="submit" name="submit_review" class="btn w-100 fw-semibold" style="background-color: #38bdf8; color: #0f172a;">
                        Submit Review
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card p-4" style="background-color: #1e293b; border: 1px solid #334155; color: #e2e8f0;">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <h2 class="h5 mb-0" style="color: #38bdf8;">Existing Reviews (<?= count($reviews) ?>)</h2>
                    <form method="GET" action="reviews.php" class="d-flex gap-2">
                        <select name="filter_project_id" class="form-select form-select-sm" style="background-color: #0f172a; color: #e2e8f0; border-color: #475569;">
                            <option value="0">All Projects</option>
                            <?php foreach ($completedProjects as $proj): ?>
                                <option value="<?= (int) $proj['ProjectID'] ?>" <?= $filterProjectId === (int) $proj['ProjectID'] ? 'selected' : '' ?>>
                                    #<?= (int) $proj['ProjectID'] ?> - <?= htmlspecialchars((string) $proj['ProjectTitle'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-sm" style="background-color: #38bdf8; color: #0f172a;">Filter</button>
                    </form>
                </div>

                <?php if (empty($reviews)): ?>
                    <p class="mb-0" style="color: #94a3b8;">No reviews found.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($reviews as $rev): ?>
                            <?php
                            $starsCount = max(1, min(5, (int) $rev['Rating']));
                            $starsText  = str_repeat('★', $starsCount) . str_repeat('☆', 5 - $starsCount);
                            $dateStr    = ($rev['ReviewDate'] instanceof DateTimeInterface)
                                ? $rev['ReviewDate']->format('Y-m-d H:i')
                                : (string) $rev['ReviewDate'];
                            ?>
                            <div class="p-3 rounded" style="background-color: #0f172a; border: 1px solid #334155;">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong style="color: #38bdf8;"><?= htmlspecialchars((string) ($rev['ProjectTitle'] ?? 'Project #' . $rev['ProjectID']), ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span style="color: #facc15;"><?= $starsText ?> (<?= $starsCount ?>/5)</span>
                                </div>
                                <div class="small mb-2" style="color: #94a3b8;">
                                    From <strong><?= htmlspecialchars((string) ($rev['ReviewerName'] ?? 'User'), ENT_QUOTES, 'UTF-8') ?></strong>
                                    to <strong><?= htmlspecialchars((string) ($rev['RevieweeName'] ?? 'User'), ENT_QUOTES, 'UTF-8') ?></strong>
                                    &bull; <?= htmlspecialchars($dateStr, ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <p class="mb-0"><?= htmlspecialchars((string) $rev['Comment'], ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>