
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

$sql = "SELECT b.id, b.backup_name, b.backup_path, b.backup_date,
               f.original_name
        FROM backups b
        INNER JOIN files f ON b.file_id = f.id
        WHERE f.user_id = ?
        ORDER BY b.backup_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My Backups</title>
<style>
* { box-sizing: border-box; }
body {
    margin: 0;
    padding: 30px;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}
.container {
    max-width: 1000px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 18px #00000012;
}
h1 { margin-top: 0; }
.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #2563eb;
    text-decoration: none;
}
table {
    width: 100%;
    border-collapse: collapse;
}
th, td {
    padding: 14px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
}
th { background: #eff6ff; }
.empty {
    padding: 25px;
    text-align: center;
    color: #64748b;
}
@media(max-width:650px) {
    body { padding: 12px; }
    .container { padding: 15px; overflow-x: auto; }
    table { min-width: 600px; }
}
</style>
</head>
<body>
<div class="container">
    <a class="back" href="../index.php">← Back to Dashboard</a>
    <h1>My Backups</h1>
    <p>View your stored backup records here.</p>

    <?php if ($result && $result->num_rows > 0): ?>
    <table>
        <thead>
        <tr>
            <th>Original File</th>
            <th>Backup Name</th>
            <th>Backup Date</th>
        </tr>
        </thead>
        <tbody>
        <?php while ($backup = $result->fetch_assoc()): ?>
        <tr>
            <td><?= e($backup["original_name"]) ?></td>
            <td><?= e($backup["backup_name"]) ?></td>
            <td><?= e($backup["backup_date"]) ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
        <div class="empty">No backups found yet.</div>
    <?php endif; ?>

</div>
</body>
</html>
<?php
$stmt->close();
?>
