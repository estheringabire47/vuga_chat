
<?php
require "conn.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$myId = $_SESSION["user_id"];
$error = "";

// Gukuraho statuses zarangiye igihe (24h zishize) - kubisukura muri database buhoro buhoro
$stmt = $pdo->query("SELECT id, image_path FROM statuses WHERE expires_at <= NOW()");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $old) {
    if ($old["image_path"] && file_exists(__DIR__ . "/" . $old["image_path"])) {
        @unlink(__DIR__ . "/" . $old["image_path"]);
    }
}
$pdo->exec("DELETE FROM statuses WHERE expires_at <= NOW()");

// Gushyiraho Status nshya
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $content = trim($_POST["content"] ?? "");
    $imagePath = null;

    if (isset($_FILES["image"]) && $_FILES["image"]["error"] === UPLOAD_ERR_OK) {
        $file = $_FILES["image"];
        $allowed = ["image/jpeg" => "jpg", "image/png" => "png", "image/gif" => "gif", "image/webp" => "webp"];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file["tmp_name"]);
        finfo_close($finfo);

        if (isset($allowed[$mimeType]) && $file["size"] <= 5 * 1024 * 1024) {
            $ext = $allowed[$mimeType];
            $filename = "status_" . $myId . "_" . time() . "." . $ext;
            $uploadDir = __DIR__ . "/uploads/status/";
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            if (move_uploaded_file($file["tmp_name"], $uploadDir . $filename)) {
                $imagePath = "uploads/status/" . $filename;
            }
        }
    }

    if ($content !== "" || $imagePath) {
        $expiresAt = date("Y-m-d H:i:s", time() + 86400); // amasaha 24
        $stmt = $pdo->prepare("INSERT INTO statuses (user_id, content, image_path, expires_at) VALUES (?, ?, ?, ?)");
        $stmt->execute([$myId, $content !== "" ? $content : null, $imagePath, $expiresAt]);
        header("Location: status.php");
        exit;
    } else {
        $error = "empty";
    }
}

// Gufata statuses z'incuti + iz'umuntu ubwe (zitarangiye)
$stmt = $pdo->prepare("
    SELECT s.id, s.user_id, s.content, s.image_path, s.created_at, s.expires_at,
           u.username, u.profile_picture,
           TIMESTAMPDIFF(HOUR, NOW(), s.expires_at) AS hours_left
    FROM statuses s
    JOIN users u ON u.id = s.user_id
    WHERE s.user_id = ?
       OR s.user_id IN (
           SELECT IF(user_one = ?, user_two, user_one) FROM friends WHERE (user_one = ? OR user_two = ?) AND status = 'accepted'
       )
    ORDER BY s.created_at DESC
");
$stmt->execute([$myId, $myId, $myId, $myId]);
$statuses = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLang) ?>">
<head>
<meta charset="UTF-8">
<title><?= t("status_title") ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body class="<?= $currentTheme === "dark" ? "dark-theme" : "" ?>">

<div class="friends-container">
    <div class="chat-header">
        <h2><i class="bi bi-arrow-left"></i> <a href="friends.php" class="back-link"><?= t("chat_back") ?></a> | <i class="bi bi-circle-fill" style="font-size:14px;"></i> <?= t("status_title") ?></h2>
        <div>
            <?= t("you_are") ?>: <strong><?= htmlspecialchars($_SESSION["username"]) ?></strong>
            | <a href="logout.php"><i class="bi bi-box-arrow-right"></i> <?= t("logout") ?></a>
        </div>
    </div>

    <div class="friends-body">

        <div class="friends-section">
            <h3><i class="bi bi-plus-circle"></i> <?= t("post_status") ?></h3>
            <?php if ($error === "empty"): ?>
                <p class="error"><?= t("status_text_placeholder") ?></p>
            <?php endif; ?>
            <form method="POST" enctype="multipart/form-data" class="status-form">
                <textarea name="content" placeholder="<?= t("status_text_placeholder") ?>" rows="2"></textarea>
                <input type="file" name="image" accept="image/*">
                <button type="submit" class="btn-save"><i class="bi bi-send"></i> <?= t("post_status") ?></button>
            </form>
        </div>

        <div class="friends-section">
            <?php if (count($statuses) === 0): ?>
                <p class="muted"><?= t("no_status") ?></p>
            <?php else: ?>
                <?php foreach ($statuses as $s): ?>
                    <div class="status-card">
                        <div class="status-card-header">
                            <?= avatarHtml($s["profile_picture"], 32) ?>
                            <strong><?= htmlspecialchars($s["username"]) ?></strong>
                            <span class="muted status-time">
                                <?= t("status_expires_in") ?> <?= max(0, $s["hours_left"]) ?> <?= t("hours") ?>
                            </span>
                            <?php if ($s["user_id"] == $myId): ?>
                                <button class="btn-reject status-delete-btn" onclick="deleteStatus(<?= $s["id"] ?>, this)">
                                    <i class="bi bi-trash"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                        <?php if ($s["image_path"]): ?>
                            <img src="<?= htmlspecialchars($s["image_path"]) ?>" class="status-image">
                        <?php endif; ?>
                        <?php if ($s["content"]): ?>
                            <p class="status-content"><?= htmlspecialchars($s["content"]) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</div>

<script>
async function deleteStatus(id, btn) {
    if (!confirm("<?= t('confirm_delete') ?>")) return;

    const formData = new FormData();
    formData.append("id", id);

    try {
        const res = await fetch("delete_status.php", { method: "POST", body: formData });
        const data = await res.json();
        if (data.status === "ok") {
            btn.closest(".status-card").remove();
        } else {
            alert(data.message || "Error");
        }
    } catch (err) {
        alert(err.message);
    }
}
</script>

</body>
</html>