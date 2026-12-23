
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

$userId = (int)$_SESSION["user_id"];
$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $backupId = (int)($_POST["backup_id"] ?? 0);

    $stmt = $conn->prepare(
        "SELECT b.id, b.backup_name, b.backup_path,
                f.original_name
         FROM backups b
         INNER JOIN files f ON b.file_id = f.id
         WHERE b.id = ? AND f.user_id = ?"
    );

    $stmt->bind_param("ii", $backupId, $userId);
    $stmt->execute();
    $backup = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$backup) {
        $error = "Backup not found.";
    } else {
        $backupRoot = realpath(__DIR__ . "/../backups");
        $source = realpath(
            __DIR__ . "/../" . $backup["backup_path"]
        );
        $uploadDir = __DIR__ . "/../uploads";

        if (!$backupRoot || !$source ||
            strpos($source, $backupRoot . DIRECTORY_SEPARATOR) !== 0 ||
            !is_file($source)) {
            $error = "Backup file is missing or invalid.";
        } elseif (!is_dir($uploadDir) &&
                  !mkdir($uploadDir, 0755, true)) {
            $error = "Could not access upload folder.";
        } else {
            $extension = pathinfo(
                $backup["original_name"],
                PATHINFO_EXTENSION
            );

            $newStoredName = bin2hex(random_bytes(16));
            if ($extension !== "") {
                $newStoredName .= "." . $extension;
            }

            $destination = $uploadDir . DIRECTORY_SEPARATOR .
                           $newStoredName;

            if (copy($source, $destination)) {
                $fileSize = filesize($destination);

                $insert = $conn->prepare(
                    "INSERT INTO files
                     (user_id, original_name, stored_name,
                      file_size, uploaded_at)
                     VALUES (?, ?, ?, ?, NOW())"
                );

                $insert->bind_param(
                    "issi",
                    $userId,
                    $backup["original_name"],
                    $newStoredName,
                    $fileSize
                );

                if ($insert->execute()) {
                    $newFileId = $conn->insert_id;
                    $insert->close();

                    $status = "Success";

                    $log = $conn->prepare(
                        "INSERT INTO recovery_logs
                         (user_id, file_id, recovery_date, status)
                         VALUES (?, ?, NOW(), ?)"
                    );

                    $log->bind_param(
                        "iis",
                        $userId,
                        $newFileId,
                        $status
                    );

                    if ($log->execute()) {
                        $message = "File restored successfully! A new copy has been added to My Files.";
                    } else {
                        $message = "File restored, but recovery history could not be saved.";
                    }

                    $log->close();

                } else {
                    $insert->close();
                    unlink($destination);
                    $error = "Could not save restored file information.";
                }

            } else {
                $error = "Could not restore the backup file.";
            }
        }
    }
}

$stmt = $conn->prepare(
    "SELECT b.id, b.backup_name, b.backup_date,
            f.original_name
     FROM backups b
     INNER JOIN files f ON b.file_id = f.id
     WHERE f.user_id = ?
     ORDER BY b.backup_date DESC"
);

$stmt->bind_param("i", $userId);
$stmt->execute();
$backups = $stmt->get_result();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Restore Backup</title>
<style>
body {
    margin: 0;
    padding: 30px;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}
.container {
    max-width: 900px;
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
.backup {
    padding: 18px;
    margin: 12px 0;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}
button {
    padding: 10px 16px;
    border: 0;
    border-radius: 6px;
    background: #15803d;
    color: white;
    cursor: pointer;
}
.success { color: #15803d; }
.error { color: #dc2626; }
.empty { color: #64748b; padding: 20px; }
@media(max-width:600px) {
    body { padding: 12px; }
    .container { padding: 16px; }
    .backup {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>
</head>
<body>
<div class="container">

<a class="back" href="../index.php">← Back to Dashboard</a>

<h1>Restore Backup</h1>
<p>Select a backup to restore as a new file.</p>

<?php if ($message): ?>
    <p class="success"><?= e($message) ?></p>
<?php endif; ?>

<?php if ($error): ?>
    <p class="error"><?= e($error) ?></p>
<?php endif; ?>

<?php if ($backups->num_rows > 0): ?>

    <?php while ($backup = $backups->fetch_assoc()): ?>
    <div class="backup">
        <div>
            <strong><?= e($backup["original_name"]) ?></strong><br>
            <small>Backup date: <?= e($backup["backup_date"]) ?></small>
        </div>

        <form method="POST"
              onsubmit="return confirm('Restore this backup as a new file?');">
            <input type="hidden" name="backup_id"
                   value="<?= (int)$backup["id"] ?>">
            <button type="submit">Restore</button>
        </form>
    </div>
    <?php endwhile; ?>

<?php else: ?>
    <p class="empty">No backups are available to restore.</p>
<?php endif; ?>

</div>
</body>
</html>
<?php
$stmt->close();
?>
