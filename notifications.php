<?php
function ajouterNotification($pdo, $user_id, $type, $message, $lien = null) {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, message, lien, est_lu) VALUES (?, ?, ?, ?, 0)");
        $stmt->execute([$user_id, $type, $message, $lien]);
        return true;
    } catch(PDOException $e) {
        return false;
    }
}

function getNotificationsNonLues($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND est_lu = 0 ORDER BY date_creation DESC");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function marquerCommeLu($pdo, $notification_id, $user_id) {
    $stmt = $pdo->prepare("UPDATE notifications SET est_lu = 1 WHERE id = ? AND user_id = ?");
    return $stmt->execute([$notification_id, $user_id]);
}

function getAdminId($pdo) {
    $stmt = $pdo->query("SELECT id FROM utilisateurs WHERE role = 'admin' LIMIT 1");
    $admin = $stmt->fetch();
    return $admin ? $admin['id'] : null;
}
?>