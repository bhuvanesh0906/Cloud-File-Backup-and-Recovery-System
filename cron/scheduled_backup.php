
<?php

// Allow execution only through PHP command line
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Access denied.");
}

require_once __DIR__ . "/../config/database.php";

date_default_timezone_set("Asia/Kolkata");

$backupFolder = __DIR__ . "/../backups/";

if (!is_dir($backupFolder)) {
    if (!mkdir($backupFolder, 0755, true)) {
        exit("Unable to create backup folder.");
    }
}

$today = date("Y-m-d");

$successCount = 0;
$skippedCount = 0;
$errorCount = 0;

// Get all uploaded files
$sql = "SELECT file_id, user_id, stored_name, original_name
        FROM files";

$result = $conn->query($sql);

if (!$result) {
    exit("Database query failed: " . $conn->error);
}

while ($file = $result->fetch_assoc()) {

    $sourcePath = __DIR__ . "/../uploads/" . basename($file["stored_name"]);

    if (!is_file($sourcePath)) {
        $errorCount++;
        continue;
    }

    // Check whether today's backup already exists
    $check = $conn->prepare(
        "SELECT backup_id FROM backups
         WHERE file_id = ? AND DATE(created_at) = ?
         LIMIT 1"
    );

    if (!$check) {
        $errorCount++;
        continue;
    }

    $check->bind_param("is", $file["file_id"], $today);
    $check->execute();

    $existing = $check->get_result();

    if ($existing->num_rows > 0) {
        $skippedCount++;
        $check->close();
        continue;
    }

    $check->close();

    // Generate a unique backup filename
    $backupName = uniqid("backup_", true) . ".bak";

    $destinationPath = $backupFolder . $backupName;

    // Copy original file to backup folder
    if (!copy($sourcePath, $destinationPath)) {
        $errorCount++;
        continue;
    }

    $relativePath = "backups/" . $backupName;

    // Save backup details in database
    $insert = $conn->prepare(
        "INSERT INTO backups
         (file_id, backup_name, backup_path, created_at)
         VALUES (?, ?, ?, NOW())"
    );

    if (!$insert) {
        unlink($destinationPath);
        $errorCount++;
        continue;
    }

    $insert->bind_param(
        "iss",
        $file["file_id"],
        $backupName,
        $relativePath
    );

    if ($insert->execute()) {
        $successCount++;
    } else {
        unlink($destinationPath);
        $errorCount++;
    }

    $insert->close();
}

$result->free();

echo "Automatic backup completed successfully.\n";
echo "New backups created: " . $successCount . "\n";
echo "Already backed up today: " . $skippedCount . "\n";
echo "Errors: " . $errorCount . "\n";

$conn->close();

?>
