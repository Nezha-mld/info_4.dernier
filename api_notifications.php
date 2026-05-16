<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false, 'message'=>'Non authentifié']);
    exit();
}

require_once 'db.php';

$role = $_SESSION['role'];
$action = $_GET['action'] ?? '';

function getPersonnelId($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT id FROM personnel WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $row = $stmt->fetch();
    return $row ? $row['id'] : null;
}

// ========== LISTER LES NOTIFICATIONS ==========
if ($action === 'liste') {
    if ($role === 'admin') {
        $stmt = $pdo->prepare("
            SELECT n.*, p.nom, p.prenom
            FROM notifications n
            JOIN personnel p ON p.id = n.personnel_id
            WHERE n.destinataire_role = 'admin'
            ORDER BY n.created_at DESC
            LIMIT 50
        ");
        $stmt->execute();
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $non_lues = count(array_filter($notifications, fn($n) => !$n['lu']));
        echo json_encode(['success'=>true, 'notifications'=>$notifications, 'non_lues'=>$non_lues]);
    } else {
        $personnel_id = getPersonnelId($pdo, $_SESSION['user_id']);
        if (!$personnel_id) {
            echo json_encode(['success'=>false, 'message'=>'Profil non trouvé']);
            exit();
        }
        $stmt = $pdo->prepare("
            SELECT * FROM notifications
            WHERE destinataire_role IN ('employe','enseignant') AND personnel_id = ?
            ORDER BY created_at DESC
            LIMIT 30
        ");
        $stmt->execute([$personnel_id]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $non_lues = count(array_filter($notifications, fn($n) => !$n['lu']));
        echo json_encode(['success'=>true, 'notifications'=>$notifications, 'non_lues'=>$non_lues]);
    }
    exit();
}

// ========== MARQUER UNE NOTIFICATION COMME LUE ==========
if ($action === 'marquer_lu') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0);
    if ($role === 'admin') {
        $pdo->prepare("UPDATE notifications SET lu = 1 WHERE id = ? AND destinataire_role = 'admin'")->execute([$id]);
    } else {
        $personnel_id = getPersonnelId($pdo, $_SESSION['user_id']);
        if ($personnel_id) {
            $pdo->prepare("UPDATE notifications SET lu = 1 WHERE id = ? AND destinataire_role IN ('employe','enseignant') AND personnel_id = ?")->execute([$id, $personnel_id]);
        }
    }
    echo json_encode(['success'=>true]);
    exit();
}

// ========== ADMIN : RÉPONDRE À UN CONGÉ ==========
if ($action === 'repondre_conge' && $role === 'admin') {
    $data = json_decode(file_get_contents('php://input'), true);
    $conge_id = intval($data['conge_id'] ?? 0);
    $decision = $data['decision'] ?? '';
    $motif_refus = trim($data['motif_refus'] ?? '');

    if (!$conge_id || !in_array($decision, ['valide','refuse'])) {
        echo json_encode(['success'=>false, 'message'=>'Données invalides']);
        exit();
    }

    try {
        $pdo->beginTransaction();

        // Mise à jour du congé
        $stmt = $pdo->prepare("UPDATE conges SET statut = ?, motif_refus = ? WHERE id = ?");
        $stmt->execute([$decision, $motif_refus, $conge_id]);

        // Récupérer les infos du congé et le rôle de l'utilisateur
        $stmt = $pdo->prepare("
            SELECT c.personnel_id, p.user_id, p.nom, p.prenom, c.type_conge, c.date_debut, c.date_fin,
                   u.role
            FROM conges c
            JOIN personnel p ON p.id = c.personnel_id
            JOIN utilisateurs u ON u.id = p.user_id
            WHERE c.id = ?
        ");
        $stmt->execute([$conge_id]);
        $conge = $stmt->fetch();

        if ($conge) {
            $label = $decision === 'valide' ? 'acceptée' : 'refusée';
            $message = "Votre demande de congé ({$conge['type_conge']}) du {$conge['date_debut']} au {$conge['date_fin']} a été $label";
            if ($decision === 'refuse' && $motif_refus) $message .= " — Motif : $motif_refus";

            // Déterminer le destinataire en fonction du rôle réel
            $destinataire = ($conge['role'] === 'enseignant') ? 'enseignant' : 'employe';

            // Insérer la notification pour l'utilisateur (employé ou enseignant)
            $stmt2 = $pdo->prepare("
                INSERT INTO notifications (destinataire_role, personnel_id, type, message, conge_id, lu)
                VALUES (?, ?, 'conge_resultat', ?, ?, 0)
            ");
            $stmt2->execute([$destinataire, $conge['personnel_id'], $message, $conge_id]);

            // Marquer les notifications admin correspondantes comme lues
            $pdo->prepare("UPDATE notifications SET lu = 1 WHERE conge_id = ? AND destinataire_role = 'admin'")->execute([$conge_id]);
        }

        $pdo->commit();
        echo json_encode(['success'=>true, 'message'=>'Réponse envoyée']);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
    }
    exit();
}

// ========== ADMIN : RÉPONDRE À UNE ABSENCE ==========
if ($action === 'repondre_absence' && $role === 'admin') {
    $data = json_decode(file_get_contents('php://input'), true);
    $absence_id = intval($data['absence_id'] ?? 0);
    $justifie = $data['justifie'] ?? '';
    $motif_refus = trim($data['motif_refus'] ?? '');

    if (!$absence_id || !in_array($justifie, ['Oui','Non'])) {
        echo json_encode(['success'=>false, 'message'=>'Données invalides']);
        exit();
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("UPDATE absences SET justifie = ? WHERE id = ?");
        $stmt->execute([$justifie, $absence_id]);

        $stmt = $pdo->prepare("
            SELECT a.personnel_id, p.nom, p.prenom, a.date_absence, a.type_absence, u.role
            FROM absences a
            JOIN personnel p ON p.id = a.personnel_id
            JOIN utilisateurs u ON u.id = p.user_id
            WHERE a.id = ?
        ");
        $stmt->execute([$absence_id]);
        $absence = $stmt->fetch();

        if ($absence) {
            $label = $justifie === 'Oui' ? 'justifiée' : 'non justifiée';
            $message = "Votre absence du {$absence['date_absence']} ({$absence['type_absence']}) a été marquée comme $label";
            if ($justifie === 'Non' && $motif_refus) $message .= " — Remarque : $motif_refus";

            $destinataire = ($absence['role'] === 'enseignant') ? 'enseignant' : 'employe';

            $stmt2 = $pdo->prepare("
                INSERT INTO notifications (destinataire_role, personnel_id, type, message, absence_id, lu)
                VALUES (?, ?, 'absence_resultat', ?, ?, 0)
            ");
            $stmt2->execute([$destinataire, $absence['personnel_id'], $message, $absence_id]);

            $pdo->prepare("UPDATE notifications SET lu = 1 WHERE absence_id = ? AND destinataire_role = 'admin'")->execute([$absence_id]);
        }

        $pdo->commit();
        echo json_encode(['success'=>true, 'message'=>'Absence mise à jour']);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
    }
    exit();
}

// ========== ADMIN : TOUT LIRE ==========
if ($action === 'tout_lire' && $role === 'admin') {
    $pdo->prepare("UPDATE notifications SET lu = 1 WHERE destinataire_role = 'admin'")->execute();
    echo json_encode(['success'=>true]);
    exit();
}

echo json_encode(['success'=>false, 'message'=>'Action inconnue']);
?>