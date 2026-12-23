
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

$sql = "SELECT r.id, r.recovery_date, r.status, f.original_name
        FROM recovery_logs r
        LEFT JOIN files f ON r.file_id = f.id
        WHERE r.user_id = ?
        ORDER BY r.recovery_date DESC";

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
<title>File Recovery</title>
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
.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #2563eb;
    text-decoration: none;
}
table { width: 100%; border-collapse: collapse; }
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
    table { min-width: 550px; }
}
</style>
</head>
<body>
<div class="container">
    <a class="back" href="../index.php">← Back to Dashboard</a>
    <h1>File Recovery</h1>
    <p>View your previous file recovery activities.</p>

    <?php if ($result && $result->num_rows > 0): ?>
    <table>
        <thead>
        <tr>
            <th>File Name</th>
            <th>Recovery Date</th>
            <th>Status</th>
        </tr>
        </thead>
        <tbody>
        <?php while ($log = $result->fetch_assoc()): ?>
        <tr>
            <td><?= e($log["original_name"] ?? "File unavailable") ?></td>
            <td><?= e($log["recovery_date"]) ?></td>
            <td><?= e($log["status"]) ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
        <div class="empty">No recovery activities found yet.</div>
    <?php endif; ?>
</div>
</body>
</html>
<?php
$stmt->close();
?>
