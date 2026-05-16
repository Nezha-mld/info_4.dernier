<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}
require_once 'db.php';

// Récupération des stats
$stmt = $pdo->query("SELECT COUNT(*) FROM personnel");
$total_employes = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT SUM(salaire_base) FROM personnel");
$masse_salariale = $stmt->fetchColumn() ?: 0;
$stmt = $pdo->query("SELECT COUNT(*) FROM conges WHERE statut = 'en_attente'");
$conges_en_attente = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM departements");
$total_departements = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM personnel p JOIN utilisateurs u ON p.user_id = u.id WHERE u.role = 'enseignant'");
$nb_enseignants = $stmt->fetchColumn();
$nb_administratifs = $total_employes - $nb_enseignants;
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>UniRH — Administration</title>
  <link rel="stylesheet" href="admin.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon"><i class="fa-solid fa-landmark"></i></div>
    <span class="logo-text">UniRH</span>
  </div>
  <nav class="sidebar-nav">
    <a href="#" class="nav-item active" data-page="dashboard" data-tooltip="Tableau de bord"><i class="fa-solid fa-gauge-high"></i><span class="nav-label">Tableau de bord</span></a>
    <a href="#" class="nav-item" data-page="personnel" data-tooltip="Gestion Personnel"><i class="fa-solid fa-users"></i><span class="nav-label">Gestion Personnel</span></a>
    <a href="#" class="nav-item" data-page="paie" data-tooltip="Gestion de la Paie"><i class="fa-solid fa-money-bill-wave"></i><span class="nav-label">Gestion de la Paie</span></a>
    <a href="#" class="nav-item" data-page="conge" data-tooltip="Gestion Congés"><i class="fa-solid fa-calendar-check"></i><span class="nav-label">Gestion Congés</span></a>
    <a href="#" class="nav-item" data-page="absence" data-tooltip="Gestion Absences"><i class="fa-solid fa-clock-rotate-left"></i><span class="nav-label">Gestion Absences</span></a>
  </nav>
  <div class="sidebar-bottom">
    <a href="logout.php" class="logout-btn-full"><i class="fa-solid fa-right-from-bracket"></i><span class="logout-label">Déconnexion</span></a>
  </div>
</aside>

