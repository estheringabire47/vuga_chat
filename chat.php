<?php
require "conn.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$myId = $_SESSION["user_id"];
$myUsername = $_SESSION["username"];

$friendId = $_GET["friend_id"] ?? null;

if (!$friendId) {
    header("Location: friends.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT * FROM friends
    WHERE status = 'accepted'
    AND ((user_one = ? AND user_two = ?) OR (user_one = ? AND user_two = ?))
");
$stmt->execute([$myId, $friendId, $friendId, $myId]);

if ($stmt->rowCount() === 0) {
    die("Ntabwo mufitanye ubucuti n'uyu mukoresha. <a href='friends.php'>Subira ku rupapuro rw'incuti</a>");
}

$stmt = $pdo->prepare("SELECT username, profile_picture FROM users WHERE id = ?");
$stmt->execute([$friendId]);
$friend = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$friend) {
    die("Uyu mukoresha ntabaho.");
}

$stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ? AND is_read = 0");
$stmt->execute([$myId, $friendId]);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLang) ?>">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($friend["username"]) ?> - <?= t("app_name") ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body class="<?= $currentTheme === "dark" ? "dark-theme" : "" ?>">

<div class="chat-container">
    <div class="chat-header">
        <h2><i class="bi bi-arrow-left"></i> <a href="friends.php" class="back-link"><?= t("chat_back") ?></a> | <?= avatarHtml($friend["profile_picture"], 28) ?> <?= htmlspecialchars($friend["username"]) ?> <span id="friendStatus" class="status-text"></span></h2>
        <div>
            <?= t("you_are") ?>: <strong><?= htmlspecialchars($myUsername) ?></strong>
            | <a href="settings.php" class="settings-link"><i class="bi bi-gear-fill"></i> <?= t("settings") ?></a>
            | <a href="logout.php"><i class="bi bi-box-arrow-right"></i> <?= t("logout") ?></a>
        </div>
    </div>

    <div id="messages" class="messages-box"></div>

    <form id="messageForm" class="message-form">
        <label class="icon-btn" title="<?= t("attach_image") ?>">
            <i class="bi bi-image"></i>
            <input type="file" id="imageInput" accept="image/*" style="display:none;">
        </label>
        <button type="button" id="voiceBtn" class="icon-btn" title="<?= t("record_voice") ?>">
            <i class="bi bi-mic"></i>
        </button>
        <input type="text" id="messageInput" placeholder="<?= t("message_placeholder") ?>" autocomplete="off">
        <button type="submit"><i class="bi bi-send"></i> <?= t("send_button") ?></button>
    </form>
    <div id="recordingBar" class="recording-bar" style="display:none;">
        <i class="bi bi-record-circle blink"></i> <span id="recTimer">0:00</span>
        <button type="button" id="stopRecBtn" class="btn-reject"><?= t("stop_recording") ?></button>
    </div>
</div>

<script>
const currentUserId = <?= json_encode($myId) ?>;
const friendId = <?= json_encode($friendId) ?>;
const I18N = {
    edit: <?= json_encode(t("edit_button")) ?>,
    delete: <?= json_encode(t("delete_button")) ?>,
    noMessages: <?= json_encode(t("no_messages")) ?>,
    confirmDelete: <?= json_encode(t("confirm_delete")) ?>,
    online: <?= json_encode(t("online_status")) ?>,
    offline: <?= json_encode(t("offline_status")) ?>,
};

function renderMessageContent(msg) {
    if (msg.message_type === "image" && msg.file_path) {
        return `<img src="${msg.file_path}" class="chat-image" onclick="window.open('${msg.file_path}','_blank')">`;
    }
    if (msg.message_type === "audio" && msg.file_path) {
        return `<audio controls src="${msg.file_path}" class="chat-audio"></audio>`;
    }
    return `<div class="message-text" id="text-${msg.id}">${escapeHtml(msg.message || "")}</div>`;
}

