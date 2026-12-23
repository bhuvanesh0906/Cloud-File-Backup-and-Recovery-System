
<?php
session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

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

$totalStorage = 0;

$files = [];

while ($file = $result->fetch_assoc()) {
    $totalStorage += (int)$file["file_size"];
    $files[] = $file;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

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

.header {
    background: linear-gradient(135deg, #172554, #2563eb);
    color: white;
    padding: 25px 40px;
}

.header h2 {
    font-size: 25px;
    margin-bottom: 6px;
}

.header p {
    color: #dbeafe;
    font-size: 14px;
}

.container {
    max-width: 1250px;
    margin: auto;
    padding: 35px;
}

.back {
    display: inline-block;
    margin-bottom: 25px;
    color: #2563eb;
    text-decoration: none;
    font-weight: bold;
    font-size: 14px;
}

.back:hover {
    text-decoration: underline;
}

.top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    margin-bottom: 30px;
}

.top h1 {
    font-size: 30px;
    color: #172554;
    margin-bottom: 8px;
}

.top p {
    color: #64748b;
    font-size: 14px;
}

.upload-btn {
    background: #2563eb;
    color: white;
    padding: 13px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 14px;
    font-weight: bold;
    transition: 0.2s;
}

.upload-btn:hover {
    background: #1d4ed8;
}

.stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 22px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 13px;
    box-shadow: 0 4px 15px rgba(15,23,42,0.05);
    border-left: 5px solid #2563eb;
}

.stat-card h3 {
    color: #64748b;
    font-size: 14px;
    margin-bottom: 12px;
}

.stat-card p {
    font-size: 28px;
    font-weight: bold;
    color: #172554;
}

.table-card {
    background: white;
    border-radius: 14px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(15,23,42,0.05);
}

.table-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
    gap: 10px;
    flex-wrap: wrap;
}

.table-heading h2 {
    color: #172554;
    font-size: 20px;
}

.table-heading span {
    color: #64748b;
    font-size: 13px;
}

.table-container {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th {
    background: #eff6ff;
    color: #172554;
    padding: 17px;
    text-align: left;
    font-size: 13px;
}

td {
    padding: 17px;
    border-bottom: 1px solid #e2e8f0;
    font-size: 14px;
}

tbody tr:hover {
    background: #f8fafc;
}

.file-name {
    font-weight: bold;
    color: #334155;
}

.download-btn {
    background: #2563eb;
    color: white;
    padding: 9px 13px;
    border-radius: 6px;
    text-decoration: none;
    display: inline-block;
    margin-right: 5px;
    font-size: 12px;
    font-weight: bold;
}

.download-btn:hover {
    background: #1d4ed8;
}

.delete-btn {
    background: #ef4444;
    color: white;
    padding: 9px 13px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12px;
    font-weight: bold;
}

.delete-btn:hover {
    background: #dc2626;
}

.success {
    background: #dcfce7;
    color: #166534;
    padding: 15px;
    border-radius: 9px;
    margin-bottom: 22px;
    font-size: 14px;
}

.empty {
    text-align: center;
    padding: 65px 20px;
    background: white;
    border-radius: 14px;
    box-shadow: 0 4px 15px rgba(15,23,42,0.05);
}

.empty-icon {
    font-size: 55px;
    margin-bottom: 20px;
}

.empty h3 {
    color: #172554;
    margin-bottom: 10px;
    font-size: 21px;
}

.empty p {
    color: #64748b;
    font-size: 14px;
}

.empty a {
    display: inline-block;
    margin-top: 25px;
}

.footer {
    text-align: center;
    color: #94a3b8;
    font-size: 12px;
    margin-top: 35px;
}

@media(max-width: 700px) {

    .container {
        padding: 20px;
    }

    .header {
        padding: 22px;
    }

    .top h1 {
        font-size: 25px;
    }

    .stats {
        grid-template-columns: 1fr;
    }

    .table-card {
        padding: 17px;
    }
}

</style>

</head>

<body>

<div class="header">

    <h2>☁ Cloud File Backup System</h2>

    <p>Secure File Management</p>

</div>

<div class="container">

    <a href="../index.php" class="back">
        ← Back to Dashboard
    </a>

    <div class="top">

        <div>
            <h1>My Files</h1>

            <p>
                View, download and manage your uploaded files.
            </p>
        </div>

        <a href="upload.php" class="upload-btn">
            + Upload New File
        </a>

    </div>

    <?php if (isset($_GET["deleted"]) && $_GET["deleted"] === "1"): ?>

        <div class="success">
            ✓ File deleted successfully!
        </div>

    <?php endif; ?>

    <div class="stats">

        <div class="stat-card">

            <h3>Total Uploaded Files</h3>

            <p><?php echo $totalFiles; ?></p>

        </div>

        <div class="stat-card">

            <h3>Total Storage Used</h3>

            <p><?php echo e(formatSize($totalStorage)); ?></p>

        </div>

    </div>

    <?php if ($totalFiles > 0): ?>

        <div class="table-card">

            <div class="table-heading">

                <h2>Uploaded Files</h2>

                <span>
                    <?php echo $totalFiles; ?> files available
                </span>

            </div>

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

                        <?php foreach ($files as $file): ?>

                            <tr>

                                <td class="file-name">
                                    📄 <?php echo e($file["original_name"]); ?>
                                </td>

                                <td>
                                    <?php echo e(formatSize($file["file_size"])); ?>
                                </td>

                                <td>
                                    <?php echo e($file["uploaded_at"]); ?>
                                </td>

                                <td>

                                    <a
                                        class="download-btn"
                                        href="download.php?id=<?php echo (int)$file["id"]; ?>"
                                    >
                                        Download
                                    </a>

                                    <form
                                        method="POST"
                                        action="delete.php"
                                        style="display:inline;"
                                        onsubmit="return confirm('Are you sure you want to delete this file?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?php echo (int)$file["id"]; ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?php echo e($_SESSION["csrf_token"]); ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="delete-btn"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    <?php else: ?>

        <div class="empty">

            <div class="empty-icon">📂</div>

            <h3>No Files Found</h3>

            <p>
                You haven't uploaded any files yet.
                Upload your first file to get started.
            </p>

            <a href="upload.php" class="upload-btn">
                Upload Your First File
            </a>

        </div>

    <?php endif; ?>

    <div class="footer">
        Cloud File Backup and Recovery System
    </div>

</div>

</body>

</html>

<?php
$stmt->close();
?>
