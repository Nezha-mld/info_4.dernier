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
    echo json_encode(['success'=>false, 'message'=>'Profil employé non trouvé']);
    exit();
}

$personnel_id = $personnel['id'];
$action = $_GET['action'] ?? '';

// ========== LISTER MES ABSENCES ==========
if ($action === 'mes_absences') {
    $stmt = $pdo->prepare("
        SELECT id,
               date_absence AS date,
               type_absence AS type,
               motif,
               justifie,
               created_at
        FROM absences
        WHERE personnel_id = ?
        ORDER BY date_absence DESC
    ");
    $stmt->execute([$personnel_id]);
    echo json_encode(['success'=>true, 'absences'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit();
}

// ========== DÉCLARER UNE ABSENCE ==========
if ($action === 'declarer') {
    $data       = json_decode(file_get_contents('php://input'), true) ?? [];
    $date       = trim($data['date']       ?? '');
    $type       = trim($data['type']       ?? 'Maladie');
    $motif      = trim($data['motif']      ?? '');

    if (!$date) {
        echo json_encode(['success'=>false, 'message'=>'La date est obligatoire']);
        exit();
    }

    try {
        $pdo->beginTransaction();

        // Vérifier doublon
        $check = $pdo->prepare("SELECT id FROM absences WHERE personnel_id = ? AND date_absence = ?");
        $check->execute([$personnel_id, $date]);
        if ($check->fetch()) {
            $pdo->rollBack();
            echo json_encode(['success'=>false, 'message'=>'Une absence est déjà enregistrée pour cette date']);
            exit();
        }

        // Insérer l'absence
        $stmt = $pdo->prepare("
            INSERT INTO absences (personnel_id, date_absence, type_absence, motif, justifie)
            VALUES (?, ?, ?, ?, 'Non')
        ");
        $stmt->execute([$personnel_id, $date, $type, $motif]);
        $absence_id = $pdo->lastInsertId();

        // Notification admin
        $stmt_p = $pdo->prepare("SELECT nom, prenom FROM personnel WHERE id = ?");
        $stmt_p->execute([$personnel_id]);
        $emp = $stmt_p->fetch();
        $nom_complet = $emp['prenom'] . ' ' . $emp['nom'];
        $date_fmt = date('d/m/Y', strtotime($date));

        $msg = "Absence déclarée par $nom_complet le $date_fmt — Motif : $type";
        $stmt_n = $pdo->prepare("
            INSERT INTO notifications (destinataire_role, personnel_id, type, message, absence_id, lu)
            VALUES ('admin', ?, 'absence_declaree', ?, ?, 0)
        ");
        $stmt_n->execute([$personnel_id, $msg, $absence_id]);

        $pdo->commit();
        echo json_encode(['success'=>true, 'message'=>'Absence déclarée. L\'admin en sera informé.', 'absence_id'=>$absence_id]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success'=>false, 'message'=>'Erreur : '.$e->getMessage()]);
    }
    exit();
}

// ========== STATS ABSENCES ==========
if ($action === 'stats') {
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN justifie='Oui' THEN 1 ELSE 0 END) AS justifiees,
            SUM(CASE WHEN justifie='Non' THEN 1 ELSE 0 END) AS non_justifiees,
            SUM(CASE WHEN MONTH(date_absence)=MONTH(NOW()) AND YEAR(date_absence)=YEAR(NOW()) THEN 1 ELSE 0 END) AS ce_mois
        FROM absences
        WHERE personnel_id = ?
          AND YEAR(date_absence) = YEAR(NOW())
    ");
    $stmt->execute([$personnel_id]);
    echo json_encode(['success'=>true, 'stats'=>$stmt->fetch(PDO::FETCH_ASSOC)]);
    exit();
}

echo json_encode(['success'=>false, 'message'=>'Action inconnue : '.$action]);
?>