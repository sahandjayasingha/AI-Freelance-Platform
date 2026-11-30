<?php
require_once 'db_connect.php';
require_once 'includes/header.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullName = trim($_POST['FullName']);
    $email = trim($_POST['Email']);
    $password = $_POST['Password'];
    $userRole = $_POST['UserRole'];
    $phone = trim($_POST['Phone']);

    $checkSql = "SELECT UserID FROM Users WHERE Email = ?";
    $checkStmt = sqlsrv_query($conn, $checkSql, array($email));

    if ($checkStmt && sqlsrv_has_rows($checkStmt)) {
        $error = "An account with this email already exists.";
    } else {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        sqlsrv_begin_transaction($conn);

        $insertUserSql = "INSERT INTO Users (FullName, Email, PasswordHash, UserRole, Phone) OUTPUT INSERTED.UserID VALUES (?, ?, ?, ?, ?)";
        $userParams = array($fullName, $email, $passwordHash, $userRole, $phone);
        $userStmt = sqlsrv_query($conn, $insertUserSql, $userParams);

        if ($userStmt && $row = sqlsrv_fetch_array($userStmt, SQLSRV_FETCH_ASSOC)) {
            $newUserId = $row['UserID'];
            $roleInserted = false;

            if ($userRole === 'Freelancer') {
                $headline = trim($_POST['Headline']);
                $hourlyRate = floatval($_POST['HourlyRate']);
                $experienceYears = intval($_POST['ExperienceYears']);
                $bio = trim($_POST['Bio']);

                $flSql = "INSERT INTO Freelancers (UserID, Headline, Bio, HourlyRate, ExperienceYears) VALUES (?, ?, ?, ?, ?)";
                $flStmt = sqlsrv_query($conn, $flSql, array($newUserId, $headline, $bio, $hourlyRate, $experienceYears));
                if ($flStmt) {
                    $roleInserted = true;
                }
            } elseif ($userRole === 'Client') {
                $companyName = trim($_POST['CompanyName']);
                $industry = trim($_POST['Industry']);
                $country = trim($_POST['Country']);

                $clSql = "INSERT INTO Clients (UserID, CompanyName, Industry, Country) VALUES (?, ?, ?, ?)";
                $clStmt = sqlsrv_query($conn, $clSql, array($newUserId, $companyName, $industry, $country));
                if ($clStmt) {
                    $roleInserted = true;
                }
            }

            if ($roleInserted) {
                sqlsrv_commit($conn);
                $success = "Registration successful! You can now log in.";
            } else {
                sqlsrv_rollback($conn);
                $error = "Failed to save role details. Please check your inputs.";
            }
        } else {
            sqlsrv_rollback($conn);
            $error = "Registration failed. Please try again.";
        }
    }
}
?>

<div class="container" style="max-width: 550px;">
    <div class="card">
        <h2 style="margin-bottom: 20px; color: #38bdf8;">Create an Account</h2>

        <?php if ($error): ?>
            <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert-success"><?php echo htmlspecialchars($success); ?> <a href="login.php" style="color: #38bdf8;">Login here</a></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="FullName" required>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="Email" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="Password" required>
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="text" name="Phone">
            </div>
            <div class="form-group">
                <label>Register As</label>
                <select name="UserRole" id="roleSelect" onchange="toggleRoleFields()" required>
                    <option value="Freelancer">Freelancer (AI Specialist)</option>
                    <option value="Client">Client (Hiring Talent)</option>
                </select>
            </div>

            <div id="freelancerFields">
                <div class="form-group">
                    <label>Professional Headline</label>
                    <input type="text" name="Headline" id="Headline" placeholder="e.g., Machine Learning Engineer">
                </div>
                <div class="form-group">
                    <label>Hourly Rate ($ USD)</label>
                    <input type="number" step="0.01" min="1" name="HourlyRate" id="HourlyRate" value="25.00">
                </div>
                <div class="form-group">
                    <label>Years of Experience</label>
                    <input type="number" min="0" name="ExperienceYears" value="1">
                </div>
                <div class="form-group">
                    <label>Short Bio</label>
                    <textarea name="Bio" rows="3"></textarea>
                </div>
            </div>

            <div id="clientFields" style="display: none;">
                <div class="form-group">
                    <label>Company Name</label>
                    <input type="text" name="CompanyName">
                </div>
                <div class="form-group">
                    <label>Industry</label>
                    <input type="text" name="Industry" placeholder="e.g., FinTech, Healthcare">
                </div>
                <div class="form-group">
                    <label>Country</label>
                    <input type="text" name="Country" id="Country" value="Sri Lanka">
                </div>
            </div>

            <button type="submit" class="btn-submit">Register</button>
        </form>
    </div>
</div>

<script>
function toggleRoleFields() {
    const role = document.getElementById('roleSelect').value;
    const flDiv = document.getElementById('freelancerFields');
    const clDiv = document.getElementById('clientFields');

    if (role === 'Freelancer') {
        flDiv.style.display = 'block';
        clDiv.style.display = 'none';
        document.getElementById('Headline').required = true;
        document.getElementById('HourlyRate').required = true;
        document.getElementById('Country').required = false;
    } else {
        flDiv.style.display = 'none';
        clDiv.style.display = 'block';
        document.getElementById('Headline').required = false;
        document.getElementById('HourlyRate').required = false;
        document.getElementById('Country').required = true;
    }
}
toggleRoleFields();
</script>
</body>
</html>