<main class="main" id="mainContent">
  <header class="header">
    <div class="header-left">
      <button class="menu-toggle" id="menuToggle"><i class="fa-solid fa-bars"></i></button>
      <div class="page-title">
        <h1 id="pageTitle">Tableau de bord</h1>
        <p id="pageSubtitle">Bienvenue, Administrateur — Système RH Universitaire</p>
      </div>
    </div>
    <div class="header-right">
      <div class="header-datetime"><span class="hdt-date" id="headerDate"></span><span class="hdt-sep">·</span><span class="hdt-time" id="headerTime"></span></div>
      <div class="hdr-actions-sep">
        <button class="icon-btn-adm" id="btnLang"><i class="fa-solid fa-globe"></i><span id="langLabel" style="font-size:.7rem;font-weight:700;margin-left:2px">FR</span></button>
        <button class="icon-btn-adm" id="btnTheme"><i class="fa-solid fa-moon" id="themeIcon"></i></button>
        <div class="notif-wrap" id="notifWrap">
          <button class="icon-btn-adm" id="btnNotif"><i class="fa-solid fa-bell"></i><span class="badge" id="notifBadge">0</span></button>
          <div class="notif-dropdown" id="notifDropdown"><div class="notif-drop-header"><span class="notif-drop-title">Notifications</span><button class="notif-read-all" id="notifReadAll">Tout lire</button></div><ul class="notif-list" id="notifList"></ul><div class="notif-drop-footer"><a href="#">Voir toutes</a></div></div>
        </div>
      </div>
    </div>
  </header>

  <!-- ===== DASHBOARD ===== -->
  <div class="page active" id="page-dashboard">
    <section class="stats-grid">
      <div class="card stat-card" style="--accent:#2563eb"><div class="stat-icon"><i class="fa-solid fa-users"></i></div><div class="stat-info"><span class="stat-value" data-target="<?php echo $total_employes; ?>"><?php echo $total_employes; ?></span><span class="stat-label">Total Personnel</span></div></div>
      <div class="card stat-card" style="--accent:#16a34a"><div class="stat-icon"><i class="fa-solid fa-money-bill-wave"></i></div><div class="stat-info"><span class="stat-value" data-target="<?php echo $masse_salariale; ?>" data-suffix=" DA"><?php echo number_format($masse_salariale, 0, ',', ' '); ?> DA</span><span class="stat-label">Masse Salariale</span></div></div>
      <div class="card stat-card" style="--accent:#d97706"><div class="stat-icon"><i class="fa-solid fa-calendar-check"></i></div><div class="stat-info"><span class="stat-value" data-target="<?php echo $conges_en_attente; ?>"><?php echo $conges_en_attente; ?></span><span class="stat-label">Congés en cours</span></div></div>
      <div class="card stat-card" style="--accent:#dc2626"><div class="stat-icon"><i class="fa-solid fa-circle-exclamation"></i></div><div class="stat-info"><span class="stat-value" data-target="<?php echo $total_departements; ?>"><?php echo $total_departements; ?></span><span class="stat-label">Départements</span></div></div>
    </section>
    <section class="stats-grid stats-sub-grid">
      <div class="card stat-card stat-sub" style="--accent:#3b82f6"><div class="stat-icon"><i class="fa-solid fa-chalkboard-teacher"></i></div><div class="stat-info"><span class="stat-value sub-val" data-target="<?php echo $nb_enseignants; ?>"><?php echo $nb_enseignants; ?></span><span class="stat-label">Enseignants</span></div></div>
      <div class="card stat-card stat-sub" style="--accent:#06b6d4"><div class="stat-icon"><i class="fa-solid fa-briefcase"></i></div><div class="stat-info"><span class="stat-value sub-val" data-target="<?php echo $nb_administratifs; ?>"><?php echo $nb_administratifs; ?></span><span class="stat-label">Administratifs</span></div></div>
      <div class="card stat-card stat-sub" style="--accent:#f59e0b"><div class="stat-icon"><i class="fa-solid fa-calendar-days"></i></div><div class="stat-info"><span class="stat-value sub-val" data-target="0">0</span><span class="stat-label">Congés restants (j)</span></div></div>
      <div class="card stat-card stat-sub" style="--accent:#ef4444"><div class="stat-icon"><i class="fa-solid fa-percent"></i></div><div class="stat-info"><span class="stat-value sub-val" data-target="0" data-suffix="%">0</span><span class="stat-label">Taux d'absentéisme</span></div></div>
    </section>
    <section class="charts-row">
      <div class="card chart-card"><div class="card-header"><h3><i class="fa-solid fa-chart-line"></i> Évolution des Salaires</h3><select class="chart-filter"><option>2024</option><option>2025</option></select></div><canvas id="salaryChart"></canvas></div>
      <div class="card activity-card"><div class="card-header"><h3><i class="fa-solid fa-clock-rotate-left"></i> Activités Récentes</h3><button class="see-all-btn">Voir tout</button></div><ul class="activity-list" id="activityList"></ul></div>
    </section>
  </div>

  <!-- ===== PERSONNEL ===== -->
  <div class="page" id="page-personnel">
    <div class="pers-stats">
      <div class="ps-item c-navy"><div class="ps-icon"><i class="fa-solid fa-users"></i></div><div class="ps-info"><span class="ps-num" id="sTotal">0</span><span class="ps-lbl">Total Personnel</span></div></div>
      <div class="ps-item c-success"><div class="ps-icon"><i class="fa-solid fa-circle-check"></i></div><div class="ps-info"><span class="ps-num" id="sActif">0</span><span class="ps-lbl">Actifs</span></div></div>
      <div class="ps-item c-warning"><div class="ps-icon"><i class="fa-solid fa-calendar-check"></i></div><div class="ps-info"><span class="ps-num" id="sConge">0</span><span class="ps-lbl">En congé</span></div></div>
      <div class="ps-item c-danger"><div class="ps-icon"><i class="fa-solid fa-circle-xmark"></i></div><div class="ps-info"><span class="ps-num" id="sAbsent">0</span><span class="ps-lbl">Absents</span></div></div>
    </div>
    <div class="ctrl-bar">
      <div class="ctrl-left">
        <div class="dept-dropdown-wrap" id="wrapDept"><button class="cycle-btn" id="btnDept"><i class="fa-solid fa-building fa-xs"></i><span id="txtDept">Département</span><i class="fa-solid fa-chevron-down fa-xs" id="arrDept"></i></button></div>
        <div class="dept-dropdown-wrap" id="wrapStatut"><button class="cycle-btn" id="btnStatut"><i class="fa-solid fa-circle-half-stroke fa-xs"></i><span id="txtStatut">Statut</span><i class="fa-solid fa-chevron-down fa-xs"></i></button></div>
        <div class="searchbar"><i class="fa-solid fa-magnifying-glass fa-xs"></i><input type="text" id="searchInput" placeholder="Rechercher…"><button class="clr-btn" id="searchClear" style="display:none"><i class="fa-solid fa-xmark fa-xs"></i></button></div>
      </div>
      <button class="btn-add" id="btnAjouter"><i class="fa-solid fa-plus"></i> Ajouter un employé</button>
    </div>
    <div class="chips-row" id="chipsRow" style="display:none"></div>
    <div class="tbl-wrap"><table class="p-table"><thead><tr><th>ID</th><th>Nom & Prénom</th><th>Email</th><th>Poste</th><th>Département</th><th>Salaire</th><th>Statut</th><th></th></tr></thead><tbody id="personnelBody"></tbody></table><div class="tbl-empty" id="tableEmpty"><i class="fa-solid fa-magnifying-glass-minus"></i><p>Aucun résultat</p></div></div>
    <div class="pg-bar"><span id="pgInfo"></span><div id="pgBtns"></div></div>
  </div>

  <!-- ===== PAIE ===== -->
  <div class="page" id="page-paie">
    <div class="ctrl-bar">
      <div class="ctrl-left">
        <div class="dept-dropdown-wrap" id="wrapPaieDept"><button class="cycle-btn" id="btnPaieDept"><i class="fa-solid fa-building fa-xs"></i><span id="txtPaieDept">Département</span><i class="fa-solid fa-chevron-down fa-xs"></i></button></div>
        <div class="dept-dropdown-wrap" id="wrapPaieMois"><button class="cycle-btn" id="btnPaieMois"><i class="fa-solid fa-calendar fa-xs"></i><span id="txtPaieMois">Mois</span><i class="fa-solid fa-chevron-down fa-xs"></i></button></div>
        <div class="searchbar"><i class="fa-solid fa-magnifying-glass fa-xs"></i><input type="text" id="searchPaie" placeholder="Rechercher…"><button class="clr-btn" id="searchPaieClear" style="display:none"><i class="fa-solid fa-xmark fa-xs"></i></button></div>
      </div>
      <div style="display:flex;gap:8px;flex-shrink:0">
        <input type="month" id="moisPaie" value="<?php echo date('Y-m'); ?>" style="padding:8px; border-radius:8px; border:1px solid var(--line); background:var(--card-bg); color:var(--ink);">
        <button class="btn-add" id="btnGenererMois" style="background:#16a34a;"><i class="fa-solid fa-calculator"></i> Générer la paie</button>
      </div>
    </div>
    <div class="chips-row" id="chipsPaie" style="display:none"></div>
    <div class="tbl-wrap"><table class="p-table"><thead><tr><th>ID</th><th>Employé</th><th>Département</th><th>Mois</th><th>Salaire Base</th><th>Primes</th><th>Retenues</th><th>Cotisations</th><th>Net</th><th></th></tr></thead><tbody id="paieBody"></tbody></table><div class="tbl-empty" id="paieEmpty"><i class="fa-solid fa-magnifying-glass-minus"></i><p>Aucune fiche de paie</p></div></div>
    <div class="pg-bar"><span id="paiePgInfo"></span><div id="paiePgBtns"></div></div>
  </div>

  <!-- ===== CONGÉS ===== -->
  <div class="page" id="page-conge">
    <div class="pers-stats">
      <div class="ps-item c-navy"><div class="ps-icon"><i class="fa-solid fa-calendar-days"></i></div><div class="ps-info"><span class="ps-num" id="cTotal">0</span><span class="ps-lbl">Total Congés</span></div></div>
      <div class="ps-item c-warning"><div class="ps-icon"><i class="fa-solid fa-clock"></i></div><div class="ps-info"><span class="ps-num" id="cAttente">0</span><span class="ps-lbl">En attente</span></div></div>
      <div class="ps-item c-success"><div class="ps-icon"><i class="fa-solid fa-circle-check"></i></div><div class="ps-info"><span class="ps-num" id="cAccepte">0</span><span class="ps-lbl">Acceptés</span></div></div>
      <div class="ps-item c-danger"><div class="ps-icon"><i class="fa-solid fa-circle-xmark"></i></div><div class="ps-info"><span class="ps-num" id="cRefuse">0</span><span class="ps-lbl">Refusés</span></div></div>
    </div>
    <div class="ctrl-bar">
      <div class="ctrl-left">
        <div class="dept-dropdown-wrap" id="wrapCongeDept"><button class="cycle-btn" id="btnCongeDept"><i class="fa-solid fa-building fa-xs"></i><span id="txtCongeDept">Département</span><i class="fa-solid fa-chevron-down fa-xs"></i></button></div>
        <div class="dept-dropdown-wrap" id="wrapCongeStatut"><button class="cycle-btn" id="btnCongeStatut"><i class="fa-solid fa-circle-half-stroke fa-xs"></i><span id="txtCongeStatut">Statut</span><i class="fa-solid fa-chevron-down fa-xs"></i></button></div>
        <div class="searchbar"><i class="fa-solid fa-magnifying-glass fa-xs"></i><input type="text" id="searchConge" placeholder="Rechercher…"><button class="clr-btn" id="searchCongeClear" style="display:none"><i class="fa-solid fa-xmark fa-xs"></i></button></div>
      </div>
      <button class="btn-add" id="btnAjouterConge"><i class="fa-solid fa-plus"></i> Ajouter un congé</button>
    </div>
    <div class="chips-row" id="chipsConge" style="display:none"></div>
    <div class="tbl-wrap"><table class="p-table"><thead><tr><th>ID</th><th>Employé</th><th>Département</th><th>Type</th><th>Début</th><th>Fin</th><th>Jours</th><th>Statut</th><th></th></tr></thead><tbody id="congeBody"></tbody></table><div class="tbl-empty" id="congeEmpty"><i class="fa-solid fa-magnifying-glass-minus"></i><p>Aucun congé</p></div></div>
    <div class="pg-bar"><span id="congePgInfo"></span><div id="congePgBtns"></div></div>
  </div>

  <!-- ===== ABSENCES ===== -->
  <div class="page" id="page-absence">
    <div class="pers-stats">
      <div class="ps-item c-navy"><div class="ps-icon"><i class="fa-solid fa-clock-rotate-left"></i></div><div class="ps-info"><span class="ps-num" id="abTotal">0</span><span class="ps-lbl">Total Absences</span></div></div>
      <div class="ps-item c-success"><div class="ps-icon"><i class="fa-solid fa-file-circle-check"></i></div><div class="ps-info"><span class="ps-num" id="abJustifie">0</span><span class="ps-lbl">Justifiées</span></div></div>
      <div class="ps-item c-danger"><div class="ps-icon"><i class="fa-solid fa-circle-exclamation"></i></div><div class="ps-info"><span class="ps-num" id="abNonJustifie">0</span><span class="ps-lbl">Non justifiées</span></div></div>
      <div class="ps-item" style="--ps-c:#0891b2"><div class="ps-icon"><i class="fa-solid fa-person-running"></i></div><div class="ps-info"><span class="ps-num" id="abRetard">0</span><span class="ps-lbl">Retards</span></div></div>
    </div>
    <div class="ctrl-bar">
      <div class="ctrl-left">
        <div class="dept-dropdown-wrap" id="wrapAbsDept"><button class="cycle-btn" id="btnAbsDept"><i class="fa-solid fa-building fa-xs"></i><span id="txtAbsDept">Département</span><i class="fa-solid fa-chevron-down fa-xs"></i></button></div>
        <div class="dept-dropdown-wrap" id="wrapAbsMois"><button class="cycle-btn" id="btnAbsMois"><i class="fa-solid fa-calendar fa-xs"></i><span id="txtAbsMois">Mois</span><i class="fa-solid fa-chevron-down fa-xs"></i></button></div>
        <div class="dept-dropdown-wrap" id="wrapAbsType"><button class="cycle-btn" id="btnAbsType"><i class="fa-solid fa-tag fa-xs"></i><span id="txtAbsType">Type</span><i class="fa-solid fa-chevron-down fa-xs"></i></button></div>
        <div class="searchbar"><i class="fa-solid fa-magnifying-glass fa-xs"></i><input type="text" id="searchAbs" placeholder="Rechercher…"><button class="clr-btn" id="searchAbsClear" style="display:none"><i class="fa-solid fa-xmark fa-xs"></i></button></div>
      </div>
      <button class="btn-add" id="btnAjouterAbs"><i class="fa-solid fa-plus"></i> Ajouter une absence</button>
    </div>
    <div class="chips-row" id="chipsAbs" style="display:none"></div>
    <div class="tbl-wrap"><table class="p-table"><thead><tr><th>ID</th><th>Employé</th><th>Département</th><th>Date</th><th>Type</th><th>Motif</th><th>Justifiée</th><th></th></tr></thead><tbody id="absenceBody"></tbody></table><div class="tbl-empty" id="absenceEmpty"><i class="fa-solid fa-magnifying-glass-minus"></i><p>Aucune absence</p></div></div>
    <div class="pg-bar"><span id="absPgInfo"></span><div id="absPgBtns"></div></div>
  </div>
  
