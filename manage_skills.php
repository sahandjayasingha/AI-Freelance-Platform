<?php

// This start the session then we can see who logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


require_once 'db_connect.php';


if (!isset($_SESSION['UserID']) || $_SESSION['UserRole'] !== 'Freelancer') {
    header("Location: login.php");
    exit();
}
if (!isset($_SESSION['FreelancerID'])) {
    header("Location: freelancer_profile.php");
    exit();
}
$freelancerID = $_SESSION['FreelancerID'];


$levels = array('Beginner', 'Intermediate', 'Expert');


$messages = array('added'   => 'Skill added to your profile.',
                  'removed' => 'Skill removed from your profile.');
$errors = array();


if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        
        $skillID = (int)($_POST['SkillID'] ?? 0);
        $level   = $_POST['ProficiencyLevel'] ?? '';

        if ($skillID <= 0)                    $errors[] = "Please choose a skill.";
        if (!in_array($level, $levels, true)) $errors[] = "Please choose a level.";

        if (count($errors) === 0) {
            
            $sql = "INSERT INTO Freelancer_Skills (FreelancerID, SkillID, ProficiencyLevel)
                    VALUES (?, ?, ?)";
            $result = sqlsrv_query($conn, $sql, array($freelancerID, $skillID, $level));
            if ($result) {
                header("Location: manage_skills.php?msg=added");
                exit();
            }
            $errors[] = "The skill could not be added (you may already have it).";
        }
    } elseif ($action === 'delete') {
        
        $sql = "DELETE FROM Freelancer_Skills WHERE FreelancerID = ? AND SkillID = ?";
        $result = sqlsrv_query($conn, $sql, array($freelancerID, (int)($_POST['SkillID'] ?? 0)));
        if ($result) {
            header("Location: manage_skills.php?msg=removed");
            exit();
        }
        $errors[] = "The skill could not be removed.";
    }
}


$sql = "SELECT s.SkillID, s.SkillName, s.Category, fs.ProficiencyLevel
        FROM Freelancer_Skills fs
        JOIN AI_Skills s ON s.SkillID = fs.SkillID
        WHERE fs.FreelancerID = ?
        ORDER BY s.Category, s.SkillName";
$stmt = sqlsrv_query($conn, $sql, array($freelancerID));
$mySkills = array();
while ($stmt && $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $mySkills[] = $row;
}


$sql = "SELECT SkillID, SkillName, Category
        FROM AI_Skills
        WHERE SkillID NOT IN (SELECT SkillID FROM Freelancer_Skills WHERE FreelancerID = ?)
        ORDER BY Category, SkillName";
$stmt = sqlsrv_query($conn, $sql, array($freelancerID));
$available = array();
while ($stmt && $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $available[] = $row;
}


require_once 'includes/header.php';
?>

<div class="container">
    <?php?>
    <?php if (isset($_GET['msg']) && isset($messages[$_GET['msg']])): ?>
        <div class="alert-success"><?php echo $messages[$_GET['msg']]; ?></div>
    <?php endif; ?>

    <?php?>
    <?php foreach ($errors as $e): ?>
        <div class="alert-error"><?php echo htmlspecialchars($e); ?></div>
    <?php endforeach; ?>

    
    <div class="card">
        <h2 style="color: #38bdf8;">Add a Skill to My Profile</h2>
        <form method="POST" action="manage_skills.php">
            <input type="hidden" name="action" value="add">

            <div class="form-group">
                <label>Skill</label>
                <select name="SkillID" required>
                    <option value="">-- choose a skill --</option>
                    <?php foreach ($available as $a): ?>
                        <option value="<?php echo (int)$a['SkillID']; ?>">
                            <?php echo htmlspecialchars($a['Category'] . ' - ' . $a['SkillName']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Your level</label>
                <select name="ProficiencyLevel" required>
                    <?php foreach ($levels as $l): ?>
                        <option value="<?php echo $l; ?>"><?php echo $l; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn-submit">Add Skill</button>
        </form>
    </div>

    
    <div class="card" style="margin-top: 20px;">
        <h3 style="color: #38bdf8;">My Skills (<?php echo count($mySkills); ?>)</h3>
        <?php if (count($mySkills) === 0): ?>
            <p>You have not added any skills yet.</p>
        <?php else: ?>
            <table style="width: 100%; text-align: left;">
                <tr><th>Skill</th><th>Category</th><th>Level</th><th>Action</th></tr>
                <?php foreach ($mySkills as $m): ?>
                <tr>
                    <td><?php echo htmlspecialchars($m['SkillName']); ?></td>
                    <td><?php echo htmlspecialchars($m['Category']); ?></td>
                    <td><?php echo htmlspecialchars($m['ProficiencyLevel']); ?></td>
                    <td>
                        
                        <form method="POST" action="manage_skills.php" style="display: inline;"
                              onsubmit="return confirm('Remove this skill?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="SkillID" value="<?php echo (int)$m['SkillID']; ?>">
                            <button type="submit" style="background: none; border: none; color: #ef4444; cursor: pointer;">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>

    <p style="margin-top: 16px;"><a href="freelancer_dashboard.php" style="color: #38bdf8;">Back to dashboard</a></p>
</div>
</body>
</html>