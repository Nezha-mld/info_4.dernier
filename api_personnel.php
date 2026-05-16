<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Accès refusé.']);
    exit();
}

require_once 'db.php';

$action = $_GET['action'] ?? '';

// ============================================================
// LISTE
// ============================================================
if ($action === 'liste') {
    $stmt = $pdo->query("
        SELECT p.id, p.nom, p.prenom, p.grade AS poste, 
               d.nom_departement AS dept,
               p.salaire_base AS salaire,
               'Actif' AS statut,
               u.email, u.role
        FROM personnel p
        LEFT JOIN utilisateurs u ON p.user_id = u.id
        LEFT JOIN departements d ON p.departement_id = d.id
        ORDER BY p.nom ASC
    ");
    echo json_encode(['success' => true, 'personnel' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true) ?? [];

// ============================================================
// AJOUTER
// ============================================================
if ($action === 'ajouter') {
    $nom      = trim($data['nom']    ?? '');
    $prenom   = trim($data['prenom'] ?? '');
    $email    = trim($data['email']  ?? '');
    $mdp      = $data['mdp']         ?? '';
    $role     = $data['role']        ?? 'employe';
    $dept     = trim($data['dept']   ?? '');
    $poste    = trim($data['poste']  ?? '');
    $salaire  = floatval($data['salaire'] ?? 0);

    if (!$nom || !$prenom || !$email || !$mdp) {
        echo json_encode(['success' => false, 'message' => 'Champs obligatoires manquants.']);
        exit();
    }

    try {
        // Email déjà utilisé ?
        $check = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email déjà utilisé.']);
            exit();
        }

        // Mot de passe en texte clair (comme ton existant 123456)
        $pdo->beginTransaction();

        // 1. INSERT utilisateurs
        $s1 = $pdo->prepare("INSERT INTO utilisateurs (email, mot_de_passe, role) VALUES (?, ?, ?)");
        $s1->execute([$email, $mdp, $role]);
        $user_id = $pdo->lastInsertId();

        // 2. Trouver departement_id
        $dept_id = null;
        if ($dept) {
            $sd = $pdo->prepare("SELECT id FROM departements WHERE nom_departement = ?");
            $sd->execute([$dept]);
            $row = $sd->fetch();
            $dept_id = $row ? $row['id'] : null;
        }

        // 3. INSERT personnel
        $s2 = $pdo->prepare("INSERT INTO personnel (user_id, nom, prenom, grade, departement_id, salaire_base) VALUES (?, ?, ?, ?, ?, ?)");
        $s2->execute([$user_id, $nom, $prenom, $poste, $dept_id, $salaire]);

        $pdo->commit();

        echo json_encode(['success' => true, 'message' => "Compte créé pour $prenom $nom !"]);

    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Erreur SQL : ' . $e->getMessage()]);
    }
    exit();
}

// ============================================================
// MODIFIER
// ============================================================
if ($action === 'modifier') {
    $id      = intval($data['id']      ?? 0);
    $nom     = trim($data['nom']       ?? '');
    $prenom  = trim($data['prenom']    ?? '');
    $email   = trim($data['email']     ?? '');
    $poste   = trim($data['poste']     ?? '');
    $dept    = trim($data['dept']      ?? '');
    $salaire = floatval($data['salaire'] ?? 0);
    $statut  = $data['statut']         ?? 'Actif';

    if (!$id) { echo json_encode(['success' => false, 'message' => 'ID manquant.']); exit(); }

    try {
        // Trouver departement_id
        $dept_id = null;
        if ($dept) {
            $sd = $pdo->prepare("SELECT id FROM departements WHERE nom_departement = ?");
            $sd->execute([$dept]);
            $row = $sd->fetch();
            $dept_id = $row ? $row['id'] : null;
        }

        $s1 = $pdo->prepare("UPDATE personnel SET nom=?, prenom=?, grade=?, departement_id=?, salaire_base=? WHERE id=?");
        $s1->execute([$nom, $prenom, $poste, $dept_id, $salaire, $id]);

        if ($email) {
            $s2 = $pdo->prepare("UPDATE utilisateurs u JOIN personnel p ON p.user_id = u.id SET u.email=? WHERE p.id=?");
            $s2->execute([$email, $id]);
        }

        echo json_encode(['success' => true, 'message' => 'Employé modifié.']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur SQL : ' . $e->getMessage()]);
    }
    exit();
}

// ============================================================
// SUPPRIMER
// ============================================================
if ($action === 'supprimer') {
    $id = intval($data['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false, 'message' => 'ID manquant.']); exit(); }

    try {
        $s = $pdo->prepare("SELECT user_id FROM personnel WHERE id = ?");
        $s->execute([$id]);
        $row = $s->fetch();

        $pdo->prepare("DELETE FROM personnel WHERE id = ?")->execute([$id]);
        if ($row && $row['user_id']) {
            $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?")->execute([$row['user_id']]);
        }

        echo json_encode(['success' => true, 'message' => 'Employé supprimé.']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur SQL : ' . $e->getMessage()]);
    }
    exit();
}

echo json_encode(['success' => false, 'message' => "Action inconnue : $action"]);