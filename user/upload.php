
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!isset($_FILES["file"]) ||
        $_FILES["file"]["error"] !== UPLOAD_ERR_OK) {

        $error = "Please select a valid file.";

    } else {

        $file = $_FILES["file"];
        $maxSize = 10 * 1024 * 1024;

        $allowedTypes = [
            "pdf"  => "application/pdf",
            "jpg"  => "image/jpeg",
            "jpeg" => "image/jpeg",
            "png"  => "image/png",
            "txt"  => "text/plain",
            "doc"  => "application/msword",
            "docx" => "application/vnd.openxmlformats-officedocument.wordprocessingml.document"
        ];

        $extension = strtolower(
            pathinfo($file["name"], PATHINFO_EXTENSION)
        );

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file["tmp_name"]);

        if ($file["size"] > $maxSize) {

            $error = "File size must not exceed 10 MB.";

        } elseif (!isset($allowedTypes[$extension]) ||
                  $allowedTypes[$extension] !== $mimeType) {

            $error = "This file type is not allowed.";

        } else {

            $uploadDir = dirname(__DIR__) . "/uploads/";

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0750, true);
            }

            $storedName = bin2hex(random_bytes(16))
                        . "." . $extension;

            $destination = $uploadDir . $storedName;

            if (move_uploaded_file(
                $file["tmp_name"],
                $destination
            )) {

                $userId = (int) $_SESSION["user_id"];
                $originalName = basename($file["name"]);
                $fileSize = $file["size"];

                $stmt = $conn->prepare(
                    "INSERT INTO files
                    (user_id, original_name, stored_name, file_size)
                    VALUES (?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "issi",
                    $userId,
                    $originalName,
                    $storedName,
                    $fileSize
                );

                if ($stmt->execute()) {
                    $message = "File uploaded successfully!";
                } else {
                    unlink($destination);
                    $error = "Could not save file information.";
                }

                $stmt->close();

            } else {
                $error = "File upload failed.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Upload File | Cloud Backup System</title>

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
    min-height: 100vh;
}

.header {
    background: linear-gradient(135deg, #172554, #2563eb);
    color: white;
    padding: 25px 40px;
}

.header h1 {
    font-size: 25px;
    margin-bottom: 7px;
}

.header p {
    color: #dbeafe;
    font-size: 14px;
}

.main {
    max-width: 950px;
    margin: 45px auto;
    padding: 0 20px;
}

.upload-card {
    background: white;
    padding: 40px;
    border-radius: 16px;
    box-shadow: 0 5px 22px rgba(15, 23, 42, 0.07);
    max-width: 650px;
    margin: auto;
}

.upload-icon {
    width: 75px;
    height: 75px;
    background: #dbeafe;
    color: #2563eb;
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 38px;
    margin-bottom: 22px;
}

.upload-card h2 {
    color: #172554;
    font-size: 25px;
    margin-bottom: 10px;
}

.description {
    color: #64748b;
    font-size: 14px;
    line-height: 1.6;
    margin-bottom: 30px;
}

.file-area {
    background: #f8fafc;
    border: 2px dashed #93c5fd;
    border-radius: 12px;
    padding: 30px 20px;
    text-align: center;
    margin-bottom: 22px;
}

.file-area p {
    color: #475569;
    font-size: 14px;
    margin-bottom: 15px;
}

input[type="file"] {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: white;
    color: #334155;
}

.file-info {
    background: #eff6ff;
    padding: 17px;
    border-radius: 9px;
    margin-bottom: 22px;
}

.file-info h3 {
    color: #1e40af;
    font-size: 14px;
    margin-bottom: 10px;
}

.file-info p {
    color: #475569;
    font-size: 13px;
    line-height: 1.8;
}

button {
    width: 100%;
    padding: 15px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.2s;
}

button:hover {
    background: #1d4ed8;
}

.message {
    background: #dcfce7;
    color: #166534;
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
}

.error {
    background: #fee2e2;
    color: #b91c1c;
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
}

.back {
    display: inline-block;
    margin-top: 25px;
    color: #2563eb;
    text-decoration: none;
    font-weight: bold;
    font-size: 14px;
}

.back:hover {
    text-decoration: underline;
}

.footer {
    text-align: center;
    color: #94a3b8;
    font-size: 12px;
    margin-top: 30px;
}

@media (max-width: 600px) {

    .header {
        padding: 22px;
    }

    .upload-card {
        padding: 25px 20px;
    }

    .main {
        margin-top: 25px;
    }
}

</style>

</head>

<body>

<div class="header">

    <h1>☁ Cloud File Backup System</h1>

    <p>Secure File Upload Management</p>

</div>

<div class="main">

    <div class="upload-card">

        <div class="upload-icon">↑</div>

        <h2>Upload Your File</h2>

        <p class="description">
            Upload your important documents and files
            to your secure cloud backup storage.
        </p>

        <?php if ($message): ?>
            <div class="message">
                ✓ <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="file-area">

                <p>Choose a file from your computer</p>

                <input
                    type="file"
                    name="file"
                    accept=".pdf,.jpg,.jpeg,.png,.txt,.doc,.docx"
                    required
                >

            </div>

            <div class="file-info">

                <h3>Upload Requirements</h3>

                <p>✓ PDF, JPG, JPEG and PNG</p>
                <p>✓ TXT, DOC and DOCX</p>
                <p>✓ Maximum file size: 10 MB</p>
                <p>✓ Files are stored in your account</p>

            </div>

            <button type="submit">
                ↑ Upload File
            </button>

        </form>

        <a class="back" href="../index.php">
            ← Back to Dashboard
        </a>

        <div class="footer">
            Cloud File Backup and Recovery System
        </div>

    </div>

</div>

</body>
</html>
