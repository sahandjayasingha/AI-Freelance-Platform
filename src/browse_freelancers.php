<?php
require_once 'db_connect.php';
require_once 'includes/header.php';

$search = trim($_GET['search'] ?? '');
$maxRate = trim($_GET['max_rate'] ?? '');
$freelancers = [];

if ($conn) {
    $sql = "SELECT f.FreelancerID, f.UserID, f.Headline, f.Bio, f.HourlyRate, f.ExperienceYears, u.FullName
            FROM dbo.Freelancers f
            INNER JOIN dbo.Users u ON f.UserID = u.UserID
            WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $sql .= " AND (u.FullName LIKE ? OR f.Headline LIKE ? OR f.Bio LIKE ? OR EXISTS (
                    SELECT 1 FROM dbo.Freelancer_Skills fs
                    INNER JOIN dbo.AI_Skills s ON fs.SkillID = s.SkillID
                    WHERE fs.FreelancerID = f.FreelancerID AND s.SkillName LIKE ?
                 ))";
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if ($maxRate !== '' && is_numeric($maxRate)) {
        $sql .= " AND f.HourlyRate <= ?";
        $params[] = (float)$maxRate;
    }

    $sql .= " ORDER BY f.FreelancerID DESC";
    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $fid = $row['FreelancerID'];

            $skillList = [];
            $sStmt = sqlsrv_query($conn, "SELECT s.SkillName FROM dbo.Freelancer_Skills fs INNER JOIN dbo.AI_Skills s ON fs.SkillID = s.SkillID WHERE fs.FreelancerID = ?", [$fid]);
            if ($sStmt) {
                while ($sRow = sqlsrv_fetch_array($sStmt, SQLSRV_FETCH_ASSOC)) {
                    $skillList[] = $sRow['SkillName'];
                }
            }
            $row['Skills'] = $skillList;

            $srvStmt = sqlsrv_query($conn, "SELECT COUNT(*) AS Cnt FROM dbo.AI_Services WHERE FreelancerID = ?", [$fid]);
            $row['ServiceCount'] = ($srvStmt && ($cRow = sqlsrv_fetch_array($srvStmt, SQLSRV_FETCH_ASSOC))) ? $cRow['Cnt'] : 0;

            $freelancers[] = $row;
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
        min-width: 160px;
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
    .talent-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 20px;
    }
    .talent-card {
        background-color: #1e293b;
        border: 1px solid #334155;
        border-radius: 10px;
        padding: 24px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .talent-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 10px;
    }
    .talent-top h3 {
        color: #f8fafc;
        margin: 0 0 4px;
        font-size: 1.2rem;
    }
    .headline {
        color: #38bdf8;
        font-size: 0.9rem;
        font-weight: 500;
    }
    .rate-badge {
        background-color: rgba(74, 222, 128, 0.12);
        color: #4ade80;
        border: 1px solid rgba(74, 222, 128, 0.35);
        padding: 5px 10px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 0.95rem;
        white-space: nowrap;
    }
    .bio {
        color: #94a3b8;
        font-size: 0.92rem;
        line-height: 1.5;
        margin: 12px 0 16px;
    }
    .skills-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 18px;
    }
    .skill-tag {
        background-color: #0f172a;
        border: 1px solid #334155;
        color: #cbd5e1;
        padding: 4px 10px;
        border-radius: 14px;
        font-size: 0.8rem;
    }
    .talent-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 14px;
        border-top: 1px solid #334155;
        font-size: 0.85rem;
        color: #94a3b8;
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
        <h1>Find AI Freelancers</h1>
        <p>Browse verified machine learning specialists, view their skills, and hire talent for your project.</p>
    </div>

    <form method="GET" class="filter-bar">
        <input type="text" name="search" placeholder="Search by name, role, or skill (e.g., PyTorch, NLP, Python)..." value="<?php echo htmlspecialchars($search); ?>">
        <input type="number" name="max_rate" step="0.01" placeholder="Max Hourly Rate ($)" value="<?php echo htmlspecialchars($maxRate); ?>">
        <button type="submit" class="btn-primary">Search Talent</button>
        <?php if ($search !== '' || $maxRate !== ''): ?>
            <a href="browse_freelancers.php" class="btn-reset">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (count($freelancers) > 0): ?>
        <div class="talent-grid">
            <?php foreach ($freelancers as $f): ?>
                <div class="talent-card">
                    <div>
                        <div class="talent-top">
                            <div>
                                <h3><?php echo htmlspecialchars($f['FullName']); ?></h3>
                                <div class="headline"><?php echo htmlspecialchars($f['Headline'] ?: 'AI Specialist'); ?></div>
                            </div>
                            <div class="rate-badge">$<?php echo number_format((float)$f['HourlyRate'], 2); ?>/hr</div>
                        </div>

                        <p class="bio"><?php echo htmlspecialchars(mb_strimwidth($f['Bio'] ?? 'Experienced AI and Machine Learning developer.', 0, 130, '...')); ?></p>

                        <?php if (count($f['Skills']) > 0): ?>
                            <div class="skills-wrap">
                                <?php foreach ($f['Skills'] as $sk): ?>
                                    <span class="skill-tag"><?php echo htmlspecialchars($sk); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="talent-footer">
                        <span><?php echo (int)$f['ExperienceYears']; ?> yrs exp &bull; <?php echo (int)$f['ServiceCount']; ?> services</span>
                        <?php if ($role === 'Client'): ?>
                            <a href="post_project.php" class="btn-primary">Hire / Post Job</a>
                        <?php elseif ($role === ''): ?>
                            <a href="register.php" class="btn-primary">Hire Talent</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            No freelancers found matching your search criteria.
        </div>
    <?php endif; ?>
</div>
</body>
</html>