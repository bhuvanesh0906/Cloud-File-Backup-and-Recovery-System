
<?php
session_start();

require_once __DIR__ . "/config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$userName = $_SESSION['name'] ?? 'User';

// Total uploaded files
$fileQuery = $conn->prepare(
    "SELECT COUNT(*) AS total FROM files WHERE user_id = ?"
);
$fileQuery->bind_param("i", $user_id);
$fileQuery->execute();
$totalFiles = (int)$fileQuery->get_result()->fetch_assoc()['total'];
$fileQuery->close();

// Total backups
$backupQuery = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM backups b
     INNER JOIN files f ON b.file_id = f.id
     WHERE f.user_id = ?"
);
$backupQuery->bind_param("i", $user_id);
$backupQuery->execute();
$totalBackups = (int)$backupQuery->get_result()->fetch_assoc()['total'];
$backupQuery->close();

// Total recoveries
$totalRecoveries = 0;

try {
    $recoveryQuery = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM recovery_logs
         WHERE user_id = ?"
    );

    $recoveryQuery->bind_param("i", $user_id);
    $recoveryQuery->execute();

    $totalRecoveries = (int)$recoveryQuery
        ->get_result()->fetch_assoc()['total'];

    $recoveryQuery->close();

} catch (Throwable $e) {
    $totalRecoveries = 0;
}

// Storage used
$storageQuery = $conn->prepare(
    "SELECT COALESCE(SUM(file_size), 0) AS total
     FROM files WHERE user_id = ?"
);

$storageQuery->bind_param("i", $user_id);
$storageQuery->execute();

$totalStorage = (int)$storageQuery
    ->get_result()->fetch_assoc()['total'];

$storageQuery->close();

if ($totalStorage >= 1048576) {
    $storageDisplay = number_format($totalStorage / 1048576, 2) . " MB";
} elseif ($totalStorage >= 1024) {
    $storageDisplay = number_format($totalStorage / 1024, 2) . " KB";
} else {
    $storageDisplay = $totalStorage . " Bytes";
}

// Recent files
$recentQuery = $conn->prepare(
    "SELECT original_name, file_size, uploaded_at
     FROM files
     WHERE user_id = ?
     ORDER BY uploaded_at DESC
     LIMIT 5"
);

$recentQuery->bind_param("i", $user_id);
$recentQuery->execute();

$recentFiles = $recentQuery->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Cloud File Backup Dashboard</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f6fc;
    color: #1e293b;
}

.layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */

.sidebar {
    width: 245px;
    background: linear-gradient(180deg, #102c58, #071a39);
    color: white;
    position: fixed;
    top: 0;
    bottom: 0;
    left: 0;
    overflow-y: auto;
}

.logo {
    padding: 25px 18px;
    display: flex;
    align-items: center;
    gap: 12px;
    border-bottom: 1px solid rgba(255,255,255,.12);
}

.logo-icon {
    font-size: 30px;
}

.logo h2 {
    font-size: 16px;
    line-height: 1.4;
}

.menu {
    padding: 18px 10px;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 15px;
    margin-bottom: 5px;
    border-radius: 7px;
    text-decoration: none;
    color: #dce7f8;
    font-size: 14px;
    transition: .2s;
}

.menu a:hover,
.menu a.active {
    background: #0877ed;
    color: white;
}

.menu-icon {
    width: 20px;
    text-align: center;
    font-size: 17px;
}

/* MAIN CONTENT */

.main {
    margin-left: 245px;
    width: calc(100% - 245px);
}

.topbar {
    background: white;
    padding: 19px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #e6eaf0;
}

.topbar h3 {
    font-size: 18px;
}

.profile {
    font-size: 14px;
    color: #334155;
}

.content {
    padding: 30px;
}

.welcome {
    margin-bottom: 25px;
}

.welcome h1 {
    font-size: 27px;
    margin-bottom: 9px;
}

.welcome p {
    color: #64748b;
    font-size: 14px;
}

/* STATISTICS */

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 30px;
}

.stat-card {
    padding: 23px;
    border-radius: 11px;
    color: white;
    min-height: 125px;
    box-shadow: 0 4px 10px rgba(0,0,0,.08);
}

.stat-card .icon {
    font-size: 25px;
    margin-bottom: 12px;
}

.stat-card h3 {
    font-size: 13px;
    font-weight: normal;
    margin-bottom: 9px;
}

.stat-card .number {
    font-size: 27px;
    font-weight: bold;
}

