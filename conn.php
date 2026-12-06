<?php
// ================================================
// CONFIG.PHP - Guhuza na database
// Hindura amakuru yawe ya database hano
// ================================================




$host = "sql309.infinityfree.com";
$user = "if0_43568618";
$password = "PUT_YOUR_NEW_DATABASE_PASSWORD_HERE";
$database = "if0_43568618_simple_chat";
$port = 3306;

$conn = new mysqli(
    $host,
    $user,
    $password,
    $database,
    $port
);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Set character encoding
$conn->set_charset("utf8mb4");

?>



$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Database connection failed");
}
?>


try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass);
    // Reka PDO iduhe amakosa igihe hari ikitagenda neza
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ntibyakunze guhuza na database: " . $e->getMessage());
}

// Session igomba gutangira kuri buri page ikoresha login
session_start();

// Sisitemu y'ururimi n'insanganyamatsiko (theme)
require __DIR__ . "/lang.php";
require __DIR__ . "/helpers.php";

// Kuvugurura igihe umukoresha yakoze ikintu cya nyuma (online/offline status)
// (muri try-catch kugira ngo niba kolone last_active idahari, urubuga rutahagarara)
if (isset($_SESSION["user_id"])) {
    try {
        $stmt = $pdo->prepare("UPDATE users SET last_active = NOW() WHERE id = ?");
        $stmt->execute([$_SESSION["user_id"]]);
    } catch (PDOException $e) {
        // Ntacyo dukora - online/offline ntizakora ariko urubuga rukomeza gukora neza
    }
}
?>