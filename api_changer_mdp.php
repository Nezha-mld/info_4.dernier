<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false, 'message'=>'Non authentifié']);
    exit();
}

require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);
$old = $data['old'] ?? '';
$new = $data['new'] ?? '';

if (strlen($new) < 6) {
    echo json_encode(['success'=>false, 'message'=>'Le nouveau mot de passe doit faire au moins 6 caractères']);
    exit();
}

// Récupérer l’ancien mot de passe (en clair dans ta base, attention)
$stmt = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || $user['mot_de_passe'] !== $old) {
    echo json_encode(['success'=>false, 'message'=>'Mot de passe actuel incorrect']);
    exit();
}

// Mettre à jour (en clair – à terme il faudra hasher)
$update = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?");
$update->execute([$new, $_SESSION['user_id']]);

echo json_encode(['success'=>true, 'message'=>'Mot de passe mis à jour']);
?>