<?php
require "conn.php";
header("Content-Type: application/json");

try {
    if (!isset($_SESSION["user_id"])) {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Ntabwo wemerewe"]);
        exit;
    }

    $id     = $_POST["id"] ?? null;
    $userId = $_SESSION["user_id"];

    if (!$id) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "id ntiboneste"]);
        exit;
    }

    // UGUKENERWA: umuntu asiba gusa ubutumwa bwe bwite (sender_id = user_id)
    $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ? AND sender_id = ?");
    $stmt->execute([$id, $userId]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(["status" => "ok"]);
    } else {
        http_response_code(403);
        echo json_encode(["status" => "error", "message" => "Ntushobora gusiba ubu butumwa (id=$id, userId=$userId, nta murongo wasibwe)"]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "DEBUG DB error: " . $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "DEBUG error: " . $e->getMessage()]);
}
?>