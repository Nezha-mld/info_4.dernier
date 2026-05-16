<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { echo json_encode(['success'=>false,'message'=>'Accès refusé.']); exit(); }
require_once 'db.php';
$action = $_GET['action'] ?? '';

if ($action === 'liste') {
    $stmt = $pdo->query("
        SELECT a.id, a.personnel_id AS empId,
               p.nom, p.prenom,
               COALESCE(d.nom_departement,'') AS dept,
               a.date_absence AS date,
               a.type_absence AS type,
               COALESCE(a.motif,'') AS motif,
               a.justifie
        FROM absences a
        JOIN personnel p ON p.id = a.personnel_id
        LEFT JOIN departements d ON d.id = p.departement_id
        ORDER BY a.date_absence DESC
    ");
    echo json_encode(['success'=>true,'absences'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true) ?? [];

if ($action === 'ajouter') {
    $empId   = intval($data['empId'] ?? 0);
    $date    = $data['date']     ?? '';
    $type    = $data['type']     ?? '';
    $motif   = $data['motif']    ?? '';
    $justifie= $data['justifie'] ?? 'Non';
    if (!$empId || !$date || !$type) { echo json_encode(['success'=>false,'message'=>'Champs manquants.']); exit(); }
    try {
        $s = $pdo->prepare("INSERT INTO absences (personnel_id, date_absence, type_absence, motif, justifie) VALUES (?,?,?,?,?)");
        $s->execute([$empId, $date, $type, $motif, $justifie]);
        echo json_encode(['success'=>true,'message'=>'Absence ajoutée.']);
    } catch(PDOException $e){ echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
    exit();
}

if ($action === 'modifier') {
    $id = intval($data['id'] ?? 0);
    $justifie = $data['justifie'] ?? '';
    
    if ($justifie === 'Oui' || $justifie === 'Non') {
        $stmt = $pdo->prepare("UPDATE absences SET justifie = ? WHERE id = ?");
        $stmt->execute([$justifie, $id]);
        echo json_encode(['success'=>true, 'message'=>'Justification mise à jour']);
    } else {
        echo json_encode(['success'=>false, 'message'=>'Valeur invalide']);
    }
    exit();
}

if ($action === 'supprimer') {
    $id = intval($data['id'] ?? 0);
    try {
        $pdo->prepare("DELETE FROM absences WHERE id=?")->execute([$id]);
        echo json_encode(['success'=>true,'message'=>'Absence supprimée.']);
    } catch(PDOException $e){ echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
    exit();
}
echo json_encode(['success'=>false,'message'=>'Action inconnue.']);