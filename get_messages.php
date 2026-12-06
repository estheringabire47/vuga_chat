<?php
require "conn.php";
header("Content-Type: application/json");

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$myId = $_SESSION["user_id"];
$friendId = $_GET["friend_id"] ?? null;

if (!$friendId) {
    http_response_code(400);
    echo json_encode(["error" => "friend_id missing"]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT id FROM friends
    WHERE status = 'accepted'
    AND ((user_one = ? AND user_two = ?) OR (user_one = ? AND user_two = ?))
");
$stmt->execute([$myId, $friendId, $friendId, $myId]);

if ($stmt->rowCount() === 0) {
    http_response_code(403);
    echo json_encode(["error" => "Not friends"]);
    exit;
}

// Kubara ubutumwa nk'ubusomwe (buri gihe ufunguye chat ukoresheje AJAX polling)
$stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ? AND is_read = 0");
$stmt->execute([$myId, $friendId]);

$stmt = $pdo->prepare("
    SELECT messages.id, messages.sender_id, messages.message,
           messages.message_type, messages.file_path,
           DATE_FORMAT(messages.created_at, '%H:%i') AS created_at,
           users.username
    FROM messages
    JOIN users ON messages.sender_id = users.id
    WHERE (messages.sender_id = ? AND messages.receiver_id = ?)
       OR (messages.sender_id = ? AND messages.receiver_id = ?)
    ORDER BY messages.created_at ASC
");
$stmt->execute([$myId, $friendId, $friendId, $myId]);

// Reba niba incuti iri online (yakoze ikintu mu masegonda 15 ashize)
$friendOnline = false;
try {
    $stmt2 = $pdo->prepare("SELECT (TIMESTAMPDIFF(SECOND, last_active, NOW()) <= 15) AS is_online FROM users WHERE id = ?");
    $stmt2->execute([$friendId]);
    $onlineRow = $stmt2->fetch(PDO::FETCH_ASSOC);
    $friendOnline = $onlineRow ? (bool)$onlineRow["is_online"] : false;
} catch (PDOException $e) {
    // last_active idahari - reka twerekane offline gusa
}

echo json_encode([
    "messages" => $stmt->fetchAll(PDO::FETCH_ASSOC),
    "friend_online" => $friendOnline,
]);
?>