.blue {
    background: linear-gradient(135deg, #0878ed, #0755c7);
}

.green {
    background: linear-gradient(135deg, #13ae79, #07865c);
}

.purple {
    background: linear-gradient(135deg, #8065e8, #5943c5);
}

.orange {
    background: linear-gradient(135deg, #ff9d23, #ed7410);
}

/* RECENT FILES */

.panel {
    background: white;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,.04);
    margin-bottom: 30px;
}

.panel h2 {
    font-size: 19px;
    margin-bottom: 8px;
}

.panel-subtitle {
    color: #64748b;
    font-size: 13px;
    margin-bottom: 20px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 550px;
}

th {
    background: #f0f4fa;
    color: #334155;
    font-size: 13px;
    text-align: left;
    padding: 14px;
}

td {
    padding: 14px;
    border-bottom: 1px solid #e8edf4;
    font-size: 13px;
}

tr:hover td {
    background: #f8faff;
}

.file-name {
    font-weight: bold;
    color: #243b64;
}

.empty {
    text-align: center;
    color: #718096;
    padding: 30px;
}

.view-btn {
    display: inline-block;
    background: #0878ed;
    color: white;
    padding: 10px 20px;
    text-decoration: none;
    border-radius: 6px;
    font-size: 13px;
    margin-top: 18px;
}

.view-btn:hover {
    background: #0755c7;
}

/* FOOTER */

.footer {
    text-align: center;
    padding: 25px;
    color: #94a3b8;
    font-size: 13px;
}

/* RESPONSIVE */

@media(max-width: 1100px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 700px) {

    .sidebar {
        width: 70px;
    }

    .logo {
        justify-content: center;
        padding: 20px 5px;
    }

    .logo h2,
    .menu a span:last-child {
        display: none;
    }

    .menu a {
        justify-content: center;
        padding: 14px 5px;
    }

    .main {
        margin-left: 70px;
        width: calc(100% - 70px);
    }

    .content {
        padding: 18px;
    }

    .topbar {
        padding: 16px;
    }

    .stats {
        grid-template-columns: 1fr;
    }

    .welcome h1 {
        font-size: 22px;
    }
}

</style>

</head>

<body>

<div class="layout">

<!-- SIDEBAR -->

<aside class="sidebar">

    <div class="logo">
        <div class="logo-icon">☁️</div>

        <h2>
            Cloud File Backup<br>
            and Recovery System
        </h2>
    </div>

    <nav class="menu">

        <a href="index.php" class="active">
            <span class="menu-icon">⌂</span>
            <span>Dashboard</span>
        </a>

        <a href="user/upload.php">
            <span class="menu-icon">⬆</span>
            <span>Upload File</span>
        </a>

        <a href="user/files.php">
            <span class="menu-icon">▤</span>
            <span>My Files</span>
        </a>

        <a href="user/create_backup.php">
            <span class="menu-icon">☁</span>
            <span>Create Backup</span>
        </a>

        <a href="user/backups.php">
            <span class="menu-icon">▣</span>
            <span>My Backups</span>
        </a>

        <a href="user/restore_backup.php">
            <span class="menu-icon">⟳</span>
            <span>Restore Backup</span>
        </a>

        <a href="user/verify_backup.php">
            <span class="menu-icon">✓</span>
            <span>Verify Backup</span>
        </a>

        <a href="user/recovery.php">
            <span class="menu-icon">◷</span>
            <span>Recovery History</span>
        </a>

        <a href="user/backup_chart.php">
            <span class="menu-icon">▥</span>
            <span>Backup History Chart</span>
        </a>

        <a href="admin/backup_report.php">
            <span class="menu-icon">▧</span>
            <span>Reports</span>
        </a>

        <a href="admin/download_report.php">
            <span class="menu-icon">↓</span>
            <span>Download PDF</span>
        </a>

        <a href="logout.php">
            <span class="menu-icon">⇥</span>
            <span>Logout</span>
        </a>

    </nav>

</aside>

<!-- MAIN CONTENT -->

<main class="main">

    <header class="topbar">

        <h3>Dashboard</h3>

        <div class="profile">
            👤 Welcome,
            <?= htmlspecialchars($userName) ?> ▾
        </div>

    </header>

    <div class="content">

        <!-- WELCOME -->

        <section class="welcome">

            <h1>Dashboard</h1>

            <p>
                Your cloud storage at your fingertips!
            </p>

        </section>

        <!-- STATISTICS -->

        <section class="stats">

            <div class="stat-card blue">

                <div class="icon">📁</div>

                <h3>Total Files</h3>

                <div class="number">
                    <?= $totalFiles ?>
                </div>

            </div>

            <div class="stat-card green">

                <div class="icon">☁️</div>

                <h3>Total Backups</h3>

                <div class="number">
                    <?= $totalBackups ?>
                </div>

            </div>

            <div class="stat-card purple">

                <div class="icon">🛡️</div>

                <h3>Total Recoveries</h3>

                <div class="number">
                    <?= $totalRecoveries ?>
                </div>

            </div>

            <div class="stat-card orange">

                <div class="icon">💾</div>

                <h3>Storage Used</h3>

                <div class="number" style="font-size:23px">
                    <?= htmlspecialchars($storageDisplay) ?>
                </div>

            </div>

        </section>

        <!-- RECENT FILES -->

        <section class="panel">

            <h2>Recent Uploaded Files</h2>

            <p class="panel-subtitle">
                Your latest uploaded files
            </p>

            <div class="table-wrap">

                <table>

                    <thead>

                        <tr>
                            <th>#</th>
                            <th>File Name</th>
                            <th>Size</th>
                            <th>Uploaded On</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($recentFiles->num_rows > 0): ?>

                        <?php $i = 1; ?>

                        <?php while ($file = $recentFiles->fetch_assoc()): ?>

                            <tr>

                                <td><?= $i++ ?></td>

                                <td class="file-name">
                                    📄
                                    <?= htmlspecialchars($file['original_name']) ?>
                                </td>

                                <td>
                                    <?= number_format((int)$file['file_size'] / 1024, 2) ?> KB
                                </td>

                                <td>
                                    <?= htmlspecialchars($file['uploaded_at']) ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="4" class="empty">
                                No files uploaded yet.
                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <a href="user/files.php" class="view-btn">
                View All Files →
            </a>

        </section>

    </div>

    <footer class="footer">

        © 2026 Cloud File Backup and Recovery System

    </footer>

</main>

</div>

</body>
</html>

<?php
$recentQuery->close();
?>
