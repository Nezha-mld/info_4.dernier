<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false, 'message'=>'Non authentifié']);
    exit();
}

require_once 'db.php';

// Récupérer le personnel de l'enseignant connecté
$stmt = $pdo->prepare("SELECT p.id, p.nom, p.prenom FROM personnel p WHERE p.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$personnel = $stmt->fetch();

if (!$personnel) {
    echo json_encode(['success'=>false, 'message'=>'Profil non trouvé']);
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
               date_fin   AS fin,
               DATEDIFF(date_fin, date_debut)+1 AS jours,
               motif,
               COALESCE(motif_refus, '') AS motif_refus,
               CASE statut
                 WHEN 'valide'     THEN 'Accepté'
                 WHEN 'refuse'     THEN 'Refusé'
                 ELSE 'En attente'
               END AS statut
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
        echo json_encode(['success'=>false, 'message'=>'Champs manquants']);
        exit();
    }
    if ($fin < $debut) {
        echo json_encode(['success'=>false, 'message'=>'La date de fin doit être après le début']);
        exit();
    }

    try {
        $pdo->beginTransaction();

        // 1. Insérer le congé
        $stmt = $pdo->prepare("
            INSERT INTO conges (personnel_id, type_conge, date_debut, date_fin, motif, statut)
            VALUES (?, ?, ?, ?, ?, 'en_attente')
        ");
        $stmt->execute([$personnel_id, $type, $debut, $fin, $motif]);
        $conge_id = $pdo->lastInsertId();

        // 2. Créer une notification pour l'admin
        $jours       = (new DateTime($debut))->diff(new DateTime($fin))->days + 1;
        $nom_complet = $personnel['prenom'] . ' ' . $personnel['nom'];
        $message     = "Demande de congé [Enseignant] de $nom_complet : $type du $debut au $fin ($jours jour(s))";

        $stmt_n = $pdo->prepare("
            INSERT INTO notifications (destinataire_role, personnel_id, type, message, conge_id, lu)
            VALUES ('admin', ?, 'conge_demande', ?, ?, 0)
        ");
        $stmt_n->execute([$personnel_id, $message, $conge_id]);

        $pdo->commit();
        echo json_encode([
            'success'  => true,
            'message'  => 'Demande envoyée avec succès ! L\'admin sera notifié.',
            'conge_id' => $conge_id
        ]);

    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success'=>false, 'message'=>'Erreur : ' . $e->getMessage()]);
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
    $pris  = (int)$stmt->fetchColumn();
    $total = 30; // Quota annuel enseignant
    echo json_encode([
        'success' => true,
        'total'   => $total,
        'pris'    => $pris,
        'restant' => max(0, $total - $pris)
    ]);
    exit();
}

echo json_encode(['success'=>false, 'message'=>'Action inconnue : ' . $action]);
?>