<?php
require "conn.php";
header("Content-Type: application/json");
ini_set('display_errors', '0'); // Kwirinda ko PHP warnings zangiza JSON

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$myId = $_SESSION["user_id"];

if (!isset($_FILES["avatar"]) || $_FILES["avatar"]["error"] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Ntabwo hari ifoto yoherejwe neza."]);
    exit;
}

$file = $_FILES["avatar"];

// Kwemeza ubwoko bw'ifoto (nta kindi kintu kitari ifoto kwemerwa - umutekano)
$allowedTypes = ["image/jpeg" => "jpg", "image/png" => "png", "image/gif" => "gif", "image/webp" => "webp"];

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = $finfo ? finfo_file($finfo, $file["tmp_name"]) : false;
if ($finfo) finfo_close($finfo);

// Niba finfo itakoze neza (extension idahari kuri iyi PHP), koresha ubwoko browser yatanze
if (!$mimeType || !isset($allowedTypes[$mimeType])) {
    $mimeType = $file["type"] ?: $mimeType;
}

if (!isset($allowedTypes[$mimeType])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Ubwoko bw'ifoto ntibwemewe. Koresha JPG, PNG, GIF, cyangwa WEBP gusa. ($mimeType)"]);
    exit;
}

// Kwemeza ingano y'ifoto (max 3MB)
if ($file["size"] > 3 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Ifoto ni nini cyane (max 3MB)."]);
    exit;
}

$ext = $allowedTypes[$mimeType];
$filename = "user_" . $myId . "_" . time() . "." . $ext;
$uploadDir = __DIR__ . "/uploads/avatars/";
$uploadPath = $uploadDir . $filename;

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Siba amafoto ya kera y'uyu mukoresha (kugira ngo uploads/ ituzura)
foreach (glob($uploadDir . "user_" . $myId . "_*") as $oldFile) {
    @unlink($oldFile);
}

if (!move_uploaded_file($file["tmp_name"], $uploadPath)) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Ntibyakunze kubika ifoto kuri server."]);
    exit;
}

$stmt = $pdo->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
$stmt->execute(["uploads/avatars/" . $filename, $myId]);

echo json_encode(["status" => "ok", "path" => "uploads/avatars/" . $filename]);
?>