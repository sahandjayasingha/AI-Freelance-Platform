<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db_connect.php';

if (!isset($_SESSION['UserID']) || $_SESSION['UserRole'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_skill'])) {
    $skillName = trim($_POST['skill_name']);
    $category = trim($_POST['category']);

    if (!empty($skillName) && !empty($category)) {
        $checkSql = "SELECT SkillID FROM AI_Skills WHERE SkillName = ?";
        $checkStmt = sqlsrv_query($conn, $checkSql, array($skillName));

        if ($checkStmt && sqlsrv_has_rows($checkStmt)) {
            $error = "This AI Skill already exists!";
        } else {
            $insertSql = "INSERT INTO AI_Skills (SkillName, Category) VALUES (?, ?)";
            $insertStmt = sqlsrv_query($conn, $insertSql, array($skillName, $category));

            if ($insertStmt) {
                $message = "New AI Skill added successfully!";
            } else {
                $error = "Error adding AI Skill.";
            }
        }
    } else {
        $error = "Please fill in all fields.";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['toggle_status'])) {
    $targetUserID = intval($_POST['target_user_id']);
    $newStatus = $_POST['new_status'];

    if ($targetUserID !== intval($_SESSION['UserID'])) {
        $statusSql = "UPDATE Users SET AccountStatus = ? WHERE UserID = ?";
        $statusStmt = sqlsrv_query($conn, $statusSql, array($newStatus, $targetUserID));

        if ($statusStmt) {
            $message = "User account status updated to " . htmlspecialchars($newStatus) . ".";
        } else {
            $error = "Error updating account status.";
        }
    }
}

$totalUsers = 0;
$totalProjects = 0;
$activeProjects = 0;
$totalRevenue = 0.00;

$q1 = sqlsrv_query($conn, "SELECT COUNT(*) AS Total FROM Users");
if ($q1 && $row = sqlsrv_fetch_array($q1, SQLSRV_FETCH_ASSOC)) {
    $totalUsers = $row['Total'];
}

$q2 = sqlsrv_query($conn, "SELECT COUNT(*) AS Total FROM Projects");
if ($q2 && $row = sqlsrv_fetch_array($q2, SQLSRV_FETCH_ASSOC)) {
    $totalProjects = $row['Total'];
}

$q3 = sqlsrv_query($conn, "SELECT COUNT(*) AS Total FROM Projects WHERE ProjectStatus = 'In Progress'");
if ($q3 && $row = sqlsrv_fetch_array($q3, SQLSRV_FETCH_ASSOC)) {
    $activeProjects = $row['Total'];
}

$q4 = sqlsrv_query($conn, "SELECT ISNULL(SUM(PlatformFee), 0) AS Revenue FROM Payments");
if ($q4 && $row = sqlsrv_fetch_array($q4, SQLSRV_FETCH_ASSOC)) {
    $totalRevenue = $row['Revenue'];
}

$roleFilter = isset($_GET['role']) ? $_GET['role'] : 'All';
if ($roleFilter === 'Freelancer' || $roleFilter === 'Client') {
    $usersList = sqlsrv_query(
        $conn,
        "SELECT UserID, FullName, Email, UserRole, AccountStatus FROM Users WHERE UserRole = ? ORDER BY UserID DESC",
        array($roleFilter)
    );
} else {
    $roleFilter = 'All';
    $usersList = sqlsrv_query($conn, "SELECT UserID, FullName, Email, UserRole, AccountStatus FROM Users ORDER BY UserID DESC");
}

$skillsList = sqlsrv_query($conn, "SELECT SkillID, SkillName, Category FROM AI_Skills ORDER BY Category, SkillName");

$projectsList = sqlsrv_query($conn, "SELECT p.ProjectID, p.ProjectTitle, p.Budget, p.ProjectStatus, u.FullName AS ClientName 
                                      FROM Projects p 
                                      JOIN Clients c ON p.ClientID = c.ClientID 
                                      JOIN Users u ON c.UserID = u.UserID 
                                      ORDER BY p.ProjectID DESC");

$paymentsList = sqlsrv_query($conn, "SELECT pay.PaymentID, p.ProjectTitle, pay.AmountPaid, pay.PlatformFee, pay.PaymentMethod, pay.PaymentStatus 
                                      FROM Payments pay
                                      JOIN Project_Assignments pa ON pay.AssignmentID = pa.AssignmentID
                                      JOIN Projects p ON pa.ProjectID = p.ProjectID
                                      ORDER BY pay.PaymentID DESC");

require_once 'includes/header.php';
?>

<style>
    .admin-grid-4 {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
        margin-bottom: 25px;
    }
    .stat-box {
        background: #1e293b;
        border: 1px solid #334155;
        border-radius: 10px;
        padding: 20px;
    }
    .stat-box h4 {
        color: #94a3b8;
        font-size: 0.9rem;
        margin: 0 0 8px 0;
    }
    .stat-box p {
        color: #38bdf8;
        font-size: 1.8rem;
        font-weight: bold;
        margin: 0;
    }
    .admin-two-col {
        display: grid;
        grid-template-columns: 1fr 2fr;
        gap: 20px;
        margin-bottom: 25px;
    }
    .admin-bottom-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 25px;
    }
    @media (max-width: 900px) {
        .admin-two-col, .admin-bottom-grid { grid-template-columns: 1fr; }
    }
    .admin-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 12px;
        font-size: 0.9rem;
    }
    .admin-table th, .admin-table td {
        padding: 10px;
        text-align: left;
        border-bottom: 1px solid #334155;
    }
    .admin-table th {
        color: #94a3b8;
    }
    .badge {
        padding: 3px 8px;
        border-radius: 12px;
        font-size: 0.78rem;
        font-weight: bold;
    }
    .badge-active { background: rgba(16, 185, 129, 0.2); color: #34d399; }
    .badge-suspended { background: rgba(239, 68, 68, 0.2); color: #f87171; }
    .btn-sm {
        padding: 5px 10px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 0.8rem;
        font-weight: bold;
    }
    .btn-suspend { background: #ef4444; color: white; }
    .btn-activate { background: #10b981; color: white; }
    .filter-tabs {
        display: flex;
        gap: 8px;
    }
    .filter-btn {
        padding: 5px 12px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 0.82rem;
        font-weight: bold;
        border: 1px solid #334155;
        color: #94a3b8;
        background: #0f172a;
    }
    .filter-btn.active {
        background: #38bdf8;
        color: #0f172a;
        border-color: #38bdf8;
    }
    .alert-success {
        background: rgba(16, 185, 129, 0.15);
        border: 1px solid #10b981;
        color: #34d399;
        padding: 12px;
        border-radius: 6px;
        margin-bottom: 20px;
    }
</style>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 style="color: #38bdf8; margin: 0;">Admin Control Panel</h2>
        <span style="color: #94a3b8;">Welcome, <?php echo htmlspecialchars($_SESSION['FullName']); ?></span>
    </div>

    <?php if ($message): ?>
        <div class="alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="admin-grid-4">
        <div class="stat-box">
            <h4>Total Users</h4>
            <p><?php echo $totalUsers; ?></p>
        </div>
        <div class="stat-box">
            <h4>Total Projects</h4>
            <p><?php echo $totalProjects; ?></p>
        </div>
        <div class="stat-box">
            <h4>Active (In Progress)</h4>
            <p><?php echo $activeProjects; ?></p>
        </div>
        <div class="stat-box">
            <h4>Platform Revenue (Fees)</h4>
            <p>$<?php echo number_format($totalRevenue, 2); ?></p>
        </div>
    </div>

    <div class="admin-two-col">
        <div class="card">
            <h3 style="color: #38bdf8; margin-bottom: 15px;">Add AI Skill Category</h3>
            <form method="POST" action="">
                <div class="form-group">
                    <label>AI Skill Name</label>
                    <input type="text" name="skill_name" placeholder="e.g., Reinforcement Learning" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category" required style="width: 100%; padding: 10px; border-radius: 6px; background: #0f172a; color: white; border: 1px solid #334155;">
                        <option value="">-- Select Category --</option>
                        <option value="Machine Learning">Machine Learning</option>
                        <option value="Deep Learning">Deep Learning</option>
                        <option value="Natural Language Processing">Natural Language Processing</option>
                        <option value="Computer Vision">Computer Vision</option>
                        <option value="Generative AI">Generative AI</option>
                        <option value="Data Analytics">Data Analytics</option>
                    </select>
                </div>
                <button type="submit" name="add_skill" class="btn-submit">Add Skill</button>
            </form>

            <h4 style="color: #94a3b8; margin-top: 25px;">Current AI Skills</h4>
            <div style="max-height: 220px; overflow-y: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Skill</th>
                            <th>Category</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($skillsList): ?>
                            <?php while ($skill = sqlsrv_fetch_array($skillsList, SQLSRV_FETCH_ASSOC)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($skill['SkillName']); ?></td>
                                    <td style="color: #94a3b8;"><?php echo htmlspecialchars($skill['Category']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
                <h3 style="color: #38bdf8; margin: 0;">User Account Management</h3>
                <div class="filter-tabs">
                    <a href="admin_dashboard.php?role=All" class="filter-btn <?php echo ($roleFilter === 'All') ? 'active' : ''; ?>">All</a>
                    <a href="admin_dashboard.php?role=Freelancer" class="filter-btn <?php echo ($roleFilter === 'Freelancer') ? 'active' : ''; ?>">Freelancers</a>
                    <a href="admin_dashboard.php?role=Client" class="filter-btn <?php echo ($roleFilter === 'Client') ? 'active' : ''; ?>">Clients</a>
                </div>
            </div>

            <div style="max-height: 440px; overflow-y: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($usersList && sqlsrv_has_rows($usersList)): ?>
                            <?php while ($u = sqlsrv_fetch_array($usersList, SQLSRV_FETCH_ASSOC)): ?>
                                <tr>
                                    <td><?php echo $u['UserID']; ?></td>
                                    <td><?php echo htmlspecialchars($u['FullName']); ?></td>
                                    <td><?php echo htmlspecialchars($u['Email']); ?></td>
                                    <td><?php echo htmlspecialchars($u['UserRole']); ?></td>
                                    <td>
                                        <?php $status = $u['AccountStatus'] ?? 'Active'; ?>
                                        <span class="badge <?php echo ($status === 'Active') ? 'badge-active' : 'badge-suspended'; ?>">
                                            <?php echo htmlspecialchars($status); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($u['UserRole'] !== 'Admin'): ?>
                                            <form method="POST" action="" style="display:inline;">
                                                <input type="hidden" name="target_user_id" value="<?php echo $u['UserID']; ?>">
                                                <?php if ($status === 'Active'): ?>
                                                    <input type="hidden" name="new_status" value="Suspended">
                                                    <button type="submit" name="toggle_status" class="btn-sm btn-suspend">Suspend</button>
                                                <?php else: ?>
                                                    <input type="hidden" name="new_status" value="Active">
                                                    <button type="submit" name="toggle_status" class="btn-sm btn-activate">Activate</button>
                                                <?php endif; ?>
                                            </form>
                                        <?php else: ?>
                                            <span style="color: #64748b; font-size: 0.8rem;">Admin</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: #94a3b8;">No users found for this filter.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="admin-bottom-grid">
        <div class="card">
            <h3 style="color: #38bdf8; margin-bottom: 15px;">Platform Projects Monitor</h3>
            <div style="max-height: 300px; overflow-y: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Project Title</th>
                            <th>Client</th>
                            <th>Budget</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($projectsList && sqlsrv_has_rows($projectsList)): ?>
                            <?php while ($proj = sqlsrv_fetch_array($projectsList, SQLSRV_FETCH_ASSOC)): ?>
                                <tr>
                                    <td>#<?php echo $proj['ProjectID']; ?></td>
                                    <td><?php echo htmlspecialchars($proj['ProjectTitle']); ?></td>
                                    <td><?php echo htmlspecialchars($proj['ClientName']); ?></td>
                                    <td>$<?php echo number_format($proj['Budget'], 2); ?></td>
                                    <td><strong><?php echo htmlspecialchars($proj['ProjectStatus']); ?></strong></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: #94a3b8;">No projects posted yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h3 style="color: #38bdf8; margin-bottom: 15px;">Recent Platform Payments</h3>
            <div style="max-height: 300px; overflow-y: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Project</th>
                            <th>Amount</th>
                            <th>Fee</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($paymentsList && sqlsrv_has_rows($paymentsList)): ?>
                            <?php while ($pay = sqlsrv_fetch_array($paymentsList, SQLSRV_FETCH_ASSOC)): ?>
                                <tr>
                                    <td>#<?php echo $pay['PaymentID']; ?></td>
                                    <td><?php echo htmlspecialchars($pay['ProjectTitle']); ?></td>
                                    <td>$<?php echo number_format($pay['AmountPaid'], 2); ?></td>
                                    <td style="color: #34d399;">$<?php echo number_format($pay['PlatformFee'], 2); ?></td>
                                    <td><strong><?php echo htmlspecialchars($pay['PaymentStatus']); ?></strong></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: #94a3b8;">No payments recorded yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</body>
</html>