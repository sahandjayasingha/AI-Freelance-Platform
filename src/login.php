<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db_connect.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['Email']);
    $password = $_POST['Password'];

    $sql = "SELECT UserID, FullName, PasswordHash, UserRole, AccountStatus FROM Users WHERE Email = ?";
    $stmt = sqlsrv_query($conn, $sql, array($email));

    if ($stmt && $user = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        if ($user['AccountStatus'] === 'Suspended') {
            $error = "Your account has been suspended. Contact support.";
        } elseif (password_verify($password, $user['PasswordHash'])) {
            $_SESSION['UserID'] = $user['UserID'];
            $_SESSION['FullName'] = $user['FullName'];
            $_SESSION['UserRole'] = $user['UserRole'];

            if ($user['UserRole'] === 'Freelancer') {
                $flStmt = sqlsrv_query($conn, "SELECT FreelancerID FROM Freelancers WHERE UserID = ?", array($user['UserID']));
                if ($flStmt && $fl = sqlsrv_fetch_array($flStmt, SQLSRV_FETCH_ASSOC)) {
                    $_SESSION['FreelancerID'] = $fl['FreelancerID'];
                }
                header("Location: freelancer_dashboard.php");
                exit();
            } elseif ($user['UserRole'] === 'Client') {
                $clStmt = sqlsrv_query($conn, "SELECT ClientID FROM Clients WHERE UserID = ?", array($user['UserID']));
                if ($clStmt && $cl = sqlsrv_fetch_array($clStmt, SQLSRV_FETCH_ASSOC)) {
                    $_SESSION['ClientID'] = $cl['ClientID'];
                }
                header("Location: client_dashboard.php");
                exit();
            } else {
                header("Location: admin_dashboard.php");
                exit();
            }
        } else {
            $error = "Invalid email or password.";
        }
    } else {
        $error = "Invalid email or password.";
    }
}

require_once 'includes/header.php';
?>

<div class="container" style="max-width: 450px;">
    <div class="card">
        <h2 style="margin-bottom: 20px; color: #38bdf8;">Sign In</h2>

        <?php if ($error): ?>
            <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="Email" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="Password" required>
            </div>
            <button type="submit" class="btn-submit">Login</button>
        </form>
        <p style="margin-top: 16px; text-align: center; color: #94a3b8; font-size: 0.9rem;">
            Don't have an account? <a href="register.php" style="color: #38bdf8;">Register here</a>
        </p>
    </div>
</div>
</body>
</html>