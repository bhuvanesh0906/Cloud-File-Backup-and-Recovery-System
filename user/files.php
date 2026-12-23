
<?php
session_start();

require_once "../config/database.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$userId = (int) $_SESSION["user_id"];

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

function formatSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . " GB";
    }

    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . " MB";
    }

    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . " KB";
    }

    return $bytes . " Bytes";
}

// Get user's files
$stmt = $conn->prepare(
    "SELECT id, original_name, file_size, uploaded_at
     FROM files
     WHERE user_id = ?
     ORDER BY uploaded_at DESC"
);

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();

$totalFiles = $result->num_rows;

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>My Files | Cloud Backup System</title>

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

header {
    background: #172554;
    color: white;
    padding: 22px 35px;
}

header h2 {
    font-size: 22px;
}

.container {
    max-width: 1200px;
    margin: auto;
    padding: 35px;
}

.back {
    display: inline-block;
    margin-bottom: 25px;
    color: #2563eb;
    text-decoration: none;
    font-weight: bold;
}

.top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    margin-bottom: 25px;
}

.top h1 {
    font-size: 30px;
    margin-bottom: 8px;
}

.top p {
    color: #64748b;
}

.upload-btn {
    background: #2563eb;
    color: white;
    padding: 13px 20px;
    border-radius: 8px;
    text-decoration: none;
}

.summary {
    background: white;
    padding: 22px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
}

.summary h3 {
    color: #64748b;
    font-size: 14px;
}

.summary p {
    font-size: 27px;
    font-weight: bold;
    color: #2563eb;
    margin-top: 10px;
}

.table-container {
    background: white;
    border-radius: 12px;
    padding: 20px;
    overflow-x: auto;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th {
    background: #eaf0fb;
    color: #172554;
    padding: 16px;
    text-align: left;
}

td {
    padding: 16px;
    border-bottom: 1px solid #e2e8f0;
}

tr:hover {
    background: #f8fafc;
}

.download-btn {
    background: #2563eb;
    color: white;
    padding: 9px 13px;
    border-radius: 6px;
    text-decoration: none;
    display: inline-block;
    margin-right: 5px;
}

.delete-btn {
    background: #ef4444;
    color: white;
    padding: 9px 13px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

.empty {
    text-align: center;
    padding: 55px 20px;
    background: white;
    border-radius: 12px;
}

.empty h3 {
    margin-bottom: 10px;
}

.empty a {
    display: inline-block;
    margin-top: 20px;
}

.success {
    background: #dcfce7;
    color: #166534;
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 20px;
}

@media(max-width: 600px) {

    .container {
        padding: 18px;
    }

    header {
        padding: 18px;
    }

    .top h1 {
        font-size: 24px;
    }

}

</style>

</head>

<body>

<header>
    <h2>☁ Cloud Backup System</h2>
</header>

<div class="container">

<a href="../index.php" class="back">
    ← Back to Dashboard
</a>

<div class="top">

    <div>
        <h1>My Files</h1>
        <p>Manage your uploaded files securely.</p>
    </div>

    <a href="upload.php" class="upload-btn">
        + Upload New File
    </a>

</div>

<?php if (isset($_GET["deleted"])): ?>

<div class="success">
    File deleted successfully!
</div>

<?php endif; ?>

<div class="summary">

    <h3>Total Uploaded Files</h3>

    <p><?php echo $totalFiles; ?></p>

</div>

<?php if ($totalFiles > 0): ?>

<div class="table-container">

<table>

<thead>

<tr>
    <th>File Name</th>
    <th>File Size</th>
    <th>Upload Date</th>
    <th>Actions</th>
</tr>

</thead>

<tbody>

<?php while ($file = $result->fetch_assoc()): ?>

<tr>

    <td>
        📄 <?php echo e($file["original_name"]); ?>
    </td>

    <td>
        <?php echo formatSize($file["file_size"]); ?>
    </td>

    <td>
        <?php echo e($file["uploaded_at"]); ?>
    </td>

    <td>

        <a class="download-btn"
           href="download.php?id=<?php echo (int)$file["id"]; ?>">
           Download
        </a>

        <form method="POST"
              action="delete.php"
              style="display:inline;"
              onsubmit="return confirm('Are you sure you want to delete this file?');">

            <input type="hidden"
                   name="id"
                   value="<?php echo (int)$file["id"]; ?>">

            <input type="hidden"
                   name="csrf_token"
                   value="<?php echo e($_SESSION["csrf_token"]); ?>">

            <button type="submit" class="delete-btn">
                Delete
            </button>

        </form>

    </td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

</div>

<?php else: ?>

<div class="empty">

    <h3>📂 No Files Found</h3>

    <p>You haven't uploaded any files yet.</p>

    <a href="upload.php" class="upload-btn">
        Upload Your First File
    </a>

</div>

<?php endif; ?>

</div>

</body>

</html>

<?php
$stmt->close();
?>

