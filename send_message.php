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
$receiverId = $_POST["receiver_id"] ?? null;
$message = trim($_POST["message"] ?? "");
$type = $_POST["type"] ?? "text"; // text, image, audio

if (!$receiverId) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing data"]);
    exit;
}

// Kwemeza ko ari incuti
$stmt = $pdo->prepare("
    SELECT id FROM friends
    WHERE status = 'accepted'
    AND ((user_one = ? AND user_two = ?) OR (user_one = ? AND user_two = ?))
");
$stmt->execute([$myId, $receiverId, $receiverId, $myId]);

if ($stmt->rowCount() === 0) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Not friends"]);
    exit;
}

$filePath = null;

if ($type === "image" || $type === "audio") {
    if (!isset($_FILES["file"]) || $_FILES["file"]["error"] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Ntabwo dosiye yoherejwe neza."]);
        exit;
    }

    $file = $_FILES["file"];

    $allowedImage = ["image/jpeg" => "jpg", "image/png" => "png", "image/gif" => "gif", "image/webp" => "webp"];
    $allowedAudio = [
        "audio/webm" => "webm",
        "video/webm" => "webm", // Chrome irimwe yohereza ijwi nka video/webm
        "audio/ogg" => "ogg",
        "audio/mpeg" => "mp3",
        "audio/mp4" => "m4a",
        "audio/wav" => "wav",
        "application/octet-stream" => "webm", // fallback niba finfo idashoboye kumenya ubwoko neza
    ];
    $allowed = $type === "image" ? $allowedImage : $allowedAudio;

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = $finfo ? finfo_file($finfo, $file["tmp_name"]) : false;
    if ($finfo) finfo_close($finfo);

    // Niba finfo itashoboye kumenya ubwoko (extension idakora kuri iyi PHP), koresha ubwoko browser yatanze
    if (!$mimeType || $mimeType === "application/octet-stream") {
        $mimeType = $file["type"] ?: $mimeType;
    }

    if (!isset($allowed[$mimeType])) {
        // Niba tutabashije kumenya neza, ariko turi mu majwi, twemere uko byanze bikunze (finfo ntabwo yizerwa neza kuri XAMPP imwe imwe)
        if ($type === "audio") {
            $ext = "webm";
        } else {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Ubwoko bwa dosiye ntibwemewe ($mimeType)."]);
            exit;
        }
    } else {
        $ext = $allowed[$mimeType];
    }

    if ($file["size"] > 8 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Dosiye ni nini cyane (max 8MB)."]);
        exit;
    }

    $ext = $ext ?? "webm";
    $filename = $type . "_" . $myId . "_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
    $uploadDir = __DIR__ . "/uploads/chat_media/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $uploadPath = $uploadDir . $filename;

    if (!move_uploaded_file($file["tmp_name"], $uploadPath)) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Ntibyakunze kubika dosiye."]);
        exit;
    }

    $filePath = "uploads/chat_media/" . $filename;
} else {
    if ($message === "") {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Missing message"]);
        exit;
    }
}

$stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, message_type, file_path) VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$myId, $receiverId, $message !== "" ? $message : null, $type, $filePath]);

echo json_encode(["status" => "ok"]);
?>