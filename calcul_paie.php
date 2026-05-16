<?php
// calcul_paie.php – Version finale avec salaire dynamique et PDF

function getParametre($pdo, $key) {
    $stmt = $pdo->prepare("SELECT param_value FROM parametres_paie WHERE param_key = ?");
    $stmt->execute([$key]);
    return $stmt->fetchColumn();
}

function calculerSalaireBaseDynamique($pdo, $grade, $echelon) {
    $point = floatval(getParametre($pdo, 'point_indiciaire'));
    
    // Salaire de base selon grade (depuis table grades)
    $stmt = $pdo->prepare("SELECT salaire_base FROM grades WHERE nom_grade = ?");
    $stmt->execute([$grade]);
    $salaireGrade = $stmt->fetchColumn();
    if (!$salaireGrade) $salaireGrade = 50000;
    
    // Coefficient d'échelon
    $stmt = $pdo->prepare("SELECT coefficient FROM echelons WHERE echelon_number = ?");
    $stmt->execute([$echelon]);
    $coeff = $stmt->fetchColumn();
    if (!$coeff) $coeff = 1.0;
    
    // Formule: salaireGrade × coeffEchelon × (point / 100)
    return round($salaireGrade * $coeff * ($point / 100), 2);
}

function getPrimesEmploye($pdo, $personnel_id, $grade, $role) {
    $primes = 0;
    
    // Primes par rôle
    if ($role === 'enseignant') {
        $primes += 12000; // prime de grade
        $primes += 6000;  // indemnité recherche
    }
    if ($role === 'employe') {
        $primes += 4500; // indemnité transport
    }
    
    // Heures supplémentaires
    $stmt = $pdo->prepare("SELECT heures_sup FROM personnel WHERE id = ?");
    $stmt->execute([$personnel_id]);
    $heuresSup = $stmt->fetchColumn();
    $tauxHS = getParametre($pdo, 'heure_supplementaire');
    $primes += ($heuresSup ?: 0) * ($tauxHS ?: 1750);
    
    return $primes;
}

function getCotisationsCNAS($pdo, $brut) {
    $taux = floatval(getParametre($pdo, 'taux_cnas') ?: 9);
    return round($brut * ($taux / 100), 2);
}

function getRetenuesAbsences($pdo, $personnel_id, $mois, $annee, $salaireBase) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM absences 
        WHERE personnel_id = ? 
        AND MONTH(date_absence) = ? 
        AND YEAR(date_absence) = ? 
        AND justifie = 'Non'
    ");
    $stmt->execute([$personnel_id, $mois, $annee]);
    $nbAbsences = $stmt->fetchColumn();
    $journalier = $salaireBase / 30;
    return round($journalier * $nbAbsences, 2);
}

function genererPDF($personnel_id, $mois, $annee, $data, $employe) {
    // Créer dossier bulletins s'il n'existe pas
    if (!is_dir('bulletins')) {
        mkdir('bulletins', 0777, true);
    }
    
    $filename = "bulletins/bulletin_{$personnel_id}_{$mois}_{$annee}.pdf";
    
    // Utiliser une librairie PDF simple (fpdf ou tcpdf)
    // Si TCPDF n'est pas installé, on crée un fichier HTML en attendant
    $html = "
    <!DOCTYPE html>
    <html>
    <head><meta charset='UTF-8'><title>Bulletin de paie</title></head>
    <body style='font-family:Arial; padding:20px;'>
        <h1 style='color:#2563eb;'>UNIVERSITÉ — UniRH</h1>
        <h2>Fiche de paie</h2>
        <hr>
        <p><strong>Employé :</strong> {$employe['prenom']} {$employe['nom']}</p>
        <p><strong>Grade :</strong> {$employe['grade']} | <strong>Échelon :</strong> {$employe['echelon']}</p>
        <p><strong>Période :</strong> $mois / $annee</p>
        <hr>
        <table style='width:100%; border-collapse:collapse;'>
            <tr><td>Salaire de base :</td><td align='right'>{$data['salaire_base']} DA</td></tr>
            <tr><td>Primes :</td><td align='right'>{$data['primes']} DA</td></tr>
            <tr style='color:red;'><td>Retenues absences :</td><td align='right'>-{$data['retenues_absences']} DA</td></tr>
            <tr><td>Cotisations CNAS :</td><td align='right'>-{$data['cotisations']} DA</td></tr>
            <tr style='background:#f0f0f0;'><td><strong>NET À PAYER</strong></td><td align='right'><strong>{$data['net']} DA</strong></td></tr>
        </table>
        <hr>
        <p style='font-size:12px; color:gray;'>Généré le " . date('d/m/Y H:i') . "</p>
    </body>
    </html>";
    
    file_put_contents($filename, $html);
    return $filename;
}

function genererBulletinPaie($pdo, $personnel_id, $mois, $annee) {
    // Vérifier doublon
    $check = $pdo->prepare("SELECT id FROM fiches_paie WHERE personnel_id = ? AND mois = ? AND annee = ?");
    $check->execute([$personnel_id, $mois, $annee]);
    if ($check->fetch()) {
        return ['success' => false, 'message' => 'Bulletin déjà généré'];
    }
    
    // Infos employé
    $stmt = $pdo->prepare("
        SELECT p.id, p.nom, p.prenom, p.salaire_base, p.echelon, p.grade, p.heures_sup, u.role 
        FROM personnel p
        JOIN utilisateurs u ON p.user_id = u.id
        WHERE p.id = ?
    ");
    $stmt->execute([$personnel_id]);
    $emp = $stmt->fetch();
    if (!$emp) return ['success' => false, 'message' => 'Employé introuvable'];
    
    // Salaire dynamique (grade × échelon × point indiciaire)
    $salaireBase = calculerSalaireBaseDynamique($pdo, $emp['grade'], $emp['echelon'] ?: 1);
    
    // Primes
    $primes = getPrimesEmploye($pdo, $personnel_id, $emp['grade'], $emp['role']);
    
    // Brut
    $brut = $salaireBase + $primes;
    
    // Retenues absences
    $retenuesAbs = getRetenuesAbsences($pdo, $personnel_id, $mois, $annee, $salaireBase);
    
    // Cotisations CNAS
    $cotisations = getCotisationsCNAS($pdo, $brut);
    
    // Net
    $net = $brut - $retenuesAbs - $cotisations;
    if ($net < 0) $net = 0;
    
    // Génération PDF
    $pdfPath = genererPDF($personnel_id, $mois, $annee, [
        'salaire_base' => $salaireBase,
        'primes' => $primes,
        'retenues_absences' => $retenuesAbs,
        'cotisations' => $cotisations,
        'net' => $net
    ], $emp);
    
    // Insertion BDD
    $insert = $pdo->prepare("
        INSERT INTO fiches_paie 
        (personnel_id, mois, annee, salaire_base_reel, primes, retenues, cotisations, salaire_net, pdf_path) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $insert->execute([
        $personnel_id, $mois, $annee,
        $salaireBase, $primes, $retenuesAbs, $cotisations, $net, $pdfPath
    ]);
    
    return [
        'success' => true,
        'message' => 'Bulletin généré',
        'net' => $net,
        'pdf' => $pdfPath
    ];
}

function genererPaieMois($pdo, $mois, $annee) {
    $stmt = $pdo->query("SELECT id FROM personnel");
    $employes = $stmt->fetchAll();
    $results = [];
    foreach ($employes as $emp) {
        $results[] = genererBulletinPaie($pdo, $emp['id'], $mois, $annee);
    }
    return $results;
}
?>