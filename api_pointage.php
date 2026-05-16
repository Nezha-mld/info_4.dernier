<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false, 'message'=>'Non authentifié']);
    exit();
}

require_once 'db.php';

$stmt = $pdo->prepare("SELECT id FROM personnel WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$personnel = $stmt->fetch();

if (!$personnel) {
    echo json_encode(['success'=>false, 'message'=>'Profil non trouvé']);
    exit();
}

$personnel_id = $personnel['id'];
$action = $_GET['action'] ?? '';
$data = json_decode(file_get_contents('php://input'), true) ?? [];

// ========== POINTER ENTRÉE ==========
if ($action === 'entree') {
    $heure = $data['heure'] ?? date('H:i:s');
    $date = $data['date'] ?? date('Y-m-d');
    
    try {
        $check = $pdo->prepare("SELECT id FROM pointage WHERE personnel_id = ? AND date_pointage = ?");
        $check->execute([$personnel_id, $date]);
        if ($check->fetch()) {
            echo json_encode(['success'=>false, 'message'=>'Pointage déjà enregistré pour aujourd\'hui']);
            exit();
        }
        $stmt = $pdo->prepare("INSERT INTO pointage (personnel_id, date_pointage, heure_entree, statut) VALUES (?, ?, ?, 'Present')");
        $stmt->execute([$personnel_id, $date, $heure]);
        echo json_encode(['success'=>true, 'message'=>'Entrée enregistrée à ' . $heure]);
    } catch(PDOException $e) {
        echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
    }
    exit();
}

// ========== POINTER SORTIE ==========
if ($action === 'sortie') {
    $heure = $data['heure'] ?? date('H:i:s');
    $date = date('Y-m-d');
    
    try {
        $stmt = $pdo->prepare("UPDATE pointage SET heure_sortie = ? WHERE personnel_id = ? AND date_pointage = ?");
        $stmt->execute([$heure, $personnel_id, $date]);
        
        // Calculer la durée et mettre à jour le statut si besoin
        $stmt2 = $pdo->prepare("SELECT heure_entree FROM pointage WHERE personnel_id = ? AND date_pointage = ?");
        $stmt2->execute([$personnel_id, $date]);
        $entree = $stmt2->fetchColumn();
        if ($entree) {
            $h1 = strtotime($entree);
            $h2 = strtotime($heure);
            $diff = ($h2 - $h1) / 3600;
            if ($diff < 7) {
                $stmt3 = $pdo->prepare("UPDATE pointage SET statut = 'Retard' WHERE personnel_id = ? AND date_pointage = ?");
                $stmt3->execute([$personnel_id, $date]);
            }
        }
        
        echo json_encode(['success'=>true, 'message'=>'Sortie enregistrée à ' . $heure]);
    } catch(PDOException $e) {
        echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
    }
    exit();
}

echo json_encode(['success'=>false, 'message'=>'Action inconnue']);
?>
if ($action === 'ajourdhui') {
    $date = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT heure_entree, heure_sortie FROM pointage WHERE personnel_id = ? AND date_pointage = ?");
    $stmt->execute([$personnel_id, $date]);
    $row = $stmt->fetch();
    if ($row) {
        echo json_encode(['success'=>true, 'pointage'=>$row]);
    } else {
        echo json_encode(['success'=>true, 'pointage'=>null]);
    }
    exit();
}