</main>

<!-- ===== MODAL AJOUT EMPLOYÉ (2 ÉTAPES) ===== -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal-box">
    <div class="modal-header">
      <div class="modal-title-wrap">
        <div class="modal-icon"><i class="fa-solid fa-user-plus"></i></div>
        <div><h2 class="modal-title" id="modalTitleEl">Ajouter un employé</h2><p class="modal-subtitle" id="modalSubEl">Étape 1 — Informations personnelles</p></div>
      </div>
      <button class="modal-close" id="modalClose"><i class="fa-solid fa-xmark"></i></button>
    </div>

    <!-- Barre d'étapes -->
    <div id="stepsBar" style="display:flex;align-items:center;padding:12px 22px 14px;border-bottom:1px solid var(--line);">
      <div style="display:flex;align-items:center;gap:8px;">
        <div id="step1Dot" style="width:26px;height:26px;border-radius:50%;background:var(--primary);color:white;display:flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:700;">1</div>
        <span id="step1Lbl" style="font-size:.78rem;font-weight:600;color:var(--primary);">Informations</span>
      </div>
      <div style="flex:1;height:2px;background:var(--line);margin:0 10px;border-radius:2px;overflow:hidden;">
        <div id="stepLine" style="height:100%;width:0%;background:var(--primary);transition:width .45s ease;"></div>
      </div>
      <div style="display:flex;align-items:center;gap:8px;">
        <div id="step2Dot" style="width:26px;height:26px;border-radius:50%;background:var(--line);color:var(--muted);display:flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:700;">2</div>
        <span id="step2Lbl" style="font-size:.78rem;font-weight:600;color:var(--muted);">Compte d'accès</span>
      </div>
    </div>

    <!-- ÉTAPE 1 -->
    <form class="modal-form" id="addForm" autocomplete="off">
      <div class="form-row">
        <div class="form-group"><label>Nom</label><input type="text" id="fNom" placeholder="ex: Benali" required/></div>
        <div class="form-group"><label>Prénom</label><input type="text" id="fPrenom" placeholder="ex: Sara" required/></div>
      </div>
      <div class="form-row">
        <div class="form-group" style="grid-column:1/-1"><label>Email universitaire</label><input type="email" id="fEmail" placeholder="ex: sara.benali@univ.dz" required/></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Poste</label><input type="text" id="fPoste" placeholder="ex: Enseignant" required/></div>
        <div class="form-group"><label>Département</label><select id="fDept" required><option value="">— Choisir —</option><option>Informatique</option><option>Mathématiques</option><option>Physique</option><option>Scolarité</option><option>RH</option><option>Maintenance</option></select></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Salaire (DA)</label><input type="number" id="fSalaire" placeholder="ex: 75000" required min="0"/></div>
        <div class="form-group"><label>Statut</label><select id="fStatut" required><option value="Actif">Actif</option><option value="En congé">En congé</option><option value="Absent">Absent</option></select></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-cancel" id="btnCancel">Annuler</button>
        <button type="submit" class="btn-save" id="btnStep1Next"><i class="fa-solid fa-arrow-right"></i> Suivant</button>
      </div>
    </form>

    <!-- ÉTAPE 2 -->
    <div id="step2Panel" style="display:none;" class="modal-form">
      <div id="empSummary" style="display:flex;align-items:center;gap:12px;background:var(--bg);border-radius:10px;padding:12px 14px;margin-bottom:16px;">
        <div id="empSummaryAvatar" style="width:40px;height:40px;border-radius:50%;background:rgba(37,99,235,.15);color:var(--primary);display:flex;align-items:center;justify-content:center;font-weight:700;"></div>
        <div><div id="empSummaryName" style="font-weight:700;"></div><div id="empSummaryInfo" style="font-size:.74rem;color:var(--muted);"></div></div>
      </div>
      <div class="form-row">
        <div class="form-group" style="grid-column:1/-1"><label>Email de connexion</label><input type="email" id="mEmail" placeholder="ex: sara.benali@univ.dz" required/></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Mot de passe</label><input type="password" id="mMdp" placeholder="Minimum 6 caractères" required/></div>
        <div class="form-group"><label>Confirmer</label><input type="password" id="mMdp2" placeholder="Répétez" required/></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Rôle</label><select id="mRole" required><option value="">— Choisir —</option><option value="employe">Employé</option><option value="enseignant">Enseignant</option><option value="admin">Administrateur</option></select></div>
      </div>
      <div id="step2Alert" style="display:none;padding:10px 14px;border-radius:8px;margin-bottom:10px;"></div>
      <div class="modal-footer">
        <button type="button" class="btn-cancel" id="btnStep2Back"><i class="fa-solid fa-arrow-left"></i> Retour</button>
        <button type="button" class="btn-save" id="btnStep2Save"><i class="fa-solid fa-user-shield"></i> Créer le compte</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL CONGÉ -->
