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
            $_SESSION['FullName'] = $fullName; // Keep session display name in sync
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
</style>


<div id="drawerBackdrop" class="drawer-backdrop" onclick="toggleNavDrawer(false)"></div>

<aside id="freelancerNavDrawer" class="nav-drawer" aria-label="Freelancer Navigation Drawer">
    
    <div class="drawer-header">
        <button type="button" class="drawer-close-btn" onclick="toggleNavDrawer(false)" aria-label="Close menu">&times;</button>
        <?php
            $displayName  = $profile['FullName'] ?? ($_SESSION['FullName'] ?? 'Freelancer');
            $displayEmail = $profile['Email'] ?? '';
        ?>
        <div class="drawer-avatar">
            <?php echo strtoupper(substr(trim($displayName), 0, 1)); ?>
        </div>
        <h3 class="drawer-user-name"><?php echo htmlspecialchars($displayName); ?></h3>
        <?php if ($displayEmail): ?>
            <p class="drawer-user-email"><?php echo htmlspecialchars($displayEmail); ?></p>
        <?php endif; ?>
    </div>

    
    <nav class="drawer-menu">
        <a href="freelancer_dashboard.php" class="drawer-item">
            <svg viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
            <span>Dashboard</span>
        </a>

        <a href="freelancer_profile.php" class="drawer-item active">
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

<div class="container" style="max-width: 760px;">
    
    <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 20px; flex-wrap: wrap;">
        <button type="button" class="drawer-toggle-btn" onclick="toggleNavDrawer(true)" aria-label="Open navigation menu">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor">
                <path d="M3 6h18v2H3V6zm0 5h18v2H3v-2zm0 5h18v2H3v-2z"/>
            </svg>
            <span>Menu</span>
        </button>

        <div>
            <h2 style="color: #38bdf8; margin: 0 0 2px 0;">Freelancer Profile</h2>
            <p style="color: #94a3b8; margin: 0; font-size: 0.9rem;">View and update your public freelancer details</p>
        </div>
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