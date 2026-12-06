<?php
require "conn.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $email    = trim($_POST["email"]);
    $password = $_POST["password"];

    if ($username === "" || $email === "" || $password === "") {
        $error = "Uzuza imyanya yose.";
    } else {
        // Reba niba username cyangwa email bisanzwe bikoreshwa
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);

        if ($stmt->rowCount() > 0) {
            $error = "Username cyangwa email byarakoreshejwe n'undi muntu.";
        } else {
            // Password ihindurwa (hash) mbere yo kubika muri DB - ntitwigera dubika password nyayo
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$username, $email, $hashedPassword]);

            $success = "Konti yawe yaremwe neza! Ujye kuri login winjire.";
              
        }
    }
}
?>
<!DOCTYPE html>
<html lang="rw">
<head>
<meta charset="UTF-8">
<title>Kwiyandikisha</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-box">
    <h2>Kwiyandikisha</h2>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p class="success"><?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Iyandikishe</button>
    </form>

    <p>Usanzwe ufite konti? <a href="login.php">Injira hano</a></p>
</div>
</body>
</html>