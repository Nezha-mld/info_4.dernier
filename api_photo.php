<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false, 'message'=>'Non authentifié']);
    exit();
}

require_once 'db.php';
$action = $_GET['action'] ?? '';

// ── Sauvegarder la photo (base64) ──────────────────────────────
if ($action === 'sauvegarder') {
    $data  = json_decode(file_get_contents('php://input'), true) ?? [];
    $photo = $data['photo'] ?? '';

    if (!$photo || !str_starts_with($photo, 'data:image/')) {
        echo json_encode(['success'=>false, 'message'=>'Photo invalide']);
        exit();
    }
    // Limiter à 1 Mo (base64 ≈ 1.33× taille réelle)
    if (strlen($photo) > 1400000) {
        echo json_encode(['success'=>false, 'message'=>'Image trop grande (max 1 Mo)']);
        exit();
    }

    try {
        // Vérifier si la colonne photo_profil existe dans personnel
        $stmt = $pdo->prepare("UPDATE personnel SET photo_profil = ? WHERE user_id = ?");
        $stmt->execute([$photo, $_SESSION['user_id']]);
        echo json_encode(['success'=>true, 'message'=>'Photo enregistrée']);
    } catch (PDOException $e) {
        echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
    }
    exit();
}

// ── Récupérer la photo ─────────────────────────────────────────
if ($action === 'get') {
    try {
        $stmt = $pdo->prepare("SELECT photo_profil FROM personnel WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch();
        echo json_encode([
            'success' => true,
            'photo'   => $row ? ($row['photo_profil'] ?? '') : ''
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
    }
    exit();
}

echo json_encode(['success'=>false, 'message'=>'Action inconnue']);
?>