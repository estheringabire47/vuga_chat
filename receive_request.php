<?php
require "conn.php";
header("Content-Type: application/json");

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Ntabwo wemerewe"]);
    exit;
}

$myId = $_SESSION["user_id"];
$requestId = $_POST["request_id"] ?? null;
$action = $_POST["action"] ?? null; // 'accept' cyangwa 'reject'

if (!$requestId || !in_array($action, ["accept", "reject"])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Amakuru ntayuzuye"]);
    exit;
}

if ($action === "accept") {
    // Uwabusabwe (user_two) niwe wenyine ushobora kwemeza
    $stmt = $pdo->prepare("UPDATE friends SET status = 'accepted' WHERE id = ? AND user_two = ? AND status = 'pending'");
    $stmt->execute([$requestId, $myId]);
} else {
    // Kwanga cyangwa gukuraho: byemewe kuri user_one (uwohereje) cyangwa user_two (uwabusabwe)
    $stmt = $pdo->prepare("DELETE FROM friends WHERE id = ? AND (user_one = ? OR user_two = ?)");
    $stmt->execute([$requestId, $myId, $myId]);
}

if ($stmt->rowCount() > 0) {
    echo json_encode(["status" => "ok"]);
} else {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Ntibyakunze"]);
}
?>