async function loadMessages() {
    const box = document.getElementById("messages");
    try {
        const res = await fetch("get_messages.php?friend_id=" + friendId);
        const data = await res.json();

        if (data.error) {
            box.innerHTML = `<p class="error">${escapeHtml(data.error)}</p>`;
            return;
        }

        const statusEl = document.getElementById("friendStatus");
        if (statusEl) {
            statusEl.textContent = data.friend_online ? I18N.online : I18N.offline;
            statusEl.className = "status-text " + (data.friend_online ? "online" : "offline");
        }

        const messages = data.messages || [];
        box.innerHTML = "";

        if (messages.length === 0 && !data.friend_typing) {
            box.innerHTML = `<p class='muted'>${I18N.noMessages}</p>`;
            return;
        }

        messages.forEach((msg, idx) => {
            const isMine = msg.sender_id == currentUserId;
            const div = document.createElement("div");
            div.className = "message " + (isMine ? "mine" : "theirs");
            const isLastMine = isMine && idx === messages.length - 1;
            const tick = isLastMine ? `<i class="bi ${msg.is_read == 1 ? 'bi-check2-all seen-tick' : 'bi-check2'} message-seen-tick"></i>` : "";
            div.innerHTML = `
                <div class="message-meta">
                    <strong>${escapeHtml(msg.username)}</strong>
                    <span class="time">${msg.created_at}</span>
                </div>
                ${renderMessageContent(msg)}
                ${tick}
                ${isMine && msg.message_type === "text" ? `
                    <div class="message-actions">
                        <button onclick="editMessage(${msg.id}, '${escapeJs(msg.message)}')"><i class="bi bi-pencil"></i> ${I18N.edit}</button>
                        <button onclick="deleteMessage(${msg.id})"><i class="bi bi-trash"></i> ${I18N.delete}</button>
                    </div>` : (isMine ? `
                    <div class="message-actions">
                        <button onclick="deleteMessage(${msg.id})"><i class="bi bi-trash"></i> ${I18N.delete}</button>
                    </div>` : "")}
            `;
            box.appendChild(div);
        });

        if (data.friend_typing) {
            const typingDiv = document.createElement("div");
            typingDiv.className = "message theirs";
            typingDiv.innerHTML = `<div class="typing-indicator"><span></span><span></span><span></span></div>`;
            box.appendChild(typingDiv);
        }

        box.scrollTop = box.scrollHeight;

        // Gukosora ikibazo cya Chrome/Edge aho audio duration itagaragara neza (duration=Infinity cyangwa 1s)
        box.querySelectorAll("audio").forEach(fixAudioDuration);
    } catch (err) {
        box.innerHTML = `<p class="error">${err.message}</p>`;
    }
}

// Kwerekana ko turi kwandika (typing indicator) - ping buri segonda 2 igihe umuntu yandika
let typingTimeout;
document.getElementById("messageInput").addEventListener("input", function() {
    clearTimeout(typingTimeout);
    typingTimeout = setTimeout(() => {
        const formData = new FormData();
        formData.append("receiver_id", friendId);
        fetch("typing.php", { method: "POST", body: formData }).catch(() => {});
    }, 200);
});

document.getElementById("messageForm").addEventListener("submit", async function(e) {
    e.preventDefault();
    const input = document.getElementById("messageInput");
    const message = input.value.trim();
    if (!message) return;

    const formData = new FormData();
    formData.append("message", message);
    formData.append("receiver_id", friendId);
    formData.append("type", "text");

    try {
        const res = await fetch("send_message.php", { method: "POST", body: formData });
        const data = await res.json();
        if (data.status !== "ok") { alert(data.message || "Error"); return; }
    } catch (err) { alert(err.message); return; }

    input.value = "";
    loadMessages();
});

// ================================================
// Kohereza ifoto
// ================================================
document.getElementById("imageInput").addEventListener("change", async function() {
    if (!this.files.length) return;

    const formData = new FormData();
    formData.append("file", this.files[0]);
    formData.append("receiver_id", friendId);
    formData.append("type", "image");

    try {
        const res = await fetch("send_message.php", { method: "POST", body: formData });
        const data = await res.json();
        if (data.status !== "ok") { alert(data.message || "Error"); return; }
    } catch (err) { alert(err.message); return; }

    this.value = "";
    loadMessages();
});

