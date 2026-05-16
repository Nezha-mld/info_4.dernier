<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    echo json_encode(['success'=>false,'message'=>'Accès refusé.']); 
    exit(); 
}
require_once 'db.php';
function ajouterNotification($pdo, $user_id, $type, $message, $lien = null) {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, message, lien, est_lu) VALUES (?, ?, ?, ?, 0)");
        $stmt->execute([$user_id, $type, $message, $lien]);
        return true;
    } catch(PDOException $e) {
        return false;
    }
}
$action = $_GET['action'] ?? '';

if ($action === 'liste') {
    $stmt = $pdo->query("
        SELECT c.id, c.personnel_id AS empId,
               p.nom, p.prenom,
               COALESCE(d.nom_departement,'') AS dept,
               c.type_conge AS type,
               c.date_debut AS debut,
               c.date_fin AS fin,
               c.motif,
               DATEDIFF(c.date_fin, c.date_debut)+1 AS jours,
               CASE c.statut 
                 WHEN 'valide' THEN 'Accepté'
                 WHEN 'refuse' THEN 'Refusé'
                 ELSE 'En attente' END AS statut,
               c.statut as statut_db
        FROM conges c
        JOIN personnel p ON p.id = c.personnel_id
        LEFT JOIN departements d ON d.id = p.departement_id
        ORDER BY c.id DESC
    ");
    echo json_encode(['success'=>true,'conges'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true) ?? [];

if ($action === 'ajouter') {
    $empId  = intval($data['empId'] ?? 0);
    $type   = $data['type']   ?? '';
    $debut  = $data['debut']  ?? '';
    $fin    = $data['fin']    ?? '';
    $motif  = $data['motif']  ?? '';
    $statut = 'en_attente';
    if (!$empId || !$type || !$debut || !$fin) { 
        echo json_encode(['success'=>false,'message'=>'Champs manquants.']); 
        exit(); 
    }
    try {
        $s = $pdo->prepare("INSERT INTO conges (personnel_id, type_conge, date_debut, date_fin, motif, statut) VALUES (?,?,?,?,?,?)");
        $s->execute([$empId, $type, $debut, $fin, $motif, $statut]);
        echo json_encode(['success'=>true,'message'=>'Congé ajouté.']);
    } catch(PDOException $e){ 
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]); 
    }
    exit();
}

// ========== ACTION MODIFIER (CORRIGÉE) ==========
if ($action === 'modifier') {
    $id     = intval($data['id'] ?? 0);
    $type   = $data['type']   ?? '';
    $debut  = $data['debut']  ?? '';
    $fin    = $data['fin']    ?? '';
    $motif  = $data['motif']  ?? '';
    $statut = $data['statut'] ?? '';
    
    // Convertir le statut français en anglais pour la BDD
    $statut_map = [
        'Accepté' => 'valide',
        'Refusé' => 'refuse',
        'En attente' => 'en_attente',
        'valide' => 'valide',
        'refuse' => 'refuse',
        'en_attente' => 'en_attente'
    ];
    
    $statut_db = $statut_map[$statut] ?? 'en_attente';
    
    try {
        $s = $pdo->prepare("UPDATE conges SET type_conge=?, date_debut=?, date_fin=?, motif=?, statut=? WHERE id=?");
        $s->execute([$type, $debut, $fin, $motif, $statut_db, $id]);
        if ($action === 'modifier') {
    $id     = intval($data['id'] ?? 0);
    $type   = $data['type']   ?? '';
    $debut  = $data['debut']  ?? '';
    $fin    = $data['fin']    ?? '';
    $motif  = $data['motif']  ?? '';
    $statut = $data['statut'] ?? '';
    
    $statut_map = ['Accepté'=>'valide','Refusé'=>'refuse','En attente'=>'en_attente'];
    $statut_db = $statut_map[$statut] ?? 'en_attente';
    
    try {
        $s = $pdo->prepare("UPDATE conges SET type_conge=?, date_debut=?, date_fin=?, motif=?, statut=? WHERE id=?");
        $s->execute([$type, $debut, $fin, $motif, $statut_db, $id]);
        
        // ---------- AJOUTER LA NOTIFICATION ICI ----------
        // Récupérer le personnel_id du congé
        $stmt = $pdo->prepare("SELECT personnel_id FROM conges WHERE id = ?");
        $stmt->execute([$id]);
        $cong = $stmt->fetch();
        if ($cong) {
            $personnel_id = $cong['personnel_id'];
            // Récupérer le user_id de l'employé
            $stmt2 = $pdo->prepare("SELECT user_id FROM personnel WHERE id = ?");
            $stmt2->execute([$personnel_id]);
            $emp = $stmt2->fetch();
            if ($emp) {
                $message = "";
                if ($statut_db == 'valide') $message = "✅ Votre demande de congé a été acceptée.";
                elseif ($statut_db == 'refuse') $message = "❌ Votre demande de congé a été refusée.";
                else $message = "⏳ Votre demande de congé est en attente de validation.";
                // Il faut que la fonction ajouterNotification existe (en haut du fichier)
                ajouterNotification($pdo, $emp['user_id'], 'conge', $message, 'employe.php?page=conges');
            }
        }
        // ---------- FIN DE L'AJOUT ----------
        
        echo json_encode(['success'=>true,'message'=>'Congé modifié.']);
    } catch(PDOException $e){ 
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]); 
    }
    exit();
}
        echo json_encode(['success'=>true,'message'=>'Congé modifié.']);
    } catch(PDOException $e){ 
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]); 
    }
    exit();
}

if ($action === 'supprimer') {
    $id = intval($data['id'] ?? 0);
    try {
        $pdo->prepare("DELETE FROM conges WHERE id=?")->execute([$id]);
        echo json_encode(['success'=>true,'message'=>'Congé supprimé.']);
    } catch(PDOException $e){ 
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]); 
    }
    exit();
}
echo json_encode(['success'=>false,'message'=>'Action inconnue.']);
?>