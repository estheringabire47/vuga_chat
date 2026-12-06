<?php
require "conn.php";

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    exit("Ntabwo wemerewe");
}

$id      = $_POST["id"] ?? null;
$message = trim($_POST["message"] ?? "");
$userId  = $_SESSION["user_id"];

if (!$id || $message === "") {
    http_response_code(400);
    exit(json_encode(["status" => "error", "message" => "Amakuru ntayuzuye"]));
}

// UGUKENERWA: umuntu ahindura gusa ubutumwa bwe bwite (sender_id = user_id)
$stmt = $pdo->prepare("UPDATE messages SET message = ? WHERE id = ? AND sender_id = ?");
$stmt->execute([$message, $id, $userId]);

if ($stmt->rowCount() > 0) {
    echo json_encode(["status" => "ok"]);
} else {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Ntushobora guhindura ubu butumwa"]);
}
?>