
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$sql = "
    SELECT DATE(b.backup_date) AS backup_day,
           COUNT(*) AS total
    FROM backups b
    INNER JOIN files f ON b.file_id = f.id
    WHERE f.user_id = ?
      AND b.backup_date >= CURDATE() - INTERVAL 6 DAY
    GROUP BY DATE(b.backup_date)
    ORDER BY backup_day ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$backupData = [];

while ($row = $result->fetch_assoc()) {
    $backupData[$row['backup_day']] = (int)$row['total'];
}

$stmt->close();

$chartData = [];
$maxValue = 0;

for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $total = $backupData[$day] ?? 0;

    $chartData[] = [
        'day' => date('D', strtotime($day)),
        'date' => $day,
        'total' => $total
    ];

    if ($total > $maxValue) {
        $maxValue = $total;
    }
}

$scale = max($maxValue, 1);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Backup History Chart</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px;
    font-family: Arial, sans-serif;
    background: #f3f6fb;
    color: #24324a;
}

.container {
    max-width: 950px;
    margin: auto;
}

h1 {
    margin-bottom: 8px;
}

.subtitle {
    color: #68758a;
    margin-bottom: 25px;
}

.chart-card {
    background: white;
    padding: 25px;
    border-radius: 14px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.06);
}

.chart {
    height: 300px;
    display: flex;
    align-items: flex-end;
    justify-content: space-around;
    gap: 15px;
    border-bottom: 2px solid #dce3ed;
    padding: 15px 5px 0;
}

.bar-column {
    flex: 1;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
}

.bar-value {
    font-weight: bold;
    color: #243b64;
}

.bar {
    width: 65%;
    max-width: 65px;
    min-height: 3px;
    background: #3978d4;
    border-radius: 7px 7px 0 0;
}

.day {
    margin-top: 10px;
    font-weight: bold;
    color: #526078;
}

.date {
    font-size: 11px;
    color: #8791a2;
}

.total {
    margin-top: 25px;
    padding: 15px;
    background: #edf3ff;
    border-radius: 8px;
    font-weight: bold;
}

.back {
    display: inline-block;
    margin-top: 20px;
    color: #245db0;
    text-decoration: none;
    font-weight: bold;
}

.empty {
    text-align: center;
    padding: 30px;
    color: #68758a;
}
</style>
</head>

<body>

<div class="container">

<h1>Backup History Chart</h1>

<p class="subtitle">
Daily backup activity for the last 7 days
</p>

<div class="chart-card">

<h3>Daily Backup Activity</h3>

<div class="chart">

<?php foreach ($chartData as $item): ?>

<div class="bar-column">

<div class="bar-value">
<?= $item['total'] ?>
</div>

<div
    class="bar"
    title="<?= htmlspecialchars($item['date']) ?>: <?= $item['total'] ?> backups"
    style="height: <?= ($item['total'] / $scale) * 220 ?>px;">
</div>

<div class="day">
<?= htmlspecialchars($item['day']) ?>
</div>

<div class="date">
<?= date('d/m', strtotime($item['date'])) ?>
</div>

</div>

<?php endforeach; ?>

</div>

<div class="total">
Total backups in the last 7 days:
<?= array_sum(array_column($chartData, 'total')) ?>
</div>

</div>

<a class="back" href="../index.php">← Back to Dashboard</a>

</div>

</body>
</html>
