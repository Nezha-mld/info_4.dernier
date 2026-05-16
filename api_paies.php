<?php
require_once 'calcul_paie.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    echo json_encode(['success'=>false,'message'=>'Accès refusé.']); 
    exit(); 
}

require_once 'db.php';
$action = $_GET['action'] ?? '';

$MOIS = ['','Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];

// ========== ACTION : LISTER LES FICHES ==========
if ($action === 'liste') {
    $stmt = $pdo->query("
        SELECT f.id, f.personnel_id AS empId,
               p.nom, p.prenom,
               COALESCE(d.nom_departement,'') AS dept,
               u.email,
               f.mois, f.annee,
               f.salaire_base_reel AS base,
               f.primes,
               f.retenues,
               f.cotisations,
               f.salaire_net AS net,
               f.pdf_path,
               'Payé' AS statut
        FROM fiches_paie f
        JOIN personnel p ON p.id = f.personnel_id
        LEFT JOIN departements d ON d.id = p.departement_id
        LEFT JOIN utilisateurs u ON u.id = p.user_id
        ORDER BY f.annee DESC, f.mois DESC
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($rows as &$r){
        $r['mois_nom'] = $MOIS[(int)$r['mois']] ?? $r['mois'];
        $r['base']     = floatval($r['base'] ?? 0);
        $r['primes']   = floatval($r['primes'] ?? 0);
        $r['retenues'] = floatval($r['retenues'] ?? 0);
        $r['cotisations'] = floatval($r['cotisations'] ?? 0);
    }
    echo json_encode(['success'=>true,'paies'=>$rows]);
    exit();
}

// ========== ACTION : GÉNÉRER LA PAIE ==========
if ($action === 'generer_mois') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $mois = intval($data['mois'] ?? date('m'));
    $annee = intval($data['annee'] ?? date('Y'));
    
    $results = genererPaieMois($pdo, $mois, $annee);
    echo json_encode(['success' => true, 'results' => $results]);
    exit();
}

// ========== ACTION : SUPPRIMER UNE FICHE ==========
$data = json_decode(file_get_contents('php://input'), true) ?? [];

if ($action === 'supprimer') {
    $id = intval($data['id'] ?? 0);
    try {
        // Supprimer aussi le fichier PDF si existe
        $stmt = $pdo->prepare("SELECT pdf_path FROM fiches_paie WHERE id = ?");
        $stmt->execute([$id]);
        $pdf = $stmt->fetchColumn();
        if ($pdf && file_exists($pdf)) {
            unlink($pdf);
        }
        $pdo->prepare("DELETE FROM fiches_paie WHERE id=?")->execute([$id]);
        echo json_encode(['success'=>true,'message'=>'Fiche supprimée.']);
    } catch(PDOException $e){ 
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]); 
    }
    exit();
}

echo json_encode(['success'=>false,'message'=>'Action inconnue : ' . $action]);
exit();
?>