// ================================================
// Kwandika ijwi (voice note) ukoresheje MediaRecorder API
// ================================================
let mediaRecorder = null;
let audioChunks = [];
let recTimerInterval = null;
let recSeconds = 0;

document.getElementById("voiceBtn").addEventListener("click", async function() {
    if (!navigator.mediaDevices || !window.MediaRecorder) {
        alert("Iyi browser ntibashije gukora voice notes. Koresha Chrome cyangwa Edge nshya.");
        return;
    }

    try {
        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        audioChunks = [];
        mediaRecorder = new MediaRecorder(stream);

        mediaRecorder.ondataavailable = (e) => audioChunks.push(e.data);
        mediaRecorder.onstop = async () => {
            stream.getTracks().forEach(t => t.stop());
            const audioBlob = new Blob(audioChunks, { type: mediaRecorder.mimeType || "audio/webm" });

            const formData = new FormData();
            formData.append("file", audioBlob, "voice.webm");
            formData.append("receiver_id", friendId);
            formData.append("type", "audio");

            try {
                const res = await fetch("send_message.php", { method: "POST", body: formData });
                const data = await res.json();
                if (data.status !== "ok") alert(data.message || "Error");
            } catch (err) { alert(err.message); }
            loadMessages();
        };

        mediaRecorder.start();
        document.getElementById("recordingBar").style.display = "flex";
        recSeconds = 0;
        document.getElementById("recTimer").textContent = "0:00";
        recTimerInterval = setInterval(() => {
            recSeconds++;
            const m = Math.floor(recSeconds / 60);
            const s = String(recSeconds % 60).padStart(2, "0");
            document.getElementById("recTimer").textContent = `${m}:${s}`;
        }, 1000);
    } catch (err) {
        alert("Ntibyakunze gukoresha mikoro: " + err.message);
    }
});

document.getElementById("stopRecBtn").addEventListener("click", function() {
    if (mediaRecorder && mediaRecorder.state !== "inactive") {
        mediaRecorder.stop();
    }
    clearInterval(recTimerInterval);
    document.getElementById("recordingBar").style.display = "none";
});

async function editMessage(id, oldMessage) {
    const newMessage = prompt(I18N.edit + ":", oldMessage);
    if (newMessage === null || newMessage.trim() === "") return;

    const formData = new FormData();
    formData.append("id", id);
    formData.append("message", newMessage);

    try {
        const res = await fetch("update_message.php", { method: "POST", body: formData });
        const data = await res.json();
        if (data.status !== "ok") { alert(data.message || "Error"); return; }
    } catch (err) { alert(err.message); return; }
    loadMessages();
}

async function deleteMessage(id) {
    if (!confirm(I18N.confirmDelete)) return;

    const formData = new FormData();
    formData.append("id", id);

    try {
        const res = await fetch("delete_message.php", { method: "POST", body: formData });
        const data = await res.json();
        if (data.status !== "ok") { alert(data.message || "Error"); return; }
    } catch (err) { alert(err.message); return; }
    loadMessages();
}

function escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
}

// Igikosora ikibazo cya Chrome/Edge: audio zikorewe na MediaRecorder rimwe na rimwe
// ntizigaragaza uburebure (duration) neza (zerekana Infinity cyangwa 1 isegonda gusa),
// nubwo ijwi ryose riri muri dosiye. Iyi trick "iyobora" browser kubara duration nyayo.
function fixAudioDuration(audioEl) {
    audioEl.addEventListener("loadedmetadata", function onMeta() {
        if (audioEl.duration === Infinity || isNaN(audioEl.duration)) {
            audioEl.currentTime = 1e101;
            audioEl.addEventListener("timeupdate", function onTime() {
                audioEl.removeEventListener("timeupdate", onTime);
                audioEl.currentTime = 0;
            });
        }
    });
}
function escapeJs(text) {
    return String(text || "").replace(/'/g, "\\'").replace(/\n/g, " ");
}

loadMessages();
setInterval(loadMessages, 3000);
</script>

</body>
</html>