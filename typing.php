<?php
require "conn.php";
header("Content-Type: application/json");

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(["status" => "error"]);
    exit;
}

$myId = $_SESSION["user_id"];
$receiverId = $_POST["receiver_id"] ?? null;

if (!$receiverId) {
    http_response_code(400);
    echo json_encode(["status" => "error"]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO typing_status (sender_id, receiver_id, updated_at) VALUES (?, ?, NOW())
        ON DUPLICATE KEY UPDATE updated_at = NOW()
    ");
    $stmt->execute([$myId, $receiverId]);
} catch (PDOException $e) {
    // typing_status idahari - ntacyo dukora, ntibihagarika chat
}

echo json_encode(["status" => "ok"]);
?>