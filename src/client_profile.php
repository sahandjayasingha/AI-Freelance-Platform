<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


require_once 'db_connect.php';


if (!isset($_SESSION['UserID']) || $_SESSION['UserRole'] !== 'Client') {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['UserID'];
$error = "";
$success = "";


if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullName    = trim($_POST['FullName'] ?? '');
    $phone       = trim($_POST['Phone'] ?? '');
    $companyName = trim($_POST['CompanyName'] ?? '');
    $industry    = trim($_POST['Industry'] ?? '');
    $country     = trim($_POST['Country'] ?? '');

  
    if (empty($fullName) || empty($country)) {
        $error = "Full Name and Country are required fields.";
    } else {
        
        sqlsrv_begin_transaction($conn);

        $updateUserSql = "UPDATE Users SET FullName = ?, Phone = ? WHERE UserID = ?";
        $userStmt = sqlsrv_query($conn, $updateUserSql, array($fullName, $phone, $userId));

        $updateClientSql = "UPDATE Clients 
                            SET CompanyName = ?, Industry = ?, Country = ? 
                            WHERE UserID = ?";
        $clStmt = sqlsrv_query($conn, $updateClientSql, array(
            $companyName,
            $industry,
            $country,
            $userId
        ));

        if ($userStmt && $clStmt) {
            sqlsrv_commit($conn);
            $_SESSION['FullName'] = $fullName; // Sync updated name in session
            $success = "Your client profile has been updated successfully.";
        } else {
            sqlsrv_rollback($conn);
            $error = "Unable to update profile. Please check your inputs and try again.";
        }
    }
}

$fetchSql = "SELECT u.FullName, u.Email, u.Phone, u.AccountStatus,
                    c.ClientID, c.CompanyName, c.Industry, c.Country
             FROM Users u
             INNER JOIN Clients c ON u.UserID = c.UserID
             WHERE u.UserID = ?";
$stmt = sqlsrv_query($conn, $fetchSql, array($userId));
$profile = ($stmt) ? sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC) : null;


require_once 'includes/header.php';
?>

<div class="container" style="max-width: 720px;">
    
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
        <h2 style="color: #38bdf8; margin: 0;">Client Profile</h2>
        <a href="client_dashboard.php" style="color: #cbd5e1; text-decoration: none; font-size: 0.95rem;">&larr; Back to Client Dashboard</a>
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
                <div style="color: #94a3b8; font-size: 0.85rem;">Account Status</div>
                <span style="color: #22c55e; font-weight: 600;"><?php echo htmlspecialchars($profile['AccountStatus']); ?></span>
            </div>
        </div>

     
        <div class="card">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="FullName">Contact Full Name *</label>
                    <input type="text" id="FullName" name="FullName" maxlength="100" required
                           value="<?php echo htmlspecialchars($profile['FullName']); ?>">
                </div>

                <div class="form-group">
                    <label for="Phone">Phone Number</label>
                    <input type="text" id="Phone" name="Phone" maxlength="20" placeholder="e.g. +94 77 300 2001"
                           value="<?php echo htmlspecialchars($profile['Phone'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="CompanyName">Company / Organization Name</label>
                    <input type="text" id="CompanyName" name="CompanyName" maxlength="100"
                           placeholder="e.g. CeylonTech Innovations"
                           value="<?php echo htmlspecialchars($profile['CompanyName'] ?? ''); ?>">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="form-group">
                        <label for="Industry">Industry</label>
                        <input type="text" id="Industry" name="Industry" maxlength="100"
                               placeholder="e.g. Financial Technology"
                               value="<?php echo htmlspecialchars($profile['Industry'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="Country">Country *</label>
                        <input type="text" id="Country" name="Country" maxlength="50" required
                               placeholder="e.g. Sri Lanka"
                               value="<?php echo htmlspecialchars($profile['Country']); ?>">
                    </div>
                </div>

                <button type="submit" class="btn-submit">Update Client Profile</button>
            </form>
        </div>
    <?php else: ?>
        <div class="alert-error">Client profile record not found for your account.</div>
    <?php endif; ?>
</div>
</body>
</html>