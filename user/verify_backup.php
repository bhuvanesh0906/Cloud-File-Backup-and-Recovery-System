
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];
$resultMessage = "";
$resultType = "";
$originalHash = "";
$backupHash = "";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $backupId = (int)($_POST["backup_id"] ?? 0);

    // Get backup belonging to the logged-in user
    $stmt = $conn->prepare(
        "SELECT
            b.id,
            b.backup_name,
            b.backup_path,
            f.original_name,
            f.stored_name
         FROM backups b
         INNER JOIN files f ON b.file_id = f.id
         WHERE b.id = ? AND f.user_id = ?"
    );

    $stmt->bind_param("ii", $backupId, $userId);
    $stmt->execute();

    $backup = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$backup) {

        $resultMessage = "Backup record not found.";
        $resultType = "error";

    } else {

        // Locate original file
        $uploadDir = realpath(__DIR__ . "/../uploads");
        $originalPath = realpath(
            __DIR__ . "/../uploads/" . $backup["stored_name"]
        );

        // Locate backup file
        $backupBase = realpath(__DIR__ . "/../backups");

        $backupPath = realpath(
            __DIR__ . "/../" . $backup["backup_path"]
        );

        $originalValid = (
            $uploadDir &&
            $originalPath &&
            strpos(
                $originalPath,
                $uploadDir . DIRECTORY_SEPARATOR
            ) === 0 &&
            is_file($originalPath)
        );

        $backupValid = (
            $backupBase &&
            $backupPath &&
            strpos(
                $backupPath,
                $backupBase . DIRECTORY_SEPARATOR
            ) === 0 &&
            is_file($backupPath)
        );

        if (!$originalValid) {

            $resultMessage = "Original file is missing.";
            $resultType = "error";

        } elseif (!$backupValid) {

            $resultMessage = "Backup file is missing.";
            $resultType = "error";

        } else {

            // Calculate SHA-256 hashes
            $originalHash = hash_file("sha256", $originalPath);
            $backupHash = hash_file("sha256", $backupPath);

            if ($originalHash === false || $backupHash === false) {

                $resultMessage = "Could not calculate file hashes.";
                $resultType = "error";

            } elseif (hash_equals($originalHash, $backupHash)) {

                $resultMessage = "SUCCESS: Backup integrity verified. Both files are identical.";
                $resultType = "success";

            } else {

                $resultMessage = "WARNING: Backup integrity check failed. The files are different.";
                $resultType = "error";
            }
        }
    }
}

// Get available backups belonging to this user
$stmt = $conn->prepare(
    "SELECT
        b.id,
        b.backup_name,
        b.backup_date,
        f.original_name
     FROM backups b
     INNER JOIN files f ON b.file_id = f.id
     WHERE f.user_id = ?
     ORDER BY b.backup_date DESC"
);

$stmt->bind_param("i", $userId);
$stmt->execute();

$backups = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Backup Integrity Verification</title>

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
    max-width: 950px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.06);
}

.back {
    color: #2563eb;
    text-decoration: none;
}

h1 {
    margin-top: 25px;
}

.description {
    color: #64748b;
    line-height: 1.6;
}

.backup {
    border: 1px solid #e2e8f0;
    padding: 18px;
    margin-top: 15px;
    border-radius: 8px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

button {
    background: #2563eb;
    color: white;
    border: none;
    padding: 11px 16px;
    border-radius: 6px;
    cursor: pointer;
}

button:hover {
    background: #1d4ed8;
}

.success {
    background: #dcfce7;
    color: #166534;
    padding: 15px;
    border-radius: 8px;
    margin-top: 20px;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 15px;
    border-radius: 8px;
    margin-top: 20px;
}

.hash-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    padding: 15px;
    margin-top: 15px;
    border-radius: 8px;
    overflow-wrap: anywhere;
}

.hash-box p {
    line-height: 1.6;
}

.empty {
    padding: 20px;
    color: #64748b;
}

@media(max-width:600px) {
    body {
        padding: 12px;
    }

    .backup {
        flex-direction: column;
        align-items: flex-start;
    }
}

</style>

</head>

<body>

<div class="container">

<a href="../index.php" class="back">
← Back to Dashboard
</a>

<h1>Backup Integrity Verification</h1>

<p class="description">
Verify whether your original uploaded file and its backup
are identical using the SHA-256 hashing algorithm.
</p>

<?php if ($resultMessage): ?>

    <div class="<?= e($resultType) ?>">
        <strong><?= e($resultMessage) ?></strong>
    </div>

    <?php if ($originalHash && $backupHash): ?>

        <div class="hash-box">

            <p>
                <strong>Original File SHA-256:</strong><br>
                <?= e($originalHash) ?>
            </p>

            <p>
                <strong>Backup File SHA-256:</strong><br>
                <?= e($backupHash) ?>
            </p>

        </div>

    <?php endif; ?>

<?php endif; ?>


<h2>Available Backups</h2>

<?php if ($backups->num_rows > 0): ?>

    <?php while ($backup = $backups->fetch_assoc()): ?>

        <div class="backup">

            <div>

                <strong>
                    <?= e($backup["original_name"]) ?>
                </strong>

                <br>

                <small>
                    Backup date:
                    <?= e($backup["backup_date"]) ?>
                </small>

            </div>

            <form method="POST">

                <input
                    type="hidden"
                    name="backup_id"
                    value="<?= (int)$backup["id"] ?>"
                >

                <button type="submit">
                    Verify Backup
                </button>

            </form>

        </div>

    <?php endwhile; ?>

<?php else: ?>

    <p class="empty">
        No backup records available.
        Create a backup first.
    </p>

<?php endif; ?>

</div>

</body>
</html>

<?php
$stmt->close();
?>
