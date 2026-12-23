
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: files.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];
$fileId = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
$token = $_POST["csrf_token"] ?? "";

if (
    !isset($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {
    http_response_code(403);
    exit("Invalid security token.");
}

if (!$fileId || $fileId < 1) {
    exit("Invalid file ID.");
}

$stmt = $conn->prepare(
    "SELECT stored_name FROM files
     WHERE id = ? AND user_id = ?"
);

$stmt->bind_param("ii", $fileId, $userId);
$stmt->execute();

$file = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$file) {
    exit("File not found.");
}

$conn->begin_transaction();

try {
    $stmt = $conn->prepare(
        "DELETE FROM files WHERE id = ? AND user_id = ?"
    );

    $stmt->bind_param("ii", $fileId, $userId);
    $stmt->execute();
    $stmt->close();

    $conn->commit();

    $path = dirname(__DIR__) . "/uploads/"
          . $file["stored_name"];

    if (is_file($path)) {
        unlink($path);
    }

    header("Location: files.php?deleted=1");
    exit;

} catch (Throwable $e) {
    $conn->rollback();
    exit("Could not delete file.");
}
