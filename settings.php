<?php
require "conn.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$saved = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $newTheme = $_POST["theme"] ?? "light";
    $newLang  = $_POST["lang"] ?? "rw";

    if (in_array($newTheme, ["light", "dark"])) {
        setcookie("theme", $newTheme, time() + (86400 * 365), "/"); // 1 mwaka
        $currentTheme = $newTheme;
    }
    if (in_array($newLang, ["rw", "en"])) {
        setcookie("lang", $newLang, time() + (86400 * 365), "/");
        $currentLang = $newLang;
    }

    $saved = true;
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLang) ?>">
<head>
<meta charset="UTF-8">
<title><?= t("settings_title") ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body class="<?= $currentTheme === "dark" ? "dark-theme" : "" ?>">

<div class="friends-container">
    <div class="chat-header">
        <h2><i class="bi bi-arrow-left"></i> <a href="friends.php" class="back-link"><?= t("chat_back") ?></a> | <i class="bi bi-gear-fill"></i> <?= t("settings_title") ?></h2>
        <div>
            <?= t("you_are") ?>: <strong><?= htmlspecialchars($_SESSION["username"]) ?></strong>
            | <a href="logout.php"><i class="bi bi-box-arrow-right"></i> <?= t("logout") ?></a>
        </div>
    </div>

    <div class="friends-body">

        <?php if ($saved): ?>
            <p class="success"><?= t("settings_saved") ?></p>
        <?php endif; ?>

        <?php
        $myId = $_SESSION["user_id"];
        $stmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = ?");
        $stmt->execute([$myId]);
        $myPic = $stmt->fetchColumn();
        ?>
        <div class="friends-section avatar-section">
            <h3><i class="bi bi-camera"></i> <?= t("profile_picture") ?></h3>
            <div class="avatar-preview">
                <?= avatarHtml($myPic, 80) ?>
            </div>
            <form id="avatarForm" enctype="multipart/form-data">
                <input type="file" name="avatar" id="avatarInput" accept="image/*">
                <button type="submit" class="btn-save"><i class="bi bi-upload"></i> <?= t("upload_picture") ?></button>
            </form>
            <p id="avatarMsg" class="muted"></p>
        </div>

        <form method="POST">
            <div class="friends-section">
                <h3><i class="bi bi-palette"></i> <?= t("theme_label") ?></h3>
                <label class="radio-row">
                    <input type="radio" name="theme" value="light" <?= $currentTheme === "light" ? "checked" : "" ?>>
                    <i class="bi bi-sun"></i> <?= t("light_theme") ?>
                </label>
                <label class="radio-row">
                    <input type="radio" name="theme" value="dark" <?= $currentTheme === "dark" ? "checked" : "" ?>>
                    <i class="bi bi-moon-stars"></i> <?= t("dark_theme") ?>
                </label>
            </div>

            <div class="friends-section">
                <h3><i class="bi bi-translate"></i> <?= t("language_label") ?></h3>
                <label class="radio-row">
                    <input type="radio" name="lang" value="rw" <?= $currentLang === "rw" ? "checked" : "" ?>>
                    Kinyarwanda
                </label>
                <label class="radio-row">
                    <input type="radio" name="lang" value="en" <?= $currentLang === "en" ? "checked" : "" ?>>
                    English
                </label>
            </div>

            <button type="submit" class="btn-save"><i class="bi bi-check-lg"></i> <?= t("save_settings") ?></button>
        </form>

    </div>
</div>

<script>
document.getElementById("avatarForm").addEventListener("submit", async function(e) {
    e.preventDefault();
    const fileInput = document.getElementById("avatarInput");
    const msgEl = document.getElementById("avatarMsg");

    if (!fileInput.files.length) {
        msgEl.textContent = "";
        return;
    }

    const formData = new FormData();
    formData.append("avatar", fileInput.files[0]);

    msgEl.textContent = "...";

    try {
        const res = await fetch("upload_avatar.php", { method: "POST", body: formData });
        const data = await res.json();

        if (data.status === "ok") {
            document.querySelector(".avatar-preview").innerHTML =
                `<img src="${data.path}?t=${Date.now()}" class="avatar-img" style="width:80px;height:80px;">`;
            msgEl.textContent = "";
        } else {
            msgEl.textContent = data.message || "Error";
        }
    } catch (err) {
        msgEl.textContent = err.message;
    }
});
</script>

</body>
</html>