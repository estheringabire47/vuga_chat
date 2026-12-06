<?php
require "conn.php";
header("Content-Type: application/json");

// config.php isanzwe yavuguruye last_active hejuru, iyi endpoint isubiza gusa "ok"
if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(["status" => "error"]);
    exit;
}

echo json_encode(["status" => "ok"]);
?>