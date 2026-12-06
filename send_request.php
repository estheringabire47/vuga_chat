<?php
require "conn.php";
header("Content-Type: application/json");

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Ntabwo wemerewe"]);
    exit;
}

$myId = $_SESSION["user_id"];
$friendId = $_POST["friend_id"] ?? null;

if (!$friendId || $friendId == $myId) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Ntibishoboka"]);
    exit;
}

// Reba niba hasanzwe hari ubusabe cyangwa ubucuti hagati yabo (mu buryo ubwo aribwo bwose)
$stmt = $pdo->prepare("
    SELECT id FROM friends
    WHERE (user_one = ? AND user_two = ?) OR (user_one = ? AND user_two = ?)
");
$stmt->execute([$myId, $friendId, $friendId, $myId]);

if ($stmt->rowCount() > 0) {
    echo json_encode(["status" => "error", "message" => "Ubusabe cyangwa ubucuti busanzweho"]);
    exit;
}

$stmt = $pdo->prepare("INSERT INTO friends (user_one, user_two, status) VALUES (?, ?, 'pending')");
$stmt->execute([$myId, $friendId]);

echo json_encode(["status" => "ok"]);
?>