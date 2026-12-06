<?php
require "conn.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$myId = $_SESSION["user_id"];

// ---- Incuti zemewe (accepted) ----
try {
    $stmt = $pdo->prepare("
        SELECT u.id, u.username, u.profile_picture,
               (TIMESTAMPDIFF(SECOND, u.last_active, NOW()) <= 15) AS is_online
        FROM friends f
        JOIN users u ON u.id = IF(f.user_one = ?, f.user_two, f.user_one)
        WHERE (f.user_one = ? OR f.user_two = ?) AND f.status = 'accepted'
        ORDER BY u.username
    ");
    $stmt->execute([$myId, $myId, $myId]);
    $friends = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Fallback niba last_active idahari: reba incuti nta online status
    $stmt = $pdo->prepare("
        SELECT u.id, u.username, u.profile_picture, 0 AS is_online
        FROM friends f
        JOIN users u ON u.id = IF(f.user_one = ?, f.user_two, f.user_one)
        WHERE (f.user_one = ? OR f.user_two = ?) AND f.status = 'accepted'
        ORDER BY u.username
    ");
    $stmt->execute([$myId, $myId, $myId]);
    $friends = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---- Ubutumwa bushya butarasomwa, buri incuti (notification badge) ----
$stmt = $pdo->prepare("
    SELECT sender_id, COUNT(*) AS unread_count
    FROM messages
    WHERE receiver_id = ? AND is_read = 0
    GROUP BY sender_id
");
$stmt->execute([$myId]);
$unreadByFriend = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $unreadByFriend[$row["sender_id"]] = $row["unread_count"];
}

// ---- Ubusabe bwinjiye (bwo kwemeza) ----
$stmt = $pdo->prepare("
    SELECT f.id AS request_id, u.id, u.username
    FROM friends f
    JOIN users u ON u.id = f.user_one
    WHERE f.user_two = ? AND f.status = 'pending'
");
$stmt->execute([$myId]);
$incomingRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ---- Ubusabe wohereje (butarakirwa) ----
$stmt = $pdo->prepare("
    SELECT f.id AS request_id, u.id, u.username
    FROM friends f
    JOIN users u ON u.id = f.user_two
    WHERE f.user_one = ? AND f.status = 'pending'
");
$stmt->execute([$myId]);
$outgoingRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLang) ?>">
<head>
<meta charset="UTF-8">
<title><?= t("friends_title") ?><?= count($incomingRequests) > 0 ? " (" . count($incomingRequests) . ")" : "" ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body class="<?= $currentTheme === "dark" ? "dark-theme" : "" ?>">

<div class="friends-container">
    <div class="chat-header">
        <h2><i class="bi bi-people-fill"></i> <?= t("friends_title") ?></h2>
        <div>
            <?= t("you_are") ?>: <strong><?= htmlspecialchars($_SESSION["username"]) ?></strong>
            | <a href="status.php" class="settings-link"><i class="bi bi-circle-fill" style="font-size:12px;"></i> <?= t("status_title") ?></a>
            | <a href="settings.php" class="settings-link"><i class="bi bi-gear-fill"></i> <?= t("settings") ?></a>
            | <a href="logout.php"><i class="bi bi-box-arrow-right"></i> <?= t("logout") ?></a>
        </div>
    </div>

    <div class="friends-body">

        <!-- Gushakisha no kongera incuti -->
        <div class="friends-section">
            <h3><i class="bi bi-search"></i> <?= t("search_label") ?></h3>
            <input type="text" id="searchInput" placeholder="<?= t("search_placeholder") ?>" autocomplete="off">
            <div id="searchResults" class="search-results"></div>
        </div>

        <!-- Ubusabe bwinjiye -->
        <?php if (count($incomingRequests) > 0): ?>
        <div class="friends-section">
            <h3><i class="bi bi-person-check"></i> <?= t("incoming_requests") ?> (<?= count($incomingRequests) ?>)</h3>
            <?php foreach ($incomingRequests as $req): ?>
                <div class="friend-row" id="request-<?= $req["request_id"] ?>">
                    <span><?= htmlspecialchars($req["username"]) ?></span>
                    <div>
                        <button class="btn-accept" onclick="respondRequest(<?= $req["request_id"] ?>, 'accept')"><i class="bi bi-check-lg"></i> <?= t("accept") ?></button>
                        <button class="btn-reject" onclick="respondRequest(<?= $req["request_id"] ?>, 'reject')"><i class="bi bi-x-lg"></i> <?= t("reject") ?></button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Ubusabe wohereje -->
        <?php if (count($outgoingRequests) > 0): ?>
        <div class="friends-section">
            <h3><i class="bi bi-hourglass-split"></i> <?= t("outgoing_requests") ?></h3>
            <?php foreach ($outgoingRequests as $req): ?>
                <div class="friend-row" id="outgoing-<?= $req["request_id"] ?>">
                    <span><?= htmlspecialchars($req["username"]) ?> - <?= t("pending") ?></span>
                    <button class="btn-reject" onclick="cancelRequest(<?= $req["request_id"] ?>)"><i class="bi bi-x-lg"></i> <?= t("cancel") ?></button>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Incuti zemewe -->
        <div class="friends-section">
            <h3><i class="bi bi-person-hearts"></i> <?= t("your_friends") ?> (<?= count($friends) ?>)</h3>
            <?php if (count($friends) === 0): ?>
                <p class="muted"><?= t("no_friends") ?></p>
            <?php else: ?>
                <?php foreach ($friends as $f): ?>
                    <div class="friend-row friend-link" onclick="location.href='chat.php?friend_id=<?= $f["id"] ?>'">
                        <div class="friend-name-wrap">
                            <?= avatarHtml($f["profile_picture"], 32) ?>
                            <span class="status-dot <?= $f["is_online"] ? "online" : "offline" ?>"></span>
                            <span><?= htmlspecialchars($f["username"]) ?></span>
                            <?php if (!empty($unreadByFriend[$f["id"]])): ?>
                                <span class="badge"><?= $unreadByFriend[$f["id"]] ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="chat-arrow"><i class="bi bi-chat-dots"></i> <?= t("chat_link") ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</div>

<script>
// Inyandiko z'ururimi zikenewe na JS (search results zikorwa client-side)
const I18N = {
    addFriend: <?= json_encode(t("add_friend")) ?>,
    pending: <?= json_encode(t("pending")) ?>,
    hasSentRequest: <?= json_encode(t("has_sent_you_request")) ?>,
    alreadyFriends: <?= json_encode(t("already_friends")) ?>,
    noResults: <?= json_encode(t("no_results")) ?>,
};

// ================================================
// Gushakisha abakoresha (search-as-you-type)
// ================================================
const searchInput = document.getElementById("searchInput");
let searchTimeout;

searchInput.addEventListener("input", () => {
    clearTimeout(searchTimeout);
    const query = searchInput.value.trim();
    const resultsBox = document.getElementById("searchResults");

    if (query === "") {
        resultsBox.innerHTML = "";
        return;
    }

    searchTimeout = setTimeout(async () => {
        const resultsBox = document.getElementById("searchResults");
        try {
            const res = await fetch("search_users.php?q=" + encodeURIComponent(query));
            const text = await res.text();
            let users;
            try {
                users = JSON.parse(text);
            } catch (parseErr) {
                resultsBox.innerHTML = `<p class='error'>Reba console (F12).</p>`;
                console.error("search_users.php raw response:", text);
                return;
            }

            resultsBox.innerHTML = "";

            if (users.error) {
                resultsBox.innerHTML = `<p class='error'>${escapeHtml(users.error)}</p>`;
                return;
            }

            if (users.length === 0) {
                resultsBox.innerHTML = `<p class='muted'>${I18N.noResults}</p>`;
                return;
            }

            users.forEach(u => {
                const div = document.createElement("div");
                div.className = "friend-row";

                let actionHtml = "";
                if (u.relation === "none") {
                    actionHtml = `<button class="btn-accept" onclick="sendRequest(${u.id}, this)"><i class="bi bi-person-plus"></i> ${I18N.addFriend}</button>`;
                } else if (u.relation === "pending_sent") {
                    actionHtml = `<span class="muted">${I18N.pending}</span>`;
                } else if (u.relation === "pending_received") {
                    actionHtml = `<span class="muted">${I18N.hasSentRequest}</span>`;
                } else if (u.relation === "accepted") {
                    actionHtml = `<span class="muted">${I18N.alreadyFriends}</span>`;
                }

                div.innerHTML = `<div class="friend-name-wrap">${avatarHtmlJs(u.profile_picture)}<span>${escapeHtml(u.username)}</span></div>${actionHtml}`;
                resultsBox.appendChild(div);
            });
        } catch (err) {
            resultsBox.innerHTML = `<p class='error'>${err.message}</p>`;
            console.error(err);
        }
    }, 300);
});

async function sendRequest(userId, btn) {
    try {
        const formData = new FormData();
        formData.append("friend_id", userId);
        const res = await fetch("send_request.php", { method: "POST", body: formData });
        const data = await res.json();
        if (data.status === "ok") {
            btn.outerHTML = `<span class='muted'>${I18N.pending}</span>`;
        } else {
            alert(data.message || "Error");
        }
    } catch (err) {
        alert(err.message);
    }
}

async function respondRequest(requestId, action) {
    try {
        const formData = new FormData();
        formData.append("request_id", requestId);
        formData.append("action", action);
        const res = await fetch("respond_request.php", { method: "POST", body: formData });
        const data = await res.json();
        if (data.status === "ok") {
            location.reload();
        } else {
            alert(data.message || "Error");
        }
    } catch (err) {
        alert(err.message);
    }
}

async function cancelRequest(requestId) {
    try {
        const formData = new FormData();
        formData.append("request_id", requestId);
        formData.append("action", "reject");
        await fetch("respond_request.php", { method: "POST", body: formData });
        location.reload();
    } catch (err) {
        alert(err.message);
    }
}

function escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
}

function avatarHtmlJs(picture) {
    if (picture) {
        return `<img src="${picture}" class="avatar-img" style="width:32px;height:32px;">`;
    }
    return `<i class="bi bi-person-circle avatar-icon" style="font-size:32px;"></i>`;
}

// Heartbeat: kwerekana ko ndi online buri segonda 10, na kuvugurura status z'incuti
setInterval(() => {
    fetch("heartbeat.php").catch(() => {});
}, 10000);
setInterval(() => {
    // Kwirinda gusubiramo page igihe umuntu ari mu gushakisha (kugira ngo tutamuca umutwe)
    if (document.activeElement !== searchInput && searchInput.value.trim() === "") {
        location.reload();
    }
}, 15000);
</script>

</body>
</html>