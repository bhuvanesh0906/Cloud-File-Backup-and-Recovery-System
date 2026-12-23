
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];
$fileId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$fileId || $fileId < 1) {
    http_response_code(400);
    exit("Invalid file ID.");
}

$stmt = $conn->prepare(
    "SELECT original_name, stored_name
     FROM files
     WHERE id = ? AND user_id = ?"
);

$stmt->bind_param("ii", $fileId, $userId);
$stmt->execute();

$result = $stmt->get_result();
$file = $result->fetch_assoc();
$stmt->close();

if (!$file) {
    http_response_code(404);
    exit("File not found.");
}

$baseDir = realpath(dirname(__DIR__) . "/uploads");
$path = $baseDir
    ? $baseDir . DIRECTORY_SEPARATOR . $file["stored_name"]
    : "";

if (!$baseDir || !is_file($path)) {
    http_response_code(404);
    exit("Stored file not found.");
}

$handle = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($handle, $path);
finfo_close($handle);

$downloadName = basename($file["original_name"]);

header("Content-Type: " . $mime);
header("Content-Length: " . filesize($path));
header(
    "Content-Disposition: attachment; filename=\""
    . addcslashes($downloadName, "\"\\") . "\""
);
header("X-Content-Type-Options: nosniff");

readfile($path);
exit;
