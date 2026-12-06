<?php
// --- DEBUG y'agateganyo ---
error_reporting(E_ALL);
ini_set('display_errors', 1);
// --- Hagarara aha ---

require "conn.php";
header("Content-Type: application/json");

try {
    if (!isset($_SESSION["user_id"])) {
        http_response_code(401);
        echo json_encode(["error" => "Unauthorized"]);
        exit;
    }

    $myId = $_SESSION["user_id"];
    $query = trim($_GET["q"] ?? "");

    if ($query === "") {
        echo json_encode([]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE username LIKE ? AND id != ? LIMIT 15");
    $stmt->execute(["%$query%", $myId]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($users as &$u) {
        $stmt2 = $pdo->prepare("
            SELECT status, user_one FROM friends
            WHERE (user_one = ? AND user_two = ?) OR (user_one = ? AND user_two = ?)
        ");
        $stmt2->execute([$myId, $u["id"], $u["id"], $myId]);
        $rel = $stmt2->fetch(PDO::FETCH_ASSOC);

        if (!$rel) {
            $u["relation"] = "none";
        } elseif ($rel["status"] === "accepted") {
            $u["relation"] = "accepted";
        } elseif ($rel["user_one"] == $myId) {
            $u["relation"] = "pending_sent";
        } else {
            $u["relation"] = "pending_received";
        }
    }

    echo json_encode($users);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "DEBUG DB error: " . $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["error" => "DEBUG error: " . $e->getMessage()]);
}
?>