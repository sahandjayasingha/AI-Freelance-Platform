<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connect.php';

if (!isset($_SESSION['UserID']) || $_SESSION['UserRole'] !== 'Freelancer') {
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION['FreelancerID'])) {
    $flStmt = sqlsrv_query($conn, "SELECT FreelancerID FROM Freelancers WHERE UserID = ?", array($_SESSION['UserID']));
    if ($flStmt && $flRow = sqlsrv_fetch_array($flStmt, SQLSRV_FETCH_ASSOC)) {
        $_SESSION['FreelancerID'] = $flRow['FreelancerID'];
    } else {
        header("Location: freelancer_profile.php");
        exit();
    }
}
$freelancerID = $_SESSION['FreelancerID'];

$errors = array();
$form = array(
    'ServiceID'    => '',
    'ServiceTitle' => '',
    'Description'  => '',
    'BasePrice'    => '',
    'DeliveryDays' => ''
);
$messages = array(
    'added'   => 'Service added.',
    'updated' => 'Service updated.',
    'deleted' => 'Service deleted.'
);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        $title = trim($_POST['ServiceTitle'] ?? '');
        $desc  = trim($_POST['Description'] ?? '');
        $price = filter_var($_POST['BasePrice'] ?? '', FILTER_VALIDATE_FLOAT);
        $days  = filter_var($_POST['DeliveryDays'] ?? '', FILTER_VALIDATE_INT);

        $form = array(
            'ServiceID'    => $_POST['ServiceID'] ?? '',
            'ServiceTitle' => $title,
            'Description'  => $desc,
            'BasePrice'    => $_POST['BasePrice'] ?? '',
            'DeliveryDays' => $_POST['DeliveryDays'] ?? ''
        );

        if ($title === '' || strlen($title) > 150) $errors[] = "Title is required (max 150 characters).";
        if ($desc === '')                          $errors[] = "Description is required.";
        if ($price === false || $price <= 0)       $errors[] = "Price must be a number greater than 0.";
        if ($days === false || $days <= 0)         $errors[] = "Delivery days must be a whole number greater than 0.";

        if (count($errors) === 0) {
            if ($action === 'add') {
                $sql = "INSERT INTO AI_Services (FreelancerID, ServiceTitle, Description, BasePrice, DeliveryDays)
                        VALUES (?, ?, CAST(? AS VARCHAR(MAX)), ?, ?)";
                $result = sqlsrv_query($conn, $sql, array($freelancerID, $title, $desc, $price, $days));
                $done = 'added';
            } else {
                $sql = "UPDATE AI_Services
                        SET ServiceTitle = ?, Description = CAST(? AS VARCHAR(MAX)), BasePrice = ?, DeliveryDays = ?
                        WHERE ServiceID = ? AND FreelancerID = ?";
                $result = sqlsrv_query($conn, $sql, array(
                    $title,
                    $desc,
                    $price,
                    $days,
                    (int)$_POST['ServiceID'],
                    $freelancerID
                ));
                $done = 'updated';
            }
            if ($result) {
                header("Location: manage_services.php?msg=" . $done);
                exit();
            }
            $errors[] = "The database could not save this service.";
        }
    } elseif ($action === 'delete') {
        $sql = "DELETE FROM AI_Services WHERE ServiceID = ? AND FreelancerID = ?";
        $result = sqlsrv_query($conn, $sql, array((int)($_POST['ServiceID'] ?? 0), $freelancerID));
        if ($result) {
            header("Location: manage_services.php?msg=deleted");
            exit();
        }
        $errors[] = "The service could not be deleted.";
    }
}

if (isset($_GET['edit']) && $_SERVER["REQUEST_METHOD"] !== "POST") {
    $sql = "SELECT ServiceID, ServiceTitle, Description, BasePrice, DeliveryDays
            FROM AI_Services WHERE ServiceID = ? AND FreelancerID = ?";
    $stmt = sqlsrv_query($conn, $sql, array((int)$_GET['edit'], $freelancerID));
    if ($stmt && $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $form = $row;
    }
}

