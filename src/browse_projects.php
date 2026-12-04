<?php
require_once 'db_connect.php';
require_once 'includes/header.php';

$search = trim($_GET['search'] ?? '');
$minBudget = trim($_GET['min_budget'] ?? '');
$projects = [];

if ($conn) {
    $sql = "SELECT p.ProjectID, p.Title, p.Description, p.Budget, p.Deadline, p.ProjectStatus, u.FullName AS ClientName, c.CompanyName
            FROM dbo.Projects p
            INNER JOIN dbo.Clients c ON p.ClientID = c.ClientID
            INNER JOIN dbo.Users u ON c.UserID = u.UserID
            WHERE p.ProjectStatus = 'Open'";
    $params = [];

    if ($search !== '') {
        $sql .= " AND (p.Title LIKE ? OR p.Description LIKE ?)";
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
    }

    if ($minBudget !== '' && is_numeric($minBudget)) {
        $sql .= " AND p.Budget >= ?";
        $params[] = (float)$minBudget;
    }

    $sql .= " ORDER BY p.ProjectID DESC";
    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $projects[] = $row;
        }
    }
}

$role = $_SESSION['UserRole'] ?? '';
?>

<style>
    .container {
        max-width: 1100px;
        margin: 40px auto;
        padding: 0 20px;
        flex: 1;
        width: 100%;
    }
    .page-header {
        margin-bottom: 28px;
    }
    .page-header h1 {
        font-size: 2rem;
        color: #f8fafc;
        margin: 0 0 8px;
    }
    .page-header p {
        color: #94a3b8;
        margin: 0;
    }
    .filter-bar {
        background-color: #1e293b;
        border: 1px solid #334155;
        border-radius: 10px;
        padding: 20px;
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 30px;
    }
    .filter-bar input {
        background-color: #0f172a;
        border: 1px solid #334155;
        color: #f8fafc;
        padding: 10px 14px;
        border-radius: 6px;
        font-size: 0.95rem;
    }
    .filter-bar input[type="text"] {
        flex: 2;
        min-width: 220px;
    }
    .filter-bar input[type="number"] {
        flex: 1;
        min-width: 150px;
    }
    .btn-primary {
        background-color: #38bdf8;
        color: #0f172a;
        border: none;
        padding: 10px 22px;
        border-radius: 6px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
    }
    .btn-primary:hover {
        background-color: #0284c7;
        color: #ffffff;
    }
    .btn-reset {
        border: 1px solid #475569;
        color: #cbd5e1;
        padding: 10px 18px;
        border-radius: 6px;
        text-decoration: none;
        display: inline-block;
    }
    .project-list {
        display: flex;
        flex-direction: column;
        gap: 18px;
    }
    .project-card {
        background-color: #1e293b;
        border: 1px solid #334155;
        border-radius: 10px;
        padding: 24px;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
        flex-wrap: wrap;
    }
    .project-info {
        flex: 1;
        min-width: 260px;
    }
    .project-info h3 {
        color: #f8fafc;
        margin: 0 0 8px;
        font-size: 1.25rem;
    }
    .client-meta {
        color: #38bdf8;
        font-size: 0.88rem;
        margin-bottom: 12px;
    }
    .project-info p {
        color: #94a3b8;
        line-height: 1.6;
        margin: 0;
        font-size: 0.95rem;
    }
    .project-side {
        text-align: right;
        min-width: 170px;
    }
    .budget {
        font-size: 1.4rem;
        font-weight: 700;
        color: #4ade80;
        margin-bottom: 6px;
    }
    .deadline {
        color: #94a3b8;
        font-size: 0.85rem;
        margin-bottom: 14px;
    }
    .empty-state {
        background-color: #1e293b;
        border: 1px dashed #334155;
        border-radius: 10px;
        padding: 40px;
        text-align: center;
        color: #94a3b8;
    }
</style>

<div class="container">
    <div class="page-header">
        <h1>Browse Open AI Projects</h1>
        <p>Explore active client requirements in machine learning, NLP, computer vision, and AI engineering.</p>
    </div>

    <form method="GET" class="filter-bar">
        <input type="text" name="search" placeholder="Search by keyword (e.g., Chatbot, Computer Vision, LLM)..." value="<?php echo htmlspecialchars($search); ?>">
        <input type="number" name="min_budget" step="0.01" placeholder="Min Budget ($)" value="<?php echo htmlspecialchars($minBudget); ?>">
        <button type="submit" class="btn-primary">Filter Projects</button>
        <?php if ($search !== '' || $minBudget !== ''): ?>
            <a href="browse_projects.php" class="btn-reset">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (count($projects) > 0): ?>
        <div class="project-list">
            <?php foreach ($projects as $p): ?>
                <div class="project-card">
                    <div class="project-info">
                        <h3><?php echo htmlspecialchars($p['Title']); ?></h3>
                        <div class="client-meta">
                            Posted by <?php echo htmlspecialchars($p['ClientName']); ?>
                            <?php if (!empty($p['CompanyName'])): ?>
                                &bull; <?php echo htmlspecialchars($p['CompanyName']); ?>
                            <?php endif; ?>
                        </div>
                        <p><?php echo nl2br(htmlspecialchars($p['Description'] ?? '')); ?></p>
                    </div>
                    <div class="project-side">
                        <div class="budget">$<?php echo number_format((float)$p['Budget'], 2); ?></div>
                        <div class="deadline">
                            <?php
                            if ($p['Deadline'] instanceof DateTime) {
                                echo 'Deadline: ' . $p['Deadline']->format('Y-m-d');
                            } else {
                                echo 'Status: ' . htmlspecialchars($p['ProjectStatus']);
                            }
                            ?>
                        </div>
                        <?php if ($role === 'Freelancer'): ?>
                            <a href="submit_proposal.php?project_id=<?php echo (int)$p['ProjectID']; ?>" class="btn-primary">Submit Proposal</a>
                        <?php elseif ($role === ''): ?>
                            <a href="login.php" class="btn-primary">Login to Apply</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            No open projects found matching your criteria.
        </div>
    <?php endif; ?>
</div>
</body>
</html>