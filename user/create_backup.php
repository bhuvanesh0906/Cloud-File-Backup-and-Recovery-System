
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];
$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fileId = (int) ($_POST["file_id"] ?? 0);

    $stmt = $conn->prepare(
        "SELECT id, original_name, stored_name
         FROM files
         WHERE id = ? AND user_id = ?"
    );
    $stmt->bind_param("ii", $fileId, $userId);
    $stmt->execute();
    $file = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$file) {
        $error = "File not found.";
    } else {
        $source = realpath(__DIR__ . "/../uploads/" . $file["stored_name"]);
        $uploadDir = realpath(__DIR__ . "/../uploads");
        $backupDir = __DIR__ . "/../backups";

        if (!$source || !$uploadDir ||
            strpos($source, $uploadDir . DIRECTORY_SEPARATOR) !== 0 ||
            !is_file($source)) {
            $error = "Original file is missing.";
        } elseif (!is_dir($backupDir) &&
                  !mkdir($backupDir, 0755, true)) {
            $error = "Could not create backup folder.";
        } else {
            $backupName = bin2hex(random_bytes(16)) . ".bak";
            $backupPath = $backupDir . DIRECTORY_SEPARATOR . $backupName;

            if (copy($source, $backupPath)) {
                $relativePath = "backups/" . $backupName;

                $insert = $conn->prepare(
                    "INSERT INTO backups
                     (file_id, backup_name, backup_path, backup_date)
                     VALUES (?, ?, ?, NOW())"
                );
                $insert->bind_param(
                    "iss",
                    $fileId,
                    $file["original_name"],
                    $relativePath
                );

                if ($insert->execute()) {
                    $message = "Backup created successfully!";
                } else {
                    unlink($backupPath);
                    $error = "Could not save backup record.";
                }
                $insert->close();
            } else {
                $error = "Could not copy the file.";
            }
        }
    }
}

$stmt = $conn->prepare(
    "SELECT id, original_name, file_size
     FROM files WHERE user_id = ?
     ORDER BY uploaded_at DESC"
);
$stmt->bind_param("i", $userId);
$stmt->execute();
$files = $stmt->get_result();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Create Backup</title>
<style>
body {
    margin: 0;
    padding: 30px;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}
.container {
    max-width: 850px;
    margin: auto;
    padding: 25px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 18px #00000012;
}
.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #2563eb;
    text-decoration: none;
}
.file {
    padding: 16px;
    margin: 12px 0;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}
button {
    border: 0;
    border-radius: 6px;
    padding: 10px 16px;
    background: #2563eb;
    color: white;
    cursor: pointer;
}
.success { color: #15803d; }
.error { color: #dc2626; }
.empty { color: #64748b; padding: 20px; }
@media(max-width:600px) {
    body { padding: 12px; }
    .file { align-items: flex-start; flex-direction: column; }
}
</style>
</head>
<body>
<div class="container">
    <a class="back" href="../index.php">← Back to Dashboard</a>
    <h1>Create File Backup</h1>
    <p>Select an uploaded file to create a backup copy.</p>

    <?php if ($message): ?>
        <p class="success"><?= e($message) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if ($files->num_rows > 0): ?>
        <?php while ($file = $files->fetch_assoc()): ?>
        <div class="file">
            <div>
                <strong><?= e($file["original_name"]) ?></strong><br>
                <small><?= number_format($file["file_size"] / 1024, 2) ?> KB</small>
            </div>
            <form method="POST">
                <input type="hidden" name="file_id"
                       value="<?= (int)$file["id"] ?>">
                <button type="submit">Create Backup</button>
            </form>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="empty">Upload a file first to create a backup.</p>
    <?php endif; ?>
</div>
</body>
</html>
<?php
$stmt->close();
?>
