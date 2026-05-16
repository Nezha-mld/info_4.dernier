<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false, 'message'=>'Non authentifié']);
    exit();
}

require_once 'db.php';

// Récupérer les infos de l'enseignant
$stmt = $pdo->prepare("SELECT p.id, p.nom, p.prenom, p.grade, p.echelon, p.salaire_base, u.email FROM personnel p JOIN utilisateurs u ON p.user_id = u.id WHERE p.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$enseignant = $stmt->fetch();

if (!$enseignant) {
    echo json_encode(['success'=>false, 'message'=>'Profil non trouvé']);
    exit();
}

$personnel_id = $enseignant['id'];
$action = $_GET['action'] ?? '';

// Créer le dossier documents s'il n'existe pas
if (!is_dir('documents')) {
    mkdir('documents', 0777, true);
}

// Fonction pour générer le PDF
function generatePDF($content, $filename) {
    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>' . basename($filename, '.pdf') . '</title>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                margin: 40px; 
                padding: 20px;
            }
            .header { 
                text-align: center; 
                margin-bottom: 30px; 
                border-bottom: 2px solid #2563eb;
                padding-bottom: 20px;
            }
            .header h1 { 
                color: #2563eb; 
                margin: 0; 
                font-size: 24px;
            }
            .header p { 
                color: #666; 
                margin: 5px 0; 
            }
            .content { 
                margin: 20px 0; 
                line-height: 1.6; 
                font-size: 14px;
            }
            .footer { 
                margin-top: 50px; 
                text-align: center; 
                font-size: 12px; 
                color: #999; 
                border-top: 1px solid #ddd; 
                padding-top: 20px; 
            }
            .signature { 
                margin-top: 40px; 
            }
            .signature-line { 
                width: 200px; 
                border-top: 1px solid #000; 
                margin-top: 40px; 
            }
            table { 
                width: 100%; 
                border-collapse: collapse; 
                margin: 15px 0;
            }
            th, td { 
                border: 1px solid #ddd; 
                padding: 8px; 
                text-align: left; 
            }
            th { 
                background: #f0f0f0; 
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>🏛️ Université Oran 1 - Ahmed Ben Bella</h1>
            <p>Direction des Ressources Humaines</p>
        </div>
        <div class="content">
            ' . $content . '
        </div>
        <div class="footer">
            Fait à Oran, le ' . date('d/m/Y') . ' à ' . date('H:i') . '<br>
            Document généré automatiquement par <strong>UniRH</strong>
        </div>
    </body>
    </html>';
    
    file_put_contents($filename, $html);
    return $filename;
}

// Fonction pour forcer le téléchargement
function forceDownload($filepath) {
    if (file_exists($filepath)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($filepath) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit();
    } else {
        echo json_encode(['success'=>false, 'message'=>'Fichier non trouvé']);
        exit();
    }
}

// ========== GÉNÉRER ATTESTATION DE TRAVAIL ==========
if ($action === 'attestation_travail') {
    $content = '
        <h2>ATTESTATION DE TRAVAIL</h2>
        <p>Je soussigné(e), Directeur des Ressources Humaines de l\'Université Oran 1, atteste que :</p>
        <p><strong>M./Mme ' . htmlspecialchars($enseignant['prenom'] . ' ' . $enseignant['nom']) . '</strong></p>
        <p>est employé(e) en qualité de <strong>' . htmlspecialchars($enseignant['grade'] ?? 'Enseignant') . '</strong> au sein de notre établissement depuis le ' . date('d/m/Y', strtotime('-3 years')) . '.</p>
        <p>La présente attestation lui est délivrée pour faire valoir ce que de droit.</p>
        <div class="signature">
            <p>Le Directeur des RH</p>
            <div class="signature-line"></div>
        </div>
    ';
    
    $filename = "documents/attestation_travail_{$personnel_id}.pdf";
    generatePDF($content, $filename);
    forceDownload($filename);
    exit();
}

// ========== GÉNÉRER ATTESTATION DE SERVICE ==========
if ($action === 'attestation_service') {
    $content = '
        <h2>ATTESTATION DE SERVICE ENSEIGNANT</h2>
        <p>Je soussigné(e), Directeur des Ressources Humaines de l\'Université Oran 1, certifie que :</p>
        <p><strong>M. ' . htmlspecialchars($enseignant['prenom'] . ' ' . $enseignant['nom']) . '</strong></p>
        <p>est enseignant-chercheur au département d\'Informatique, avec le grade de <strong>' . htmlspecialchars($enseignant['grade'] ?? 'Maître de Conférences') . '</strong>.</p>
        <p>Il/Elle assure un service d\'enseignement de 256 heures annuelles et encadre actuellement 2 doctorant(s).</p>
        <p>La présente attestation lui est délivrée pour servir et valoir ce que de droit.</p>
        <div class="signature">
            <p>Le Directeur des RH</p>
            <div class="signature-line"></div>
        </div>
    ';
    
    $filename = "documents/attestation_service_{$personnel_id}.pdf";
    generatePDF($content, $filename);
    forceDownload($filename);
    exit();
}

// ========== GÉNÉRER RELEVÉ DES CONGÉS ==========
if ($action === 'releve_conges') {
    $stmt = $pdo->prepare("SELECT type_conge, date_debut, date_fin, motif, CASE statut WHEN 'valide' THEN 'Accepté' WHEN 'refuse' THEN 'Refusé' ELSE 'En attente' END as statut FROM conges WHERE personnel_id = ? ORDER BY date_debut DESC");
    $stmt->execute([$personnel_id]);
    $conges = $stmt->fetchAll();
    
    $congesHtml = '';
    if (count($conges) > 0) {
        $congesHtml = '<table><tr><th>Type</th><th>Début</th><th>Fin</th><th>Statut</th></tr>';
        foreach ($conges as $c) {
            $congesHtml .= '<tr>
                <td>' . htmlspecialchars($c['type_conge']) . '</td>
                <td>' . date('d/m/Y', strtotime($c['date_debut'])) . '</td>
                <td>' . date('d/m/Y', strtotime($c['date_fin'])) . '</td>
                <td>' . htmlspecialchars($c['statut']) . '</td>
            </tr>';
        }
        $congesHtml .= '</table>';
    } else {
        $congesHtml = '<p>Aucune demande de congé enregistrée</p>';
    }
    
    $content = '
        <h2>RELEVÉ DES CONGÉS</h2>
        <p><strong>Employé :</strong> ' . htmlspecialchars($enseignant['prenom'] . ' ' . $enseignant['nom']) . '</p>
        ' . $congesHtml . '
    ';
    
    $filename = "documents/releve_conges_{$personnel_id}.pdf";
    generatePDF($content, $filename);
    forceDownload($filename);
    exit();
}

// ========== GÉNÉRER ORDRE DE MISSION ==========
if ($action === 'ordre_mission') {
    $content = '
        <h2>ORDRE DE MISSION</h2>
        <p>Le Directeur de l\'Université Oran 1 donne mission à :</p>
        <p><strong>' . htmlspecialchars($enseignant['prenom'] . ' ' . $enseignant['nom']) . '</strong></p>
        <p>Grade : <strong>' . htmlspecialchars($enseignant['grade'] ?? 'Enseignant') . '</strong></p>
        <p>Ayant pour objet : <strong>Participation à une conférence scientifique / Formation / Réunion de travail</strong></p>
        <p>La présente mission est valable pour la période du <strong>' . date('d/m/Y') . '</strong> au <strong>' . date('d/m/Y', strtotime('+3 days')) . '</strong>.</p>
        <div class="signature">
            <p>Le Directeur de l\'Université</p>
            <div class="signature-line"></div>
        </div>
    ';
    
    $filename = "documents/ordre_mission_{$personnel_id}.pdf";
    generatePDF($content, $filename);
    forceDownload($filename);
    exit();
}

// ========== GÉNÉRER CERTIFICAT DE PRÉSENCE ==========
if ($action === 'certificat_presence') {
    $content = '
        <h2>CERTIFICAT DE PRÉSENCE</h2>
        <p>Je soussigné(e), Directeur des Ressources Humaines de l\'Université Oran 1, certifie que :</p>
        <p><strong>' . htmlspecialchars($enseignant['prenom'] . ' ' . $enseignant['nom']) . '</strong></p>
        <p>a bien participé aux activités pédagogiques et de recherche du département <strong>Informatique</strong> pour l\'année universitaire ' . date('Y') . '/' . (date('Y')+1) . '.</p>
        <p>La présente attestation lui est délivrée pour servir et valoir ce que de droit.</p>
        <div class="signature">
            <p>Le Directeur des RH</p>
            <div class="signature-line"></div>
        </div>
    ';
    
    $filename = "documents/certificat_presence_{$personnel_id}.pdf";
    generatePDF($content, $filename);
    forceDownload($filename);
    exit();
}

// ========== GÉNÉRER FICHE DE PAIE ==========
if ($action === 'fiche_paie') {
    $id = intval($_GET['id'] ?? 0);
    
    $stmt = $pdo->prepare("SELECT f.*, 
        CASE f.mois 
            WHEN 1 THEN 'Janvier' WHEN 2 THEN 'Février' WHEN 3 THEN 'Mars' 
            WHEN 4 THEN 'Avril' WHEN 5 THEN 'Mai' WHEN 6 THEN 'Juin' 
            WHEN 7 THEN 'Juillet' WHEN 8 THEN 'Août' WHEN 9 THEN 'Septembre' 
            WHEN 10 THEN 'Octobre' WHEN 11 THEN 'Novembre' WHEN 12 THEN 'Décembre' 
        END as mois_nom
        FROM fiches_paie f WHERE f.id = ? AND f.personnel_id = ?");
    $stmt->execute([$id, $personnel_id]);
    $fiche = $stmt->fetch();
    
    if (!$fiche) {
        echo json_encode(['success'=>false, 'message'=>'Fiche non trouvée']);
        exit();
    }
    
    $net = $fiche['salaire_base_reel'] + $fiche['primes'] - $fiche['retenues'] - ($fiche['cotisations'] ?? 0);
    
    $content = '
        <h2>FICHE DE PAIE</h2>
        <p><strong>Période :</strong> ' . $fiche['mois_nom'] . ' ' . $fiche['annee'] . '</p>
        <p><strong>Employé :</strong> ' . htmlspecialchars($enseignant['prenom'] . ' ' . $enseignant['nom']) . '</p>
        <p><strong>Grade :</strong> ' . htmlspecialchars($enseignant['grade'] ?? 'Enseignant') . '</p>
        <hr>
        <table>
            <tr><td><strong>Salaire de base</strong></td><td style="text-align:right">' . number_format($fiche['salaire_base_reel'], 0, ',', ' ') . ' DA</td></tr>
            <tr><td><strong>Primes et indemnités</strong></td><td style="text-align:right; color:#16a34a">+ ' . number_format($fiche['primes'], 0, ',', ' ') . ' DA</td></tr>
            <tr><td><strong>Retenues (absences)</strong></td><td style="text-align:right; color:#dc2626">- ' . number_format($fiche['retenues'], 0, ',', ' ') . ' DA</td></tr>
            <tr><td><strong>Cotisations CNAS</strong></td><td style="text-align:right; color:#dc2626">- ' . number_format($fiche['cotisations'] ?? 0, 0, ',', ' ') . ' DA</td></tr>
            <tr style="background:#d1fae5;"><td><strong>NET À PAYER</strong></td><td style="text-align:right; font-weight:bold;">' . number_format($net, 0, ',', ' ') . ' DA</td></tr>
        </table>
    ';
    
    $filename = "documents/fiche_paie_{$personnel_id}_{$fiche['mois']}_{$fiche['annee']}.pdf";
    generatePDF($content, $filename);
    forceDownload($filename);
    exit();
}

echo json_encode(['success'=>false, 'message'=>'Action inconnue']);
?>