<?php
require "conn.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login    = trim($_POST["username"]); // ashobora kuba username cyangwa email
    $password = $_POST["password"];

    // Yemera kwinjira ukoresheje username CYANGWA email
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // password_verify igereranya password winjijemo n'iyabitswe (hashed)
    if ($user && password_verify($password, $user["password"])) {
        $_SESSION["user_id"]  = $user["id"];
        $_SESSION["username"] = $user["username"];
        header("Location: friends.php");
        exit;
    } else {
        $error = "Username/Email cyangwa password sibyo.";
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLang) ?>">
<head>
<meta charset="UTF-8">
<title><?= t("login_title") ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body class="<?= $currentTheme === "dark" ? "dark-theme" : "" ?>">
<div class="auth-box">
    <h2><i class="bi bi-box-arrow-in-right"></i> <?= t("login_title") ?></h2>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="username" placeholder="<?= t("login_username_placeholder") ?>" required>
        <input type="password" name="password" placeholder="<?= t("login_password_placeholder") ?>" required>
        <button type="submit"><i class="bi bi-door-open"></i> <?= t("login_button") ?></button>
    </form>

    <p><a href="forgot_password.php"><?= t("forgot_password_link") ?></a></p>

    <p><?= t("login_no_account") ?> <a href="register.php"><?= t("login_register_link") ?></a></p>
</div>
</body>
</html>