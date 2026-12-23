
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Total uploaded files
$fileResult = $conn->query(
    "SELECT COUNT(*) AS total FROM files"
);
$totalFiles = $fileResult->fetch_assoc()["total"];

// Total backups
$backupResult = $conn->query(
    "SELECT COUNT(*) AS total FROM backups"
);
$totalBackups = $backupResult->fetch_assoc()["total"];

// Total recovery activities
$recoveryResult = $conn->query(
    "SELECT COUNT(*) AS total FROM recovery_logs"
);
$totalRecoveries = $recoveryResult->fetch_assoc()["total"];

// Latest backup date
$latestResult = $conn->query(
    "SELECT MAX(backup_date) AS latest FROM backups"
);
$latestBackup = $latestResult->fetch_assoc()["latest"];

// Recent backup records
$recentResult = $conn->query(
    "SELECT
        b.backup_name,
        b.backup_date,
        f.original_name
     FROM backups b
     INNER JOIN files f ON b.file_id = f.id
     ORDER BY b.backup_date DESC
     LIMIT 20"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Backup Verification Report</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}

.container {
    max-width: 1100px;
    margin: auto;
}

h1 {
    color: #1e3a8a;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin: 25px 0;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}

.card h3 {
    color: #64748b;
    font-size: 15px;
}

.number {
    font-size: 32px;
    font-weight: bold;
    color: #2563eb;
}

.panel {
    background: white;
    padding: 25px;
    border-radius: 12px;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
}

th {
    background: #eff6ff;
}

.status {
    color: #15803d;
    font-weight: bold;
}

.back {
    display: inline-block;
    margin-top: 20px;
    padding: 12px 20px;
    background: #2563eb;
    color: white;
    text-decoration: none;
    border-radius: 7px;
}

@media(max-width:600px) {
    body {
        padding: 15px;
    }
}
</style>
</head>

<body>

<div class="container">

<h1>Backup Verification Report</h1>
<p>Cloud File Backup and Recovery System</p>

<div class="cards">

<div class="card">
<h3>Total Uploaded Files</h3>
<div class="number"><?php echo e($totalFiles); ?></div>
</div>

<div class="card">
<h3>Total Backups</h3>
<div class="number"><?php echo e($totalBackups); ?></div>
</div>

<div class="card">
<h3>Recovery Activities</h3>
<div class="number"><?php echo e($totalRecoveries); ?></div>
</div>

<div class="card">
<h3>Latest Backup</h3>
<div class="number" style="font-size:18px;">
<?php
echo $latestBackup
    ? e(date("d-m-Y H:i", strtotime($latestBackup)))
    : "No backups";
?>
</div>
</div>

</div>

<div class="panel">

<h2>Recent Backup Records</h2>

<table>

<thead>
<tr>
<th>Original File</th>
<th>Backup Name</th>
<th>Backup Date</th>
<th>Status</th>
</tr>
</thead>

<tbody>

<?php if ($recentResult->num_rows > 0): ?>

<?php while ($row = $recentResult->fetch_assoc()): ?>

<tr>
<td><?php echo e($row["original_name"]); ?></td>
<td><?php echo e($row["backup_name"]); ?></td>
<td><?php echo e($row["backup_date"]); ?></td>
<td class="status">Recorded</td>
</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
<td colspan="4">No backup records found.</td>
</tr>

<?php endif; ?>

</tbody>
</table>

<a class="back" href="../index.php">Back to Dashboard</a>

</div>
</div>

</body>
</html>
