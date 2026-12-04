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
$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullName        = trim($_POST['FullName'] ?? '');
    $phone           = trim($_POST['Phone'] ?? '');
    $headline        = trim($_POST['Headline'] ?? '');
    $bio             = trim($_POST['Bio'] ?? '');
    $hourlyRate      = floatval($_POST['HourlyRate'] ?? 0);
    $experienceYears = intval($_POST['ExperienceYears'] ?? 0);

    if (empty($fullName) || empty($headline)) {
        $error = "Full Name and Professional Headline are required.";
    } elseif ($hourlyRate <= 0) {
        $error = "Hourly Rate must be greater than $0.00.";
    } elseif ($experienceYears < 0) {
        $error = "Experience Years cannot be negative.";
    } else {
        sqlsrv_begin_transaction($conn);

        $updateUserSql = "UPDATE Users SET FullName = ?, Phone = ? WHERE UserID = ?";
        $userStmt = sqlsrv_query($conn, $updateUserSql, array($fullName, $phone, $userId));

        $updateFreelancerSql = "UPDATE Freelancers 
                                SET Headline = ?, Bio = ?, HourlyRate = ?, ExperienceYears = ? 
                                WHERE UserID = ?";
        $flStmt = sqlsrv_query($conn, $updateFreelancerSql, array(
            $headline,
            $bio,
            $hourlyRate,
            $experienceYears,
            $userId
        ));

        if ($userStmt && $flStmt) {
            sqlsrv_commit($conn);
            $_SESSION['FullName'] = $fullName;
            $success = "Your freelancer profile has been updated successfully.";
        } else {
            sqlsrv_rollback($conn);
            $error = "Failed to update profile. Please try again.";
        }
    }
}

$fetchSql = "SELECT u.FullName, u.Email, u.Phone, u.AccountStatus,
                    f.FreelancerID, f.Headline, f.Bio, f.HourlyRate, f.ExperienceYears, f.AverageRating
             FROM Users u
             INNER JOIN Freelancers f ON u.UserID = f.UserID
             WHERE u.UserID = ?";
$stmt = sqlsrv_query($conn, $fetchSql, array($userId));
$profile = ($stmt) ? sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC) : null;

if ($profile) {
    $_SESSION['Email'] = $profile['Email'];
}

require_once 'includes/header.php';
?>

<div class="container" style="max-width: 760px;">
    <div style="margin-bottom: 20px;">
        <h2 style="color: #38bdf8; margin: 0 0 2px 0;">Freelancer Profile</h2>
        <p style="color: #94a3b8; margin: 0; font-size: 0.9rem;">View and update your public freelancer details</p>
    </div>

    <?php if ($error): ?>
        <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if ($profile): ?>
        <div class="card" style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
                <div style="color: #94a3b8; font-size: 0.85rem;">Account Email (Read-Only)</div>
                <div style="color: #f8fafc; font-weight: 600;"><?php echo htmlspecialchars($profile['Email']); ?></div>
            </div>
            <div>
                <div style="color: #94a3b8; font-size: 0.85rem;">Average Rating</div>
                <div style="color: #f59e0b; font-weight: 600;">&#9733; <?php echo number_format((float)$profile['AverageRating'], 2); ?> / 5.00</div>
            </div>
            <div>
                <div style="color: #94a3b8; font-size: 0.85rem;">Status</div>
                <span style="color: #22c55e; font-weight: 600;"><?php echo htmlspecialchars($profile['AccountStatus']); ?></span>
            </div>
        </div>

        <div class="card">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="FullName">Full Name *</label>
                    <input type="text" id="FullName" name="FullName" maxlength="100" required
                           value="<?php echo htmlspecialchars($profile['FullName']); ?>">
                </div>

                <div class="form-group">
                    <label for="Phone">Phone Number</label>
                    <input type="text" id="Phone" name="Phone" maxlength="20" placeholder="e.g. 0771234567"
                           value="<?php echo htmlspecialchars($profile['Phone'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="Headline">Professional Headline *</label>
                    <input type="text" id="Headline" name="Headline" maxlength="150" required
                           placeholder="e.g. Senior Machine Learning & RAG Engineer"
                           value="<?php echo htmlspecialchars($profile['Headline']); ?>">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="form-group">
                        <label for="HourlyRate">Hourly Rate ($ USD) *</label>
                        <input type="number" id="HourlyRate" name="HourlyRate" step="0.01" min="1" required
                               value="<?php echo htmlspecialchars(number_format((float)$profile['HourlyRate'], 2, '.', '')); ?>">
                    </div>

                    <div class="form-group">
                        <label for="ExperienceYears">Years of Experience *</label>
                        <input type="number" id="ExperienceYears" name="ExperienceYears" min="0" max="60" required
                               value="<?php echo htmlspecialchars((string)$profile['ExperienceYears']); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="Bio">Bio & Expertise Summary</label>
                    <textarea id="Bio" name="Bio" rows="5"
                              placeholder="Describe your AI specialties, tools, and past project outcomes..."><?php echo htmlspecialchars($profile['Bio'] ?? ''); ?></textarea>
                </div>

                <button type="submit" class="btn-submit">Save Profile Changes</button>
            </form>
        </div>
    <?php else: ?>
        <div class="alert-error">Freelancer profile record not found for your account.</div>
    <?php endif; ?>
</div>
</body>
</html>