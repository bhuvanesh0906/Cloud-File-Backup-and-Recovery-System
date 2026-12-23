
<?php
session_start();

require_once __DIR__ . "/config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$userName = $_SESSION['name'] ?? 'User';

// Count uploaded files
$fileQuery = $conn->prepare(
    "SELECT COUNT(*) AS total FROM files WHERE user_id = ?"
);
$fileQuery->bind_param("i", $user_id);
$fileQuery->execute();
$totalFiles = $fileQuery->get_result()->fetch_assoc()['total'];
$fileQuery->close();

// Count backups
$backupQuery = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM backups b
     INNER JOIN files f ON b.file_id = f.id
     WHERE f.user_id = ?"
);
$backupQuery->bind_param("i", $user_id);
$backupQuery->execute();
$totalBackups = $backupQuery->get_result()->fetch_assoc()['total'];
$backupQuery->close();

// Count recovery records
$totalRecoveries = 0;

try {
    $recoveryQuery = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM recovery_logs
         WHERE user_id = ?"
    );

    $recoveryQuery->bind_param("i", $user_id);
    $recoveryQuery->execute();

    $totalRecoveries =
        $recoveryQuery->get_result()->fetch_assoc()['total'];

    $recoveryQuery->close();

} catch (Throwable $e) {
    $totalRecoveries = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Cloud Backup Dashboard</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f3f6fb;
    color: #24324a;
}

.header {
    background: #243b64;
    color: white;
    padding: 20px 35px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.header h2 {
    margin: 0;
}

.logout {
    background: #e74c3c;
    color: white;
    padding: 10px 18px;
    text-decoration: none;
    border-radius: 6px;
}

.container {
    max-width: 1200px;
    margin: 30px auto;
    padding: 0 20px;
}

.welcome {
    margin-bottom: 25px;
}

.welcome h1 {
    margin-bottom: 8px;
}

.welcome p {
    color: #718096;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 35px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

.stat-card h3 {
    color: #718096;
    font-size: 15px;
    margin-top: 0;
}

.stat-card .number {
    font-size: 30px;
    font-weight: bold;
    color: #243b64;
}

.section-title {
    margin-bottom: 20px;
}

.features {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.feature-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
    transition: 0.2s;
}

.feature-card:hover {
    transform: translateY(-4px);
}

.feature-card h3 {
    margin-top: 0;
    color: #243b64;
}

.feature-card p {
    color: #718096;
    line-height: 1.5;
    min-height: 45px;
}

.btn {
    display: inline-block;
    background: #3978d4;
    color: white;
    text-decoration: none;
    padding: 10px 16px;
    border-radius: 6px;
    margin-top: 10px;
}

.btn:hover {
    background: #245db0;
}

.footer {
    text-align: center;
    padding: 30px;
    color: #8791a2;
    margin-top: 30px;
}

@media(max-width: 600px) {
    .header {
        padding: 18px;
    }

    .container {
        margin-top: 20px;
    }
}
</style>
</head>

<body>

<div class="header">
    <h2>Cloud Backup System</h2>

    <a href="logout.php" class="logout">Logout</a>
</div>

<div class="container">

    <div class="welcome">
        <h1>
            Welcome, <?= htmlspecialchars($userName) ?>!
        </h1>

        <p>
            Manage your files, backups and recovery activities
            from your dashboard.
        </p>
    </div>

    <div class="stats">

        <div class="stat-card">
            <h3>Total Uploaded Files</h3>
            <div class="number"><?= (int)$totalFiles ?></div>
        </div>

        <div class="stat-card">
            <h3>Total Backups</h3>
            <div class="number"><?= (int)$totalBackups ?></div>
        </div>

        <div class="stat-card">
            <h3>Total Recoveries</h3>
            <div class="number"><?= (int)$totalRecoveries ?></div>
        </div>

    </div>

    <h2 class="section-title">Project Features</h2>

    <div class="features">

        <div class="feature-card">
            <h3>File Upload</h3>
            <p>Upload your files securely into the backup system.</p>
            <a href="user/upload.php" class="btn">Upload File</a>
        </div>

        <div class="feature-card">
            <h3>My Files</h3>
            <p>View, download and manage your uploaded files.</p>
            <a href="user/files.php" class="btn">View Files</a>
        </div>

        <div class="feature-card">
            <h3>Create Backup</h3>
            <p>Create a backup copy of your uploaded files.</p>
            <a href="user/create_backup.php" class="btn">Create Backup</a>
        </div>

        <div class="feature-card">
            <h3>My Backups</h3>
            <p>View your available backup records.</p>
            <a href="user/backups.php" class="btn">View Backups</a>
        </div>

        <div class="feature-card">
            <h3>Recovery History</h3>
            <p>View your previous file recovery activities.</p>
            <a href="user/recovery.php" class="btn">View Recovery</a>
        </div>

        <div class="feature-card">
            <h3>Restore Backup</h3>
            <p>Restore files from your existing backup copies.</p>
            <a href="user/restore_backup.php" class="btn">Restore File</a>
        </div>

        <div class="feature-card">
            <h3>Backup Verification Report</h3>
            <p>View backup information and verification records.</p>
            <a href="admin/backup_report.php" class="btn">View Report</a>
        </div>

        <div class="feature-card">
            <h3>Download PDF Report</h3>
            <p>Generate and download your backup report as a PDF.</p>
            <a href="admin/download_report.php" class="btn">Download PDF</a>
        </div>

        <div class="feature-card">
            <h3>Backup History Chart</h3>
            <p>View your daily backup activity for the last seven days.</p>
            <a href="user/backup_chart.php" class="btn">View Backup Chart</a>
        </div>

        <!-- NEW FEATURE: BACKUP INTEGRITY VERIFICATION -->

        <div class="feature-card">
            <h3>Backup Integrity Verification</h3>
            <p>
                Verify backup file integrity using SHA-256
                hash comparison.
            </p>
            <a href="user/verify_backup.php" class="btn">
                Verify Backup
            </a>
        </div>

    </div>

</div>

<div class="footer">
    Cloud File Backup and Recovery System
</div>

</body>
</html>