<div class="modal-overlay" id="modalCongeOv">
  <div class="modal-box">
    <div class="modal-header"><div class="modal-title-wrap"><div class="modal-icon"><i class="fa-solid fa-calendar-plus"></i></div><div><h2 class="modal-title">Ajouter un congé</h2><p class="modal-subtitle">Remplissez les informations</p></div></div><button class="modal-close" id="congeModalClose"><i class="fa-solid fa-xmark"></i></button></div>
    <form id="congeForm"><div class="form-row"><div class="form-group" style="grid-column:1/-1"><label>Employé</label><select id="cEmpId" required></select></div></div><div class="form-row"><div class="form-group"><label>Type</label><select id="cType"><option>Annuel</option><option>Maladie</option><option>Maternité</option></select></div><div class="form-group"><label>Statut</label><select id="cStatut"><option>en_attente</option><option>valide</option><option>refuse</option></select></div></div><div class="form-row"><div class="form-group"><label>Début</label><input type="date" id="cDebut" required></div><div class="form-group"><label>Fin</label><input type="date" id="cFin" required></div></div><div class="modal-footer"><button type="button" class="btn-cancel" id="congeCancel">Annuler</button><button type="submit" class="btn-save">Enregistrer</button></div></form>
  </div>
</div>

<!-- MODAL ABSENCE -->
<div class="modal-overlay" id="modalAbsOv">
  <div class="modal-box">
    <div class="modal-header"><div class="modal-title-wrap"><div class="modal-icon"><i class="fa-solid fa-clock-rotate-left"></i></div><div><h2 class="modal-title">Ajouter une absence</h2></div></div><button class="modal-close" id="absModalClose"><i class="fa-solid fa-xmark"></i></button></div>
    <form id="absForm"><div class="form-row"><div class="form-group" style="grid-column:1/-1"><label>Employé</label><select id="aEmpId" required></select></div></div><div class="form-row"><div class="form-group"><label>Type</label><select id="aType"><option>Non justifiée</option><option>Maladie</option><option>Retard</option></select></div><div class="form-group"><label>Date</label><input type="date" id="aDate" required></div></div><div class="form-row"><div class="form-group"><label>Motif</label><input type="text" id="aMotif"></div><div class="form-group"><label>Justifiée</label><select id="aJustifie"><option>Non</option><option>Oui</option></select></div></div><div class="modal-footer"><button type="button" class="btn-cancel" id="absCancel">Annuler</button><button type="submit" class="btn-save">Enregistrer</button></div></form>
  </div>
</div>

<!-- MODAL FICHE PAIE -->
<div class="modal-overlay" id="ficheOverlay">
  <div class="modal-box fiche-modal">
    <div class="modal-header"><div></div><div><button class="btn-print" onclick="printFiche()"><i class="fa-solid fa-print"></i> Imprimer</button><button class="modal-close" id="ficheClose"><i class="fa-solid fa-xmark"></i></button></div></div>
    <div class="fiche-body" id="ficheBody"></div>
  </div>
</div>

<script src="admin.js"></script>
<script src="admin_demandes.js"></script>
</body>
</html>