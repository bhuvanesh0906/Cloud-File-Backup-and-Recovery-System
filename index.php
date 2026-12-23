
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$userId = (int)$_SESSION["user_id"];
$userName = $_SESSION["name"] ?? "User";

// Total uploaded files
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total FROM files WHERE user_id = ?"
);
$stmt->bind_param("i", $userId);
$stmt->execute();
$totalFiles = $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// Total backups
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM backups b
     INNER JOIN files f ON b.file_id = f.id
     WHERE f.user_id = ?"
);
$stmt->bind_param("i", $userId);
$stmt->execute();
$totalBackups = $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// Total recovery activities
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM recovery_logs
     WHERE user_id = ?"
);
$stmt->bind_param("i", $userId);
$stmt->execute();
$totalRecoveries = $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Cloud File Backup and Recovery System</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}

.header {
    background: #0f172a;
    color: white;
    padding: 22px 35px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.header h2 {
    font-size: 22px;
}

.logout {
    background: #ef4444;
    color: white;
    text-decoration: none;
    padding: 11px 18px;
    border-radius: 7px;
}

.container {
    max-width: 1150px;
    margin: 35px auto;
    padding: 0 20px;
}

.welcome {
    margin-bottom: 28px;
}

.welcome h1 {
    font-size: 28px;
    margin-bottom: 9px;
}

.welcome p {
    color: #64748b;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 35px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px #0000000d;
}

.stat-card h3 {
    color: #64748b;
    font-size: 15px;
    margin-bottom: 15px;
}

.stat-card h1 {
    font-size: 32px;
    color: #2563eb;
}

.section-title {
    margin-bottom: 18px;
    font-size: 21px;
}

.menu {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.menu-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px #0000000d;
    text-decoration: none;
    color: #1e293b;
    transition: 0.2s;
}

.menu-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 7px 18px #00000018;
}

.menu-card .symbol {
    font-size: 30px;
    margin-bottom: 15px;
}

.menu-card h3 {
    margin-bottom: 9px;
}

.menu-card p {
    color: #64748b;
    font-size: 14px;
    line-height: 1.5;
}

.footer {
    text-align: center;
    padding: 30px;
    color: #64748b;
    font-size: 13px;
}

@media(max-width: 750px) {
    .stats, .menu {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 500px) {
    .stats, .menu {
        grid-template-columns: 1fr;
    }

    .header {
        padding: 20px;
    }
}
</style>
</head>

<body>

<header class="header">
    <h2>☁ Cloud Backup System</h2>
    <a class="logout" href="logout.php">Logout</a>
</header>

<main class="container">

    <section class="welcome">
        <h1>Welcome, <?= e($userName) ?>!</h1>
        <p>Manage your files, backups and recovery activities from one place.</p>
    </section>

    <section class="stats">

        <div class="stat-card">
            <h3>Total Uploaded Files</h3>
            <h1><?= (int)$totalFiles ?></h1>
        </div>

        <div class="stat-card">
            <h3>Total Backups</h3>
            <h1><?= (int)$totalBackups ?></h1>
        </div>

        <div class="stat-card">
            <h3>Recovery Activities</h3>
            <h1><?= (int)$totalRecoveries ?></h1>
        </div>

    </section>

    <h2 class="section-title">File Management</h2>

    <section class="menu">

        <a class="menu-card" href="user/upload.php">
            <div class="symbol">📤</div>
            <h3>Upload Files</h3>
            <p>Upload and store your files securely.</p>
        </a>

        <a class="menu-card" href="user/files.php">
            <div class="symbol">📁</div>
            <h3>My Files</h3>
            <p>View, download and manage your uploaded files.</p>
        </a>

        <a class="menu-card" href="user/create_backup.php">
            <div class="symbol">💾</div>
            <h3>Create Backup</h3>
            <p>Create backup copies of your uploaded files.</p>
        </a>

        <a class="menu-card" href="user/backups.php">
            <div class="symbol">🗂️</div>
            <h3>My Backups</h3>
            <p>View your saved backup records.</p>
        </a>

        <a class="menu-card" href="user/recovery.php">
            <div class="symbol">📋</div>
            <h3>Recovery History</h3>
            <p>View your previous recovery activities.</p>
        </a>

        <a class="menu-card" href="user/restore_backup.php">
            <div class="symbol">♻️</div>
            <h3>Restore Backup</h3>
            <p>Restore your files from previously created backups.</p>
        </a>

    </section>

</main>

<footer class="footer">
    Cloud File Backup and Recovery System
    <br>
    Secure File Storage and Management
</footer>

</body>
</html>
