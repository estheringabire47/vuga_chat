<?php
require "conn.php";

$message = "";
$resetLink = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"]);

    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Kurema token idasanzwe (32 bytes = 64 hex characters)
        $token = bin2hex(random_bytes(32));
        $expires = date("Y-m-d H:i:s", time() + 3600); // 1 isaha

        $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
        $stmt->execute([$token, $expires, $user["id"]]);

        $resetLink = "http://" . $_SERVER["HTTP_HOST"] . dirname($_SERVER["PHP_SELF"]) . "/reset_password.php?token=" . $token;

        // Kugerageza kohereza email (bikenera mail server yagenwe kuri XAMPP)
        $subject = "Guhindura password - " . t("app_name");
        $body = "Kanda kuri iyi link kugira ngo uhindure password yawe: " . $resetLink . "\n\nIyi link izarangira mu isaha imwe.";
        @mail($email, $subject, $body);

        $message = "success";
    } else {
        $message = "notfound";
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLang) ?>">
<head>
<meta charset="UTF-8">
<title><?= t("forgot_password_title") ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body class="<?= $currentTheme === "dark" ? "dark-theme" : "" ?>">
<div class="auth-box">
    <h2><i class="bi bi-key"></i> <?= t("forgot_password_title") ?></h2>

    <?php if ($message === "success"): ?>
        <p class="success"><?= t("reset_email_sent") ?></p>
        <!-- NIBA MAIL SERVER IDATEGUWE (nka localhost/XAMPP), koresha iyi link ako kanya: -->
        <p class="muted" style="word-break:break-all;">
            <?= t("dev_reset_link") ?>: <a href="<?= htmlspecialchars($resetLink) ?>"><?= htmlspecialchars($resetLink) ?></a>
        </p>
    <?php elseif ($message === "notfound"): ?>
        <p class="error"><?= t("email_not_found") ?></p>
    <?php endif; ?>

    <?php if ($message !== "success"): ?>
    <form method="POST">
        <input type="email" name="email" placeholder="<?= t("register_email_placeholder") ?>" required>
        <button type="submit"><i class="bi bi-send"></i> <?= t("send_reset_link") ?></button>
    </form>
    <?php endif; ?>

    <p><a href="login.php"><i class="bi bi-arrow-left"></i> <?= t("login_button") ?></a></p>
</div>
</body>
</html>