$sql = "SELECT ServiceID, ServiceTitle, BasePrice, DeliveryDays
        FROM AI_Services WHERE FreelancerID = ? ORDER BY ServiceID DESC";
$stmt = sqlsrv_query($conn, $sql, array($freelancerID));
$services = array();
while ($stmt && $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $services[] = $row;
}

$isEditing = ($form['ServiceID'] !== '');

require_once 'includes/header.php';
?>

<div class="container">
    <div class="card">
        <h2 style="color: #38bdf8; margin-bottom: 18px;"><?php echo $isEditing ? 'Edit Service' : 'Add a New Service'; ?></h2>

        <?php if (isset($_GET['msg']) && isset($messages[$_GET['msg']])): ?>
            <div class="alert-success"><?php echo $messages[$_GET['msg']]; ?></div>
        <?php endif; ?>

        <?php foreach ($errors as $e): ?>
            <div class="alert-error"><?php echo htmlspecialchars($e); ?></div>
        <?php endforeach; ?>

        <form method="POST" action="manage_services.php">
            <input type="hidden" name="action" value="<?php echo $isEditing ? 'update' : 'add'; ?>">
            <input type="hidden" name="ServiceID" value="<?php echo htmlspecialchars((string)$form['ServiceID']); ?>">

            <div class="form-group">
                <label>Service Title</label>
                <input type="text" name="ServiceTitle" maxlength="150" required
                       value="<?php echo htmlspecialchars($form['ServiceTitle']); ?>">
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="Description" rows="4" required><?php echo htmlspecialchars($form['Description']); ?></textarea>
            </div>
            <div class="form-group">
                <label>Base Price ($)</label>
                <input type="number" name="BasePrice" step="0.01" min="0.01" required
                       value="<?php echo htmlspecialchars((string)$form['BasePrice']); ?>">
            </div>
            <div class="form-group">
                <label>Delivery Days</label>
                <input type="number" name="DeliveryDays" min="1" required
                       value="<?php echo htmlspecialchars((string)$form['DeliveryDays']); ?>">
            </div>
            <button type="submit" class="btn-submit"><?php echo $isEditing ? 'Save Changes' : 'Add Service'; ?></button>
            <?php if ($isEditing): ?>
                <div style="margin-top: 12px; text-align: center;">
                    <a href="manage_services.php" style="color: #94a3b8; text-decoration: none;">Cancel Edit</a>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <div class="card" style="margin-top: 20px;">
        <h3 style="color: #38bdf8; margin-bottom: 14px;">My Services (<?php echo count($services); ?>)</h3>
        <?php if (count($services) === 0): ?>
            <p style="color: #94a3b8;">You have not created any services yet.</p>
        <?php else: ?>
            <table style="width: 100%; text-align: left; border-collapse: collapse;">
                <tr style="border-bottom: 1px solid #475569; color: #94a3b8;">
                    <th style="padding: 10px 8px;">Title</th>
                    <th style="padding: 10px 8px;">Price</th>
                    <th style="padding: 10px 8px;">Days</th>
                    <th style="padding: 10px 8px;">Actions</th>
                </tr>
                <?php foreach ($services as $s): ?>
                <tr style="border-bottom: 1px solid #334155;">
                    <td style="padding: 10px 8px;"><?php echo htmlspecialchars($s['ServiceTitle']); ?></td>
                    <td style="padding: 10px 8px; color: #22c55e; font-weight: 600;">$<?php echo number_format((float)$s['BasePrice'], 2); ?></td>
                    <td style="padding: 10px 8px;"><?php echo (int)$s['DeliveryDays']; ?></td>
                    <td style="padding: 10px 8px;">
                        <a href="manage_services.php?edit=<?php echo (int)$s['ServiceID']; ?>" style="color: #38bdf8; margin-right: 12px; text-decoration: none; font-weight: 600;">Edit</a>
                        <form method="POST" action="manage_services.php" style="display: inline;"
                              onsubmit="return confirm('Delete this service?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="ServiceID" value="<?php echo (int)$s['ServiceID']; ?>">
                            <button type="submit" style="background: none; border: none; color: #ef4444; cursor: pointer; font-weight: 600;">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>