<?php
// ================================================
// HELPERS.PHP - Function zisanzwe zikoreshwa ahandi hose
// ================================================

// Isohora <img> cyangwa icon niba nta foto ifite
function avatarHtml($profilePicture, $size = 36) {
    if ($profilePicture) {
        $src = htmlspecialchars($profilePicture);
        return "<img src=\"$src\" class=\"avatar-img\" style=\"width:{$size}px;height:{$size}px;\" alt=\"avatar\">";
    }
    return "<i class=\"bi bi-person-circle avatar-icon\" style=\"font-size:{$size}px;\"></i>";
}
?>