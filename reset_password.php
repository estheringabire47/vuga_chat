<?php
require "conn.php";

$token = $_GET["token"] ?? $_POST["token"] ?? null;
$error = "";
$success = false;

if (!$token) {
    die(t("invalid_reset_link"));
}

$stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die(t("invalid_reset_link"));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $password = $_POST["password"] ?? "";
    $confirm  = $_POST["password_confirm"] ?? "";

    if ($password === "" || strlen($password) < 4) {
        $error = t("password_too_short");
    } elseif ($password !== $confirm) {
        $error = t("passwords_not_match");
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
        $stmt->execute([$hashed, $user["id"]]);
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLang) ?>">
<head>
<meta charset="UTF-8">
<title><?= t("reset_password_title") ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body class="<?= $currentTheme === "dark" ? "dark-theme" : "" ?>">
<div class="auth-box">
    <h2><i class="bi bi-shield-lock"></i> <?= t("reset_password_title") ?></h2>

    <?php if ($success): ?>
        <p class="success"><?= t("password_reset_success") ?></p>
        <p><a href="login.php"><?= t("login_button") ?></a></p>
    <?php else: ?>
        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            <input type="password" name="password" placeholder="<?= t("new_password") ?>" required>
            <input type="password" name="password_confirm" placeholder="<?= t("confirm_password") ?>" required>
            <button type="submit"><i class="bi bi-check-lg"></i> <?= t("reset_password_title") ?></button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>