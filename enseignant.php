<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniRH — Espace Enseignant</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="enseignant.css">
</head>
<body>

<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require_once 'db.php';

// Récupérer les infos de l'enseignant
$stmt = $pdo->prepare("SELECT p.id, p.nom, p.prenom, p.grade, p.echelon, p.salaire_base, p.heures_sup, u.email FROM personnel p JOIN utilisateurs u ON p.user_id = u.id WHERE p.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$enseignant = $stmt->fetch();
$personnel_id = $enseignant['id'];

// Stats Dashboard
$stmt = $pdo->prepare("SELECT SUM(DATEDIFF(date_fin, date_debut)+1) as pris FROM conges WHERE personnel_id = ? AND statut = 'valide' AND YEAR(date_debut) = YEAR(NOW())");
$stmt->execute([$personnel_id]);
$pris = $stmt->fetchColumn() ?: 0;
$conges_restants = max(0, 25 - $pris);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM absences WHERE personnel_id = ? AND MONTH(date_absence) = MONTH(NOW()) AND YEAR(date_absence) = YEAR(NOW())");
$stmt->execute([$personnel_id]);
$absences_mois = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT salaire_net, mois, annee FROM fiches_paie WHERE personnel_id = ? ORDER BY annee DESC, mois DESC LIMIT 1");
$stmt->execute([$personnel_id]);
$dernier_bulletin = $stmt->fetch();

// Récupérer les congés
$stmt = $pdo->prepare("SELECT id, type_conge as type, date_debut as debut, date_fin as fin, DATEDIFF(date_fin, date_debut)+1 as jours, motif, CASE statut WHEN 'valide' THEN 'Accepté' WHEN 'refuse' THEN 'Refusé' ELSE 'En attente' END as statut FROM conges WHERE personnel_id = ? ORDER BY date_debut DESC");
$stmt->execute([$personnel_id]);
$mesConges = $stmt->fetchAll();

// Récupérer les absences
$stmt = $pdo->prepare("SELECT id, date_absence as date, type_absence as type, motif, justifie FROM absences WHERE personnel_id = ? ORDER BY date_absence DESC");
$stmt->execute([$personnel_id]);
$mesAbsences = $stmt->fetchAll();

// Récupérer les bulletins
$stmt = $pdo->prepare("SELECT f.*, 
    CASE f.mois 
        WHEN 1 THEN 'Janvier' WHEN 2 THEN 'Février' WHEN 3 THEN 'Mars' 
        WHEN 4 THEN 'Avril' WHEN 5 THEN 'Mai' WHEN 6 THEN 'Juin' 
        WHEN 7 THEN 'Juillet' WHEN 8 THEN 'Août' WHEN 9 THEN 'Septembre' 
        WHEN 10 THEN 'Octobre' WHEN 11 THEN 'Novembre' WHEN 12 THEN 'Décembre' 
    END as mois_nom
    FROM fiches_paie f WHERE f.personnel_id = ? ORDER BY f.annee DESC, f.mois DESC");
$stmt->execute([$personnel_id]);
$bulletins = $stmt->fetchAll();
?>

<div class="overlay-mobile" id="overlayMobile" onclick="closeSidebar()"></div>

<!-- HEADER -->
<header class="main-header">
    <div class="header-container">
        <div style="display:flex;align-items:center;gap:16px">
            <div class="menu-toggle" id="menuToggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></div>
            <a class="logo-wrapper" href="#"><span class="logo-text">UniRH</span><span style="font-size:0.7rem;background:var(--purple-light);color:var(--purple);padding:2px 8px;border-radius:99px;font-weight:700;margin-left:4px">Enseignant</span></a>
        </div>
        <div class="header-right">
            <button class="icon-btn" id="langToggle" onclick="toggleLang()" style="width:auto;padding:0 12px;font-size:.78rem;font-weight:700;gap:4px;"><i class="fas fa-globe"></i><span id="langIcon">FR</span></button>
            <button class="icon-btn" id="darkBtn" onclick="toggleDark()"><i class="fas fa-moon" id="darkBtnIcon"></i></button>
            <div class="notif-btn" onclick="toggleNotif()"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg><div class="notif-dot"></div></div>
        </div>
    </div>
</header>

<!-- NOTIFICATION PANEL -->
<div class="notif-panel" id="notifPanel">
    <div class="notif-header">Notifications <span class="notif-close" onclick="toggleNotif()">✕</span></div>
    <div class="notif-entry"><span class="notif-entry-icon">✅</span><div>Votre congé a été approuvé.</div></div>
    <div class="notif-entry"><span class="notif-entry-icon">📄</span><div>Bulletin disponible.</div></div>
</div>

<!-- APP BODY -->
<div class="app-body">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-user-block">
            <div class="sidebar-avatar-wrap">
                <div class="sidebar-avatar-txt" id="sidebarAvatarTxt"><?php echo strtoupper(substr($enseignant['prenom'],0,1).substr($enseignant['nom'],0,1)); ?></div>
                <img id="sidebarAvatarImg" src="" alt="" style="display:none;width:44px;height:44px;border-radius:50%;object-fit:cover;">
            </div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name"><?php echo htmlspecialchars($enseignant['prenom'] . ' ' . $enseignant['nom']); ?></div>
                <div><span class="online-dot"></span><span class="sidebar-user-role"><?php echo htmlspecialchars($enseignant['grade'] ?? 'Enseignant'); ?></span></div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-item active" onclick="showPage('dashboard', this)"><i class="fas fa-home"></i><span>Tableau de bord</span></div>
            <div class="nav-item" onclick="showPage('conges', this)"><i class="fas fa-umbrella-beach"></i><span>Congés & Vacances</span></div>
            <div class="nav-item" onclick="showPage('absences', this)"><i class="fas fa-calendar-times"></i><span>Absences & Pointage</span></div>
            <div class="nav-item" onclick="showPage('paie', this)"><i class="fas fa-file-invoice-dollar"></i><span>Paie & Bulletins</span></div>
            <div class="nav-item" onclick="showPage('docs', this)"><i class="fas fa-folder-open"></i><span>Mes Documents</span></div>
            <div class="nav-item" onclick="showPage('profil', this)"><i class="fas fa-user-circle"></i><span>Mon Profil</span></div>
            <div class="nav-item" onclick="showPage('securite', this)"><i class="fas fa-shield-alt"></i><span>Sécurité</span></div>
        </nav>
        <button class="sidebar-deconnexion" onclick="confirmLogout()"><i class="fas fa-sign-out-alt"></i> Déconnexion</button>
    </aside>

    <main class="main-content">

        <!-- ===== DASHBOARD ===== -->
        <section class="page active" id="page-dashboard">
            <div class="page-header"><h1>Tableau de bord</h1><p>Bienvenue, <?php echo htmlspecialchars($enseignant['prenom'] . ' ' . $enseignant['nom']); ?> — <?php echo date('d/m/Y'); ?></p></div>
            <div class="stats-grid">
                <div class="stat-card" style="--c: var(--green)"><div class="stat-icon"><i class="fas fa-umbrella-beach"></i></div><div class="stat-value"><?php echo $conges_restants; ?></div><div class="stat-label">Jours congés restants</div><div class="stat-sub">Sur 25 jours — <span><?php echo round(($conges_restants/25)*100); ?>% restants</span></div></div>
                <div class="stat-card" style="--c: var(--orange)"><div class="stat-icon"><i class="fas fa-calendar-times"></i></div><div class="stat-value"><?php echo $absences_mois; ?></div><div class="stat-label">Absences ce mois</div><div class="stat-sub" style="color:var(--green)">Toutes justifiées</div></div>
                <div class="stat-card" style="--c: var(--primary)"><div class="stat-icon"><i class="fas fa-file-invoice-dollar"></i></div><div class="stat-value"><?php echo $dernier_bulletin ? $dernier_bulletin['mois'] . '/' . $dernier_bulletin['annee'] : 'Non généré'; ?></div><div class="stat-label">Prochain bulletin</div></div>
                <div class="stat-card" style="--c: var(--purple)"><div class="stat-icon"><i class="fas fa-flask"></i></div><div class="stat-value"><?php echo $dernier_bulletin ? number_format($dernier_bulletin['salaire_net'], 0, ',', ' ') . ' DA' : '0 DA'; ?></div><div class="stat-label">Dernier salaire net</div></div>
            </div>
            <div class="section-title"><i class="fas fa-history"></i> Activité récente</div>
<div class="white-card one-col" id="recentActivityContainer">
    <div style="text-align:center;padding:20px;color:var(--text-muted)">
        <i class="fas fa-spinner fa-spin"></i> Chargement...
    </div>
</div>
            <div class="two-col">
                <div><div class="section-title"><i class="fas fa-calendar-alt"></i> Calendrier — <?php echo date('F Y'); ?></div><div class="white-card"><div class="cal-header"><h3><?php echo date('F Y'); ?></h3></div><div class="cal-grid" id="calGrid"></div><div style="display:flex;gap:12px;margin-top:14px;font-size:0.75rem"><span><span style="width:10px;height:10px;border-radius:50%;background:var(--primary);display:inline-block"></span>Aujourd'hui</span><span><span style="width:10px;height:10px;border-radius:50%;background:var(--green);display:inline-block"></span>Congé approuvé</span><span><span style="width:10px;height:10px;border-radius:50%;background:var(--orange);display:inline-block"></span>En attente</span></div></div></div>
                <div><div class="section-title"><i class="fas fa-chart-bar"></i> Présence — 10 derniers jours</div><div class="white-card"><canvas id="presenceChart" style="width:100%;max-height:200px"></canvas></div></div>
            </div>
        </section>

        <!-- ===== CONGÉS & VACANCES ===== -->
        <section class="page" id="page-conges">
            <div class="page-header" style="display:flex;justify-content:space-between;flex-wrap:wrap"><div><h1>Congés & Vacances scolaires</h1><p>Solde disponible : <b style="color:var(--green)"><?php echo $conges_restants; ?> jours</b> sur 25</p></div><button class="btn btn-primary" onclick="openCongeModal()"><i class="fas fa-plus"></i> Demander un congé</button></div>
            <div class="white-card" style="margin-bottom:24px;padding:20px 24px"><div style="display:flex;justify-content:space-between"><div><div style="font-weight:700">Solde de congés annuels</div><div style="font-size:0.8rem;color:var(--text-muted)">Exercice <?php echo date('Y'); ?></div></div><div><span style="font-size:1.8rem;font-weight:800;color:var(--green)"><?php echo $conges_restants; ?></span><span style="font-size:0.85rem;color:var(--text-muted)"> / 25 jours</span></div></div><div style="height:10px;background:var(--bg-very-light);border-radius:99px;margin-top:10px"><div style="height:100%;width:<?php echo ($conges_restants/25)*100; ?>%;background:linear-gradient(90deg,var(--green),#34d399);border-radius:99px"></div></div></div>
            <div class="section-title"><i class="fas fa-graduation-cap" style="color:var(--purple)"></i> Vacances scolaires 2025–2026</div>
            <div class="white-card" style="margin-bottom:24px"><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px"><div class="vacance-card" style="--vc:var(--orange)"><div class="vacance-icon"><i class="fas fa-leaf"></i></div><div class="vacance-label">Vacances d'automne</div><div class="vacance-dates">25 oct. – 3 nov. 2025</div><span class="badge" style="background:var(--orange-light);color:var(--orange)">Passé</span></div><div class="vacance-card" style="--vc:#3b82f6"><div class="vacance-icon"><i class="fas fa-snowflake"></i></div><div class="vacance-label">Vacances d'hiver</div><div class="vacance-dates">27 déc. 2025 – 4 jan. 2026</div><span class="badge" style="background:#dbeafe;color:#3b82f6">Passé</span></div><div class="vacance-card" style="--vc:var(--green)"><div class="vacance-icon"><i class="fas fa-seedling"></i></div><div class="vacance-label">Vacances de printemps</div><div class="vacance-dates">28 mars – 6 avr. 2026</div><span class="badge" style="background:var(--green-light);color:var(--green)">À venir</span></div><div class="vacance-card" style="--vc:var(--primary)"><div class="vacance-icon"><i class="fas fa-sun"></i></div><div class="vacance-label">Vacances d'été</div><div class="vacance-dates">20 juin – 31 août 2026</div><span class="badge" style="background:var(--primary-light);color:var(--primary)">À venir</span></div></div></div>
            <div class="section-title"><i class="fas fa-list"></i> Historique des demandes</div>
            <div class="table-wrapper"><table id="congesTable"><thead><tr><th>Type</th><th>Du</th><th>Au</th><th>Durée</th><th>Statut</th><th>Motif</th></tr></thead><tbody><?php foreach($mesConges as $conge): ?><tr><td><?php echo htmlspecialchars($conge['type']); ?></td><td><?php echo date('d/m/Y', strtotime($conge['debut'])); ?></td><td><?php echo date('d/m/Y', strtotime($conge['fin'])); ?></td><td><?php echo $conge['jours']; ?> jour(s)</span></td><td><span class="badge <?php echo $conge['statut'] === 'Accepté' ? 'badge-approved' : ($conge['statut'] === 'Refusé' ? 'badge-rejected' : 'badge-pending'); ?>"><?php echo $conge['statut']; ?></span></td><td><?php echo htmlspecialchars($conge['motif'] ?? '-'); ?></td></tr><?php endforeach; ?><?php if(empty($mesConges)): ?><tr><td colspan="6" style="text-align:center">Aucune demande de congé</span></span><?php endif; ?></tbody></table></div>
        </section>

        <!-- ===== ABSENCES & POINTAGE ===== -->
        <section class="page" id="page-absences">
            <div class="page-header"><h1>Absences & Pointage</h1><p>Suivi de présence — <?php echo date('F Y'); ?></p></div>
            
            <div style="display:flex; justify-content:flex-end; margin-bottom:15px;">
                <button class="btn btn-primary" onclick="openAbsenceModal()" style="background:var(--orange); border-color:var(--orange);">
                    <i class="fas fa-plus-circle"></i> Déclarer une absence
                </button>
            </div>
            
            <div class="stats-grid"><div class="stat-card"><div class="stat-icon"><i class="fas fa-check-circle"></i></div><div class="stat-value"><?php echo count($mesAbsences); ?></div><div class="stat-label">Total absences</div></div><div class="stat-card"><div class="stat-icon"><i class="fas fa-calendar-times"></i></div><div class="stat-value"><?php echo count(array_filter($mesAbsences, fn($a) => $a['justifie'] === 'Non')); ?></div><div class="stat-label">Non justifiées</div></div><div class="stat-card"><div class="stat-icon"><i class="fas fa-clock"></i></div><div class="stat-value"><?php echo count($mesAbsences) > 0 ? round((count(array_filter($mesAbsences, fn($a) => $a['justifie'] === 'Oui')) / count($mesAbsences)) * 100) : 100; ?>%</div><div class="stat-label">Taux de présence</div></div><div class="stat-card"><div class="stat-icon"><i class="fas fa-user-check"></i></div><div class="stat-value">0</div><div class="stat-label">Retards</div></div></div>
            
            <div class="white-card pointage-sticky" style="margin-bottom:24px"><div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap"><div><div style="display:flex;align-items:center;gap:10px"><span>📍 Pointage du jour</span><span id="pointageStatus" style="font-size:0.7rem;padding:3px 10px;border-radius:20px;background:rgba(255,255,255,0.15)">En attente</span></div><div style="display:flex;gap:24px"><span>Entrée : <b id="heureEntree">—</b></span><span>Sortie : <b id="heureSortie">—</b></span><span>Temps : <b id="tempsTotal">—</b></span></div></div><button class="btn" id="btnPointage" style="background:rgba(255,255,255,0.2);color:#fff" onclick="doPointage()"><i class="fas fa-sign-in-alt" id="iconPointage"></i> <span id="txtPointage">Pointer entrée</span></button></div></div>
            
            <div class="section-title"><i class="fas fa-list-alt"></i> Historique des absences</div>
            <div class="table-wrapper"><table id="absencesTable"><thead><tr><th>Date</th><th>Type</th><th>Motif</th><th>Statut</th></tr></thead><tbody><?php foreach($mesAbsences as $absence): ?><tr><td><?php echo date('d/m/Y', strtotime($absence['date'])); ?></td><td><?php echo htmlspecialchars($absence['type']); ?></td><td><?php echo htmlspecialchars($absence['motif'] ?? '-'); ?></td><td><span class="badge <?php echo $absence['justifie'] === 'Oui' ? 'badge-approved' : 'badge-rejected'; ?>"><?php echo $absence['justifie'] === 'Oui' ? 'Justifiée' : 'Non justifiée'; ?></span></td></tr><?php endforeach; ?><?php if(empty($mesAbsences)): ?><tr><td colspan="4" style="text-align:center">Aucune absence</span></span><?php endif; ?></tbody></table></div>
        </section>

        <!-- ===== PAIE & BULLETINS ===== -->
        <section class="page" id="page-paie">
            <div class="page-header"><h1>Paie & Bulletins</h1><p>Historique des rémunérations</p></div>
            <div class="stats-grid"><div class="stat-card" style="--c:var(--green)"><div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div><div class="stat-value"><?php echo $dernier_bulletin ? number_format($dernier_bulletin['salaire_net'], 0, ',', ' ') . ' DA' : '0 DA'; ?></div><div class="stat-label">Net à payer — dernier bulletin</div></div><div class="stat-card" style="--c:var(--primary)"><div class="stat-icon"><i class="fas fa-coins"></i></div><div class="stat-value"><?php echo number_format($enseignant['salaire_base'] ?? 0, 0, ',', ' ') . ' DA'; ?></div><div class="stat-label">Salaire de base</div></div><div class="stat-card" style="--c:var(--purple)"><div class="stat-icon"><i class="fas fa-flask"></i></div><div class="stat-value">19 700</div><div class="stat-label">Primes enseignant</div></div></div>
            
            <div class="section-title"><i class="fas fa-file-invoice-dollar"></i> Mes bulletins de paie</div>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;margin-bottom:24px">
                <?php foreach($bulletins as $bulletin): ?>
                <div class="bulletin-card" onclick="downloadFichePaie(<?php echo $bulletin['id']; ?>, '<?php echo $bulletin['mois_nom'] . ' ' . $bulletin['annee']; ?>')">
                    <div class="bulletin-month"><?php echo $bulletin['mois_nom'] . ' ' . $bulletin['annee']; ?></div>
                    <div class="bulletin-amount"><?php echo number_format($bulletin['salaire_net'], 0, ',', ' ') . ' DA'; ?></div>
                    <span class="badge badge-info">PDF</span>
                </div>
                <?php endforeach; ?>
                <?php if(empty($bulletins)): ?>
                <div class="white-card" style="text-align:center;padding:20px;">Aucun bulletin généré</div>
                <?php endif; ?>
            </div>
        </section>

        <!-- ===== MES DOCUMENTS ===== -->
        <section class="page" id="page-docs">
            <div class="page-header"><h1>Mes Documents</h1><p>Attestations, décisions et archives</p></div>
            <div class="two-col">
                <div>
                    <div class="section-title"><i class="fas fa-folder"></i> Documents disponibles</div>
                    <div class="white-card">
                        <div class="doc-item" onclick="downloadDocument('attestation_travail', 'Attestation de travail')">
                            <div class="doc-icon"><i class="fas fa-file-alt"></i></div>
                            <div class="doc-info"><div class="doc-name">Attestation de travail</div><div class="doc-meta">PDF</div></div>
                            <button class="btn btn-outline btn-sm"><i class="fas fa-download"></i></button>
                        </div>
                        <div class="doc-item" onclick="downloadDocument('attestation_service', 'Attestation de service enseignant')">
                            <div class="doc-icon"><i class="fas fa-chalkboard-teacher"></i></div>
                            <div class="doc-info"><div class="doc-name">Attestation de service enseignant</div><div class="doc-meta">PDF</div></div>
                            <button class="btn btn-outline btn-sm"><i class="fas fa-download"></i></button>
                        </div>
                        <div class="doc-item" onclick="downloadDocument('releve_conges', 'Relevé des congés')">
                            <div class="doc-icon"><i class="fas fa-calendar-check"></i></div>
                            <div class="doc-info"><div class="doc-name">Relevé des congés</div><div class="doc-meta">PDF</div></div>
                            <button class="btn btn-outline btn-sm"><i class="fas fa-download"></i></button>
                        </div>
                        <div class="doc-item" onclick="downloadDocument('ordre_mission', 'Ordre de mission')">
                            <div class="doc-icon"><i class="fas fa-plane"></i></div>
                            <div class="doc-info"><div class="doc-name">Ordre de mission</div><div class="doc-meta">PDF</div></div>
                            <button class="btn btn-outline btn-sm"><i class="fas fa-download"></i></button>
                        </div>
                        <div class="doc-item" onclick="downloadDocument('certificat_presence', 'Certificat de présence')">
                            <div class="doc-icon"><i class="fas fa-id-card"></i></div>
                            <div class="doc-info"><div class="doc-name">Certificat de présence</div><div class="doc-meta">PDF</div></div>
                            <button class="btn btn-outline btn-sm"><i class="fas fa-download"></i></button>
                        </div>
                    </div>
                </div>
                <div>
                    <div class="section-title"><i class="fas fa-paper-plane"></i> Demander un document</div>
                    <div class="white-card">
                        <div class="form-group"><label>Type de document</label><select id="docType"><option>Attestation de travail</option><option>Attestation de service enseignant</option><option>Attestation de salaire</option><option>Relevé des congés</option><option>Ordre de mission</option><option>Certificat de présence</option></select></div>
                        <div class="form-group"><label>Destinataire / Objet</label><input type="text" id="docDestinataire" placeholder="Ex : Banque, Consulat..."></div>
                        <div class="form-group"><label>Nombre d'exemplaires</label><select id="docNbExemplaires"><option>1</option><option>2</option><option>3</option></select></div>
                        <div class="form-group"><label>Remarques</label><textarea id="docRemarques" rows="2"></textarea></div>
                        <button class="btn btn-primary" style="width:100%" onclick="submitDocRequest()"><i class="fas fa-paper-plane"></i> Envoyer la demande</button>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===== MON PROFIL ===== -->
        <section class="page" id="page-profil">
            <div class="page-header"><h1>Mon Profil</h1><p>Informations personnelles et académiques</p></div>
            <div class="two-col">
                <div>
                    <div class="section-title"><i class="fas fa-id-card"></i> Identité</div>
                    <div class="white-card" style="text-align:center;padding:28px">
                        <div class="profil-avatar-wrap" style="position:relative; display:inline-block;">
                            <div class="profil-avatar" id="profilAvatarTxt" style="width:100px;height:100px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--primary-dark));color:white;display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:bold;">
                                <?php echo strtoupper(substr($enseignant['prenom'],0,1).substr($enseignant['nom'],0,1)); ?>
                            </div>
                            <img id="profilAvatarImg" src="" style="display:none;width:100px;height:100px;border-radius:50%;object-fit:cover;">
                            <label for="photoInput" style="position:absolute;bottom:5px;right:5px;width:32px;height:32px;border-radius:50%;background:white;display:flex;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,0.2);">
                                <i class="fas fa-camera" style="font-size:0.9rem;color:var(--primary);"></i>
                            </label>
                            <input type="file" id="photoInput" accept="image/*" style="display:none" onchange="changePhoto(event)">
                        </div>
                        <div style="font-size:1.2rem;font-weight:800;margin:14px 0"><?php echo htmlspecialchars($enseignant['prenom'] . ' ' . $enseignant['nom']); ?></div>
                        <div style="color:var(--text-muted)"><?php echo htmlspecialchars($enseignant['grade'] ?? 'Enseignant'); ?></div>
                        <div class="info-grid" style="margin-top:20px;text-align:left">
                            <div class="info-item"><span class="info-label">Grade</span><span class="info-value"><?php echo htmlspecialchars($enseignant['grade'] ?? 'N/A'); ?></span></div>
                            <div class="info-item"><span class="info-label">Échelon</span><span class="info-value"><?php echo $enseignant['echelon'] ?? 1; ?></span></div>
                            <div class="info-item"><span class="info-label">Salaire base</span><span class="info-value"><?php echo number_format($enseignant['salaire_base'] ?? 0, 0, ',', ' ') . ' DA'; ?></span></div>
                            <div class="info-item"><span class="info-label">Email</span><span class="info-value"><?php echo htmlspecialchars($enseignant['email'] ?? ''); ?></span></div>
                        </div>
                    </div>
                </div>
                <div>
                    <div class="section-title"><i class="fas fa-address-book"></i> Coordonnées</div>
                    <div class="white-card">
                        <div class="form-group"><label>Email institutionnel</label><input type="email" id="profilEmail" value="<?php echo htmlspecialchars($enseignant['email'] ?? ''); ?>"></div>
                        <div class="form-group"><label>Email personnel</label><input type="email" id="profilEmailPerso" placeholder="ex: prenom.nom@gmail.com"></div>
                        <div class="form-group"><label>Téléphone</label><input type="tel" id="profilTel" placeholder="Ex: 0555123456"></div>
                        <div class="form-group"><label>Bureau</label><input type="text" id="profilBureau" placeholder="Bâtiment, salle"></div>
                        <button class="btn btn-primary" onclick="updateProfil()"><i class="fas fa-save"></i> Enregistrer</button>
                    </div>
                    <div class="section-title"><i class="fas fa-microscope"></i> Activité de recherche</div>
                    <div class="white-card">
                        <div class="info-grid">
                            <div class="info-item"><span class="info-label">Laboratoire</span><span class="info-value">LITIO</span></div>
                            <div class="info-item"><span class="info-label">Thème recherche</span><span class="info-value">Apprentissage profond</span></div>
                            <div class="info-item"><span class="info-label">Doctorants</span><span class="info-value">2 en cours</span></div>
                            <div class="info-item"><span class="info-label">Publications 2025</span><span class="info-value">3 articles</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===== SÉCURITÉ ===== -->
        <section class="page" id="page-securite">
            <div class="page-header"><h1>Sécurité</h1><p>Gestion du mot de passe et connexions</p></div>
            <div class="two-col">
                <div>
                    <div class="section-title"><i class="fas fa-key"></i> Changer le mot de passe</div>
                    <div class="white-card">
                        <div class="form-group"><label>Mot de passe actuel</label><input type="password" id="oldPwd"></div>
                        <div class="form-group"><label>Nouveau mot de passe</label><input type="password" id="newPwd" oninput="checkPwdStrength(this.value)"></div>
                        <div class="form-group"><label>Confirmer</label><input type="password" id="confirmPwd"></div>
                        <button class="btn btn-primary" onclick="updatePassword()"><i class="fas fa-lock"></i> Mettre à jour</button>
                    </div>
                </div>
                <div>
                    <div class="section-title"><i class="fas fa-history"></i> Dernières connexions</div>
                    <div class="white-card">
                        <div class="security-row"><div><div style="font-weight:600">Chrome · Windows 11</div><div style="font-size:0.8rem;color:var(--text-muted)">Aujourd'hui, <?php echo date('H:i'); ?></div></div><span class="badge badge-approved">Actif</span></div>
                        <div class="security-row"><div><div style="font-weight:600">Firefox · Ubuntu</div><div style="font-size:0.8rem;color:var(--text-muted)">Hier, 17:45</div></div><span class="badge badge-pending">Terminé</span></div>
                    </div>
                </div>
            </div>
        </section>

    </main>
</div>

<!-- MODAL CONGÉ -->
<div id="congeModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center"><div style="background:white;border-radius:20px;padding:30px;width:500px;max-width:90%"><h3>Demander un congé</h3><div class="form-group"><label>Type</label><select id="congeType"><option>Congé annuel</option><option>Congé maladie</option><option>Congé sans solde</option><option>Mission de recherche</option></select></div><div style="display:grid;grid-template-columns:1fr 1fr;gap:14px"><div class="form-group"><label>Date début</label><input type="date" id="congeDebut"></div><div class="form-group"><label>Date fin</label><input type="date" id="congeFin"></div></div><div class="form-group"><label>Motif</label><textarea id="congeMotif" rows="2"></textarea></div><div style="display:flex;gap:10px;justify-content:flex-end;margin-top:15px"><button class="btn btn-outline" onclick="closeCongeModal()">Annuler</button><button class="btn btn-primary" onclick="submitCongeValidated()">Envoyer</button></div></div></div>

<!-- MODAL DÉCLARER UNE ABSENCE -->
<div id="absenceModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center">
    <div style="background:white;border-radius:20px;padding:30px;width:500px;max-width:90%">
        <h3 style="margin-bottom:20px; color:var(--orange);"><i class="fas fa-calendar-times"></i> Déclarer une absence</h3>
        <div class="form-group"><label>Date de l'absence <span style="color:red">*</span></label><input type="date" id="absenceDate" class="form-control" required></div>
        <div class="form-group"><label>Type d'absence <span style="color:red">*</span></label><select id="absenceType" class="form-control"><option value="Non justifiée">Absence non justifiée</option><option value="Maladie">Maladie</option><option value="Retard">Retard</option><option value="Absence totale">Absence totale</option><option value="Demi-journée">Demi-journée</option></select></div>
        <div class="form-group"><label>Motif (optionnel)</label><textarea id="absenceMotif" class="form-control" rows="3" placeholder="Précisez le motif de votre absence..."></textarea></div>
        <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:20px"><button class="btn btn-outline" onclick="closeAbsenceModal()">Annuler</button><button class="btn btn-primary" onclick="submitAbsenceDeclaration()" style="background:var(--orange); border-color:var(--orange);"><i class="fas fa-paper-plane"></i> Envoyer la déclaration</button></div>
    </div>
</div>

<!-- MODAL DÉCONNEXION -->
<div id="logoutModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:2000;align-items:center;justify-content:center"><div style="background:white;border-radius:20px;padding:30px;text-align:center"><h3>Déconnexion</h3><p>Voulez-vous vraiment vous déconnecter ?</p><div style="display:flex;gap:10px;justify-content:center"><button class="btn btn-outline" onclick="closeLogoutModal()">Annuler</button><button class="btn btn-danger" onclick="window.location.href='logout.php'">Déconnecter</button></div></div></div>

<div id="toast" class="toast"></div>

<script src="enseignant.js"></script>
<script>
var personnelId = <?php echo $personnel_id; ?>;
</script>
</body>
</html>