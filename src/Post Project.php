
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

if (!isset($_SESSION['UserID']) || ($_SESSION['UserRole'] ?? '') !== 'Client') {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['ClientID'])) {
    $stmt = m4_query($conn, "SELECT ClientID FROM dbo.Clients WHERE UserID = ?", [(int)$_SESSION['UserID']]);
    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

    if (!$row) {
        header("Location: login.php");
        exit;
    }

    $_SESSION['ClientID'] = (int)$row['ClientID'];
}

$clientId = (int)$_SESSION['ClientID'];
$error = '';

$stmt = m4_query($conn, "SELECT SkillID, SkillName FROM AI_Skills ORDER BY SkillName");

$skills = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $skills[] = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $budget = (float)($_POST['budget'] ?? 0);
    $deadline = $_POST['deadline'] ?? '';
    $selected = array_values(array_unique(array_map('intval', $_POST['skills'] ?? [])));

    if ($title === '' || $desc === '' || $budget <= 0 || $deadline === '') {
        $error = 'Please fill in all fields with valid values.';
    } elseif ($deadline <= date('Y-m-d')) {
        $error = 'The deadline must be a future date.';
    } elseif (count($selected) === 0) {
        $error = 'Please select at least one required skill.';
    } else {
        sqlsrv_begin_transaction($conn);

        $stmt = sqlsrv_query($conn,
            "INSERT INTO Projects (ClientID, ProjectTitle, Description, Budget, Deadline, ProjectStatus)
             OUTPUT INSERTED.ProjectID
             VALUES (?, ?, ?, ?, ?, 'Open')",
            [$clientId, $title, $desc, $budget, $deadline]);

        $ok = ($stmt !== false);

        if ($ok) {
            $newId = (int)sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)['ProjectID'];

            foreach ($selected as $skillId) {
                $r = sqlsrv_query($conn,
                    "INSERT INTO Project_Requirements (ProjectID, SkillID) VALUES (?, ?)",
                    [$newId, $skillId]);

                if ($r === false) {
                    $ok = false;
                    break;
                }
            }
        }

        if ($ok) {
            sqlsrv_commit($conn);
            header("Location: client_dashboard.php?posted=1");
            exit;
        }

        sqlsrv_rollback($conn);
        $error = 'Could not post the project. Please try again.';
    }
}

require_once 'includes/header.php';
?>

<div class="container">
    <div class="card">

        <h2 style="color:#38bdf8; margin-bottom:20px;">Post a New Project</h2>

        <?php if ($error): ?>
            <div class="alert-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Project Title</label>
                <input type="text" name="title" maxlength="150" required
                       value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="6" required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label>Budget ($)</label>
                <input type="number" name="budget" step="0.01" min="1" required
                       value="<?= htmlspecialchars($_POST['budget'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Deadline</label>
                <input type="date" name="deadline"
                       min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                       required
                       value="<?= htmlspecialchars($_POST['deadline'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Required Skills</label>

                <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:8px;">

                    <?php foreach ($skills as $s): ?>

                        <label style="color:#cbd5e1; cursor:pointer;">

                            <input type="checkbox" name="skills[]" value="<?= (int)$s['SkillID'] ?>"
                                <?= in_array($s['SkillID'], $_POST['skills'] ?? []) ? 'checked' : '' ?>>

                            <?= htmlspecialchars($s['SkillName']) ?>

                        </label>

                    <?php endforeach; ?>

                </div>
            </div>

            <button type="submit" class="btn-submit">Post Project</button>

        </form>

    </div>
</div>

</body>
</html>
