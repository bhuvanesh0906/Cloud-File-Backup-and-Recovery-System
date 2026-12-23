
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

<title>Upload File | Cloud Backup</title>

<style>
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}

.container {
    max-width: 600px;
    margin: 65px auto;
    padding: 30px;
    background: white;
    border-radius: 14px;
    box-shadow: 0 4px 18px rgba(0,0,0,.08);
}

h1 {
    color: #172554;
}

input {
    display: block;
    width: 100%;
    margin: 25px 0;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    box-sizing: border-box;
}

button {
    background: #2563eb;
    color: white;
    padding: 13px 22px;
    border: none;
    border-radius: 7px;
    cursor: pointer;
}

.message {
    background: #dcfce7;
    color: #166534;
    padding: 12px;
    margin: 15px 0;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 12px;
    margin: 15px 0;
}

.back {
    display: inline-block;
    margin-top: 22px;
    color: #2563eb;
    text-decoration: none;
}
</style>
</head>

<body>

<div class="container">

<h1>☁ Upload Your File</h1>

<p>Upload your files to the Cloud Backup System.</p>

<?php if ($message): ?>
<div class="message">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="error">
    <?php echo htmlspecialchars($error); ?>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">

    <label>Select File</label>

    <input type="file" name="file" required>

    <p>Allowed: PDF, JPG, PNG, TXT, DOC and DOCX.</p>
    <p>Maximum file size: 10 MB.</p>

    <button type="submit">Upload File</button>

</form>

<a class="back" href="../index.php">← Back to Dashboard</a>

</div>

</body>
</html>
