<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false, 'message'=>'Non authentifié']);
    exit();
}

require_once 'db.php';

// Récupérer l'ID personnel de l'employé connecté
$stmt = $pdo->prepare("SELECT id FROM personnel WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$personnel = $stmt->fetch();

if (!$personnel) {
    echo json_encode(['success'=>false, 'message'=>'Profil employé non trouvé']);
    exit();
}

$personnel_id = $personnel['id'];
$action = $_GET['action'] ?? '';

// ========== LISTER MES CONGÉS ==========
if ($action === 'mes_conges') {
    $stmt = $pdo->prepare("
        SELECT id,
               type_conge AS type,
               date_debut AS debut,
               date_fin AS fin,
               DATEDIFF(date_fin, date_debut)+1 AS jours,
               motif,
               motif_refus,
               CASE statut
                 WHEN 'valide'     THEN 'Accepté'
                 WHEN 'refuse'     THEN 'Refusé'
                 ELSE 'En attente'
               END AS statut,
               created_at
        FROM conges
        WHERE personnel_id = ?
        ORDER BY date_debut DESC
    ");
    $stmt->execute([$personnel_id]);
    echo json_encode(['success'=>true, 'conges'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit();
}

// ========== AJOUTER UNE DEMANDE DE CONGÉ ==========
if ($action === 'ajouter') {
    $data  = json_decode(file_get_contents('php://input'), true) ?? [];
    $type  = trim($data['type']  ?? '');
    $debut = trim($data['debut'] ?? '');
    $fin   = trim($data['fin']   ?? '');
    $motif = trim($data['motif'] ?? '');

    if (!$type || !$debut || !$fin) {
        echo json_encode(['success'=>false, 'message'=>'Champs obligatoires manquants']);
        exit();
    }
    if ($fin < $debut) {
        echo json_encode(['success'=>false, 'message'=>'La date de fin doit être après la date de début']);
        exit();
    }

    try {
        $pdo->beginTransaction();

        // Insérer le congé
        $stmt = $pdo->prepare("
            INSERT INTO conges (personnel_id, type_conge, date_debut, date_fin, motif, statut)
            VALUES (?, ?, ?, ?, ?, 'en_attente')
        ");
        $stmt->execute([$personnel_id, $type, $debut, $fin, $motif]);
        $conge_id = $pdo->lastInsertId();

        // Créer une notification pour l'admin
        $jours = (new DateTime($debut))->diff(new DateTime($fin))->days + 1;
        $stmt_p = $pdo->prepare("SELECT nom, prenom FROM personnel WHERE id = ?");
        $stmt_p->execute([$personnel_id]);
        $emp = $stmt_p->fetch();
        $nom_complet = $emp['prenom'] . ' ' . $emp['nom'];

        $msg = "Nouvelle demande de congé de $nom_complet : $type du $debut au $fin ($jours jours)";
        $stmt_n = $pdo->prepare("
            INSERT INTO notifications (destinataire_role, personnel_id, type, message, conge_id, lu)
            VALUES ('admin', ?, 'conge_demande', ?, ?, 0)
        ");
        $stmt_n->execute([$personnel_id, $msg, $conge_id]);

        $pdo->commit();
        echo json_encode(['success'=>true, 'message'=>'Demande de congé envoyée ! L\'admin sera notifié.', 'conge_id'=>$conge_id]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success'=>false, 'message'=>'Erreur : '.$e->getMessage()]);
    }
    exit();
}

// ========== SOLDE CONGÉS ==========
if ($action === 'solde') {
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(DATEDIFF(date_fin, date_debut)+1), 0) AS jours_pris
        FROM conges
        WHERE personnel_id = ?
          AND statut = 'valide'
          AND YEAR(date_debut) = YEAR(NOW())
    ");
    $stmt->execute([$personnel_id]);
    $pris = $stmt->fetchColumn();
    $total = 25; // Quota annuel
    echo json_encode(['success'=>true, 'total'=>$total, 'pris'=>(int)$pris, 'restant'=>max(0, $total - $pris)]);
    exit();
}

echo json_encode(['success'=>false, 'message'=>'Action inconnue : '.$action]);
?>