// ========== DATE/HEURE ==========
function tick() {
  const n = new Date();
  const dateEl = document.getElementById('headerDate');
  const timeEl = document.getElementById('headerTime');
  if (dateEl) dateEl.textContent = n.toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' });
  if (timeEl) timeEl.textContent = n.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
}
tick();
setInterval(tick, 1000);

// ========== DARK MODE ==========
const html = document.documentElement;
const themeIcon = document.getElementById('themeIcon');
const savedTheme = localStorage.getItem('unirhTheme') || 'light';
html.dataset.theme = savedTheme;
if (themeIcon) themeIcon.className = savedTheme === 'dark' ? 'fa-solid fa-sun' : 'fa-solid fa-moon';

document.getElementById('btnTheme')?.addEventListener('click', () => {
  const dark = html.dataset.theme === 'dark';
  const next = dark ? 'light' : 'dark';
  html.dataset.theme = next;
  localStorage.setItem('unirhTheme', next);
  if (themeIcon) themeIcon.className = next === 'dark' ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
  if (window.rebuildChart) rebuildChart();
});

// ========== LANGUE ==========
let currentLang = localStorage.getItem('unirhLang') || 'fr';
const TITLES = {
  dashboard: { fr: 'Tableau de bord', ar: 'لوحة القيادة' },
  personnel: { fr: 'Gestion du Personnel', ar: 'إدارة الموظفين' },
  paie: { fr: 'Gestion de la Paie', ar: 'إدارة الرواتب' },
  conge: { fr: 'Gestion des Congés', ar: 'إدارة الإجازات' },
  absence: { fr: 'Gestion des Absences', ar: 'إدارة الغيابات' },
  compte: { fr: 'Créer un compte', ar: 'إنشاء حساب' }
};

document.getElementById('btnLang')?.addEventListener('click', () => {
  currentLang = currentLang === 'fr' ? 'ar' : 'fr';
  localStorage.setItem('unirhLang', currentLang);
  applyLang(currentLang);
});

function applyLang(lang) {
  currentLang = lang;
  html.lang = lang;
  html.dir = lang === 'ar' ? 'rtl' : 'ltr';
  const langLabel = document.getElementById('langLabel');
  if (langLabel) langLabel.textContent = lang === 'fr' ? 'FR' : 'AR';
  const activePage = document.querySelector('.nav-item.active')?.dataset.page || 'dashboard';
  const t = TITLES[activePage];
  if (t) {
    const titleEl = document.getElementById('pageTitle');
    if (titleEl) titleEl.textContent = t[lang] || t.fr;
  }
}

// ========== SIDEBAR ==========
const sidebar = document.getElementById('sidebar');
const mainEl = document.getElementById('mainContent');
document.getElementById('menuToggle')?.addEventListener('click', () => {
  if (window.innerWidth <= 768) sidebar?.classList.toggle('mobile-open');
  else { sidebar?.classList.toggle('collapsed'); mainEl?.classList.toggle('shifted'); }
});

// ========== NAVIGATION ==========
document.querySelectorAll('.nav-item').forEach(item => {
  item.addEventListener('click', (e) => {
    e.preventDefault();
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    item.classList.add('active');
    const p = item.dataset.page;
    document.querySelectorAll('.page').forEach(pg => pg.classList.remove('active'));
    const pageEl = document.getElementById('page-' + p);
    if (pageEl) pageEl.classList.add('active');
    const t = TITLES[p];
    if (t) {
      const titleEl = document.getElementById('pageTitle');
      if (titleEl) titleEl.textContent = t[currentLang] || t.fr;
    }
    if (p === 'personnel') renderPersonnel();
    if (p === 'conge') renderConge();
    if (p === 'absence') renderAbsence();
    if (p === 'paie') renderPaie();
    if (window.innerWidth <= 768) sidebar?.classList.remove('mobile-open');
  });
});

// ========== DONNÉES PARTAGÉES ==========
const DEPT_CYCLE = ['Tous', 'Informatique', 'Mathématiques', 'Physique', 'RH', 'Scolarité', 'Maintenance'];
const MOIS_CYCLE = ['Tous', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
const RPP = 8;

let employees = [], conges = [], absences = [], paies = [];
let fDept = 'Tous', fStatus = 'Tous', fSearch = '', curPage = 1;
let fcDept = 'Tous', fcStatut = 'Tous', fcSearch = '', congeCP = 1;
let fabDept = 'Tous', fabMois = 'Tous', fabType = 'Tous', fabSearch = '', absCP = 1;
let fpDept = 'Tous', fpMois = 'Tous', fpSearch = '', paieCP = 1;

// ========== API CHARGEMENT ==========
async function loadEmployees() {
  try {
    const res = await fetch('api_personnel.php?action=liste');
    const data = await res.json();
    if (data.success) { employees = data.personnel; renderPersonnel(); updateStats(); }
  } catch (e) { console.error('Erreur:', e); }
}
async function loadConges() {
  try {
    const r = await fetch('api_conges.php?action=liste');
    const d = await r.json();
    if (d.success) { conges = d.conges; renderConge(); updateCongeStats(); }
  } catch (e) { console.error(e); }
}
async function loadAbsences() {
  try {
    const r = await fetch('api_absences.php?action=liste');
    const d = await r.json();
    if (d.success) { absences = d.absences; renderAbsence(); updateAbsStats(); }
  } catch (e) { console.error(e); }
}
async function loadPaies() {
  try {
    const r = await fetch('api_paies.php?action=liste');
    const d = await r.json();
    if (d.success) { paies = d.paies; renderPaie(); }
  } catch (e) { console.error(e); }
}

// ========== STATS ==========
function updateStats() {
  const sTotal = document.getElementById('sTotal');
  const sActif = document.getElementById('sActif');
  const sConge = document.getElementById('sConge');
  const sAbsent = document.getElementById('sAbsent');
  if (sTotal) sTotal.textContent = employees.length;
  if (sActif) sActif.textContent = employees.filter(e => e.statut === 'Actif').length;
  if (sConge) sConge.textContent = employees.filter(e => e.statut === 'En congé').length;
  if (sAbsent) sAbsent.textContent = employees.filter(e => e.statut === 'Absent').length;
}
function updateCongeStats() {
  const cTotal = document.getElementById('cTotal');
  const cAttente = document.getElementById('cAttente');
  const cAccepte = document.getElementById('cAccepte');
  const cRefuse = document.getElementById('cRefuse');
  if (cTotal) cTotal.textContent = conges.length;
  if (cAttente) cAttente.textContent = conges.filter(c => c.statut === 'En attente').length;
  if (cAccepte) cAccepte.textContent = conges.filter(c => c.statut === 'Accepté').length;
  if (cRefuse) cRefuse.textContent = conges.filter(c => c.statut === 'Refusé').length;
}
function updateAbsStats() {
  const abTotal = document.getElementById('abTotal');
  const abJustifie = document.getElementById('abJustifie');
  const abNonJustifie = document.getElementById('abNonJustifie');
  const abRetard = document.getElementById('abRetard');
  if (abTotal) abTotal.textContent = absences.length;
  if (abJustifie) abJustifie.textContent = absences.filter(a => a.justifie === 'Oui').length;
  if (abNonJustifie) abNonJustifie.textContent = absences.filter(a => a.justifie === 'Non').length;
  if (abRetard) abRetard.textContent = absences.filter(a => a.type === 'Retard').length;
}

// ========== PAGINATION ==========
function buildPg(containerId, cur, total, cb) {
  const c = document.getElementById(containerId);
  if (!c) return;
  c.innerHTML = '';
  for (let i = 1; i <= total; i++) {
    const b = document.createElement('button');
    b.className = 'pg' + (i === cur ? ' on' : '');
    b.textContent = i;
    b.onclick = () => cb(i);
    c.appendChild(b);
  }
}

// ========== PERSONNEL ==========
function renderPersonnel() {
  let list = employees.filter(e =>
    (fDept === 'Tous' || e.dept === fDept) &&
    (fStatus === 'Tous' || e.statut === fStatus) &&
    (!fSearch || [e.nom, e.prenom, e.email, e.poste, e.dept].some(v => v?.toLowerCase().includes(fSearch)))
  );
  const total = list.length, totalPg = Math.max(1, Math.ceil(total / RPP));
  if (curPage > totalPg) curPage = totalPg;
  const start = (curPage - 1) * RPP, slice = list.slice(start, start + RPP);
  const tbody = document.getElementById('personnelBody');
  const empty = document.getElementById('tableEmpty');
  if (!tbody) return;
  tbody.innerHTML = '';
  if (!slice.length) { if (empty) empty.style.display = 'block'; }
  else {
    if (empty) empty.style.display = 'none';
    slice.forEach(emp => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <tr>
          <td>${emp.id}</td>
          <td><strong>${emp.nom} ${emp.prenom}</strong></td>
          <td>${emp.email || ''}</td>
          <td>${emp.poste || ''}</td>
          <td>${emp.dept || ''}</td>
          <td>${Number(emp.salaire).toLocaleString('fr-FR')} DA</span></td>
          <td><span class="s-badge ok">${emp.statut || 'Actif'}</span></td>
          <td style="white-space:nowrap;">
            <button class="row-btn" onclick="editEmp(${emp.id})" title="Modifier"><i class="fa-solid fa-pen"></i></button>
            <button class="row-btn del" onclick="delEmp(${emp.id})" title="Supprimer"><i class="fa-solid fa-trash"></i></button>
           </span>
        </tr>
      `;
      tbody.appendChild(tr);
    });
  }
  const pgInfo = document.getElementById('pgInfo');
  if (pgInfo) pgInfo.textContent = total === 0 ? '' : `${start + 1}–${Math.min(start + RPP, total)} / ${total}`;
  buildPg('pgBtns', curPage, totalPg, (i) => { curPage = i; renderPersonnel(); });
}

// MODAL AJOUT EMPLOYÉ
let pendingEmpData = null;

document.getElementById('btnAjouter')?.addEventListener('click', () => {
  const modal = document.getElementById('modalOverlay');
  const form = document.getElementById('addForm');
  const step2Panel = document.getElementById('step2Panel');
  if (modal && form) {
    form.reset();
    step2Panel.style.display = 'none';
    form.style.display = 'block';
    document.getElementById('stepsBar').style.display = 'flex';
    document.getElementById('stepLine').style.width = '0%';
    document.getElementById('step2Dot').style.background = 'var(--line)';
    document.getElementById('step2Lbl').style.color = 'var(--muted)';
    document.getElementById('step1Dot').style.background = 'var(--primary)';
    document.getElementById('step1Lbl').style.color = 'var(--primary)';
    document.getElementById('modalTitleEl').textContent = 'Ajouter un employé';
    document.getElementById('modalSubEl').textContent = 'Étape 1 — Informations personnelles';
    modal.classList.add('open');
  }
});

document.getElementById('modalClose')?.addEventListener('click', () => document.getElementById('modalOverlay')?.classList.remove('open'));
document.getElementById('btnCancel')?.addEventListener('click', () => document.getElementById('modalOverlay')?.classList.remove('open'));

document.getElementById('addForm')?.addEventListener('submit', (e) => {
  e.preventDefault();
  pendingEmpData = {
    nom: document.getElementById('fNom').value.trim(),
    prenom: document.getElementById('fPrenom').value.trim(),
    email: document.getElementById('fEmail').value.trim(),
    poste: document.getElementById('fPoste').value.trim(),
    dept: document.getElementById('fDept').value,
    salaire: parseFloat(document.getElementById('fSalaire').value),
    statut: document.getElementById('fStatut').value
  };
  document.getElementById('empSummaryAvatar').textContent = pendingEmpData.prenom[0] + pendingEmpData.nom[0];
  document.getElementById('empSummaryName').textContent = pendingEmpData.prenom + ' ' + pendingEmpData.nom;
  document.getElementById('empSummaryInfo').textContent = pendingEmpData.poste + ' · ' + pendingEmpData.dept;
  document.getElementById('mEmail').value = pendingEmpData.email;
  document.getElementById('addForm').style.display = 'none';
  document.getElementById('step2Panel').style.display = 'block';
  document.getElementById('stepLine').style.width = '100%';
  document.getElementById('step2Dot').style.background = 'var(--primary)';
  document.getElementById('step2Lbl').style.color = 'var(--primary)';
  document.getElementById('modalTitleEl').textContent = 'Créer le compte d\'accès';
  document.getElementById('modalSubEl').textContent = 'Étape 2 — Identifiants de connexion';
});

document.getElementById('btnStep2Back')?.addEventListener('click', () => {
  document.getElementById('step2Panel').style.display = 'none';
  document.getElementById('addForm').style.display = 'block';
  document.getElementById('stepLine').style.width = '0%';
  document.getElementById('step2Dot').style.background = 'var(--line)';
  document.getElementById('step2Lbl').style.color = 'var(--muted)';
  document.getElementById('modalTitleEl').textContent = 'Ajouter un employé';
  document.getElementById('modalSubEl').textContent = 'Étape 1 — Informations personnelles';
});

document.getElementById('btnStep2Save')?.addEventListener('click', async () => {
  const email = document.getElementById('mEmail').value.trim();
  const mdp = document.getElementById('mMdp').value;
  const mdp2 = document.getElementById('mMdp2').value;
  const role = document.getElementById('mRole').value;
  const alertDiv = document.getElementById('step2Alert');
  if (!role) { alertDiv.style.display = 'block'; alertDiv.textContent = 'Veuillez sélectionner un rôle'; return; }
  if (mdp.length < 6) { alertDiv.style.display = 'block'; alertDiv.textContent = 'Mot de passe minimum 6 caractères'; return; }
  if (mdp !== mdp2) { alertDiv.style.display = 'block'; alertDiv.textContent = 'Les mots de passe ne correspondent pas'; return; }
  alertDiv.style.display = 'none';
  const btn = document.getElementById('btnStep2Save');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Création...';
  try {
    const res = await fetch('api_personnel.php?action=ajouter', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...pendingEmpData, email, mdp, role })
    });
    const data = await res.json();
    if (data.success) {
      alert('✅ Employé ajouté avec succès !');
      document.getElementById('modalOverlay')?.classList.remove('open');
      loadEmployees();
    } else alert('❌ Erreur: ' + data.message);
  } catch (err) { alert('Erreur réseau'); }
  btn.disabled = false;
  btn.innerHTML = '<i class="fa-solid fa-user-shield"></i> Créer le compte';
});

window.editEmp = (id) => alert('Modification ID: ' + id);
window.delEmp = async (id) => {
  if (!confirm('Supprimer cet employé ?')) return;
  const res = await fetch('api_personnel.php?action=supprimer', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id }) });
  const data = await res.json();
  if (data.success) loadEmployees();
  else alert('Erreur: ' + data.message);
};

// FILTRES PERSONNEL
document.getElementById('searchInput')?.addEventListener('input', (e) => { fSearch = e.target.value.toLowerCase().trim(); curPage = 1; renderPersonnel(); });
document.getElementById('btnDept')?.addEventListener('click', () => {
  let idx = (DEPT_CYCLE.indexOf(fDept) + 1) % DEPT_CYCLE.length;
  fDept = DEPT_CYCLE[idx];
  const txt = document.getElementById('txtDept');
  if (txt) txt.textContent = fDept === 'Tous' ? 'Département' : fDept;
  curPage = 1; renderPersonnel();
});
document.getElementById('btnStatut')?.addEventListener('click', () => {
  const s = ['Tous', 'Actif', 'En congé', 'Absent'];
  let idx = (s.indexOf(fStatus) + 1) % s.length;
  fStatus = s[idx];
  const txt = document.getElementById('txtStatut');
  if (txt) txt.textContent = fStatus === 'Tous' ? 'Statut' : fStatus;
  curPage = 1; renderPersonnel();
});

// ========== PAIE ==========
async function renderPaie() {
  let list = paies.filter(p =>
    (fpDept === 'Tous' || p.dept === fpDept) &&
    (fpMois === 'Tous' || p.mois_nom === fpMois) &&
    (!fpSearch || [p.nom, p.prenom, p.dept].some(v => v?.toLowerCase().includes(fpSearch)))
  );
  const total = list.length, totalPg = Math.max(1, Math.ceil(total / RPP));
  if (paieCP > totalPg) paieCP = totalPg;
  const start = (paieCP - 1) * RPP, slice = list.slice(start, start + RPP);
  const tbody = document.getElementById('paieBody');
  const empty = document.getElementById('paieEmpty');
  if (!tbody) return;
  tbody.innerHTML = '';
  if (!slice.length) { if (empty) empty.style.display = 'block'; }
  else {
    if (empty) empty.style.display = 'none';
    slice.forEach(p => {
      const net = (p.base || 0) + (p.primes || 0) - (p.retenues || 0) - (p.cotisations || 0);
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <tr>
          <td>${p.id}</td>
          <td><strong>${p.nom} ${p.prenom}</strong></td>
          <td>${p.dept || ''}</td>
          <td>${p.mois_nom || p.mois} ${p.annee}</td>
          <td>${Number(p.base || 0).toLocaleString('fr-FR')}</td>
          <td>${Number(p.primes || 0).toLocaleString('fr-FR')}</td>
          <td>${Number(p.retenues || 0).toLocaleString('fr-FR')}</td>
          <td>${Number(p.cotisations || 0).toLocaleString('fr-FR')}</td>
          <td><strong>${Number(net).toLocaleString('fr-FR')} DA</strong></td>
          <td>
            <button class="row-btn fiche" onclick="viewPaie(${p.id})" title="Voir bulletin"><i class="fa-solid fa-eye"></i></button>
            <button class="row-btn del" onclick="delPaie(${p.id})" title="Supprimer"><i class="fa-solid fa-trash"></i></button>
          </td>
        </tr>
      `;
      tbody.appendChild(tr);
    });
  }
  const pgInfo = document.getElementById('paiePgInfo');
  if (pgInfo) pgInfo.textContent = total === 0 ? '' : `${start + 1}–${Math.min(start + RPP, total)} / ${total}`;
  buildPg('paiePgBtns', paieCP, totalPg, (i) => { paieCP = i; renderPaie(); });
}

document.getElementById('btnGenererMois')?.addEventListener('click', async () => {
  const moisPaie = document.getElementById('moisPaie')?.value;
  if (!moisPaie) { alert('Veuillez sélectionner un mois'); return; }
  const [annee, mois] = moisPaie.split('-');
  const btn = document.getElementById('btnGenererMois');
  const originalText = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Génération en cours...';
  try {
    const res = await fetch('api_paies.php?action=generer_mois', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ mois: parseInt(mois), annee: parseInt(annee) })
    });
    const data = await res.json();
    if (data.success) {
      let count = data.results?.filter(r => r && r.success).length || 0;
      alert(`✅ Paie générée avec succès pour ${count} employé(s) !`);
      await loadPaies();
    } else {
      alert('❌ Erreur: ' + (data.message || 'Erreur inconnue'));
    }
  } catch (e) { alert('Erreur réseau: ' + e.message); }
  btn.disabled = false;
  btn.innerHTML = originalText;
});

window.viewPaie = (id) => {
  const p = paies.find(x => x.id == id);
  if (!p) return;
  const net = (p.base || 0) + (p.primes || 0) - (p.retenues || 0) - (p.cotisations || 0);
  let pdfHtml = '';
  if (p.pdf_path) {
    pdfHtml = `<br><br><a href="${p.pdf_path}" target="_blank" class="btn-add" style="background:#2563eb; text-decoration:none; display:inline-block; padding:8px 16px; border-radius:8px; color:white;"><i class="fa-solid fa-file-pdf"></i> Télécharger PDF</a>`;
  }
  const ficheBody = document.getElementById('ficheBody');
  if (ficheBody) {
    ficheBody.innerHTML = `
      <div style="padding:20px">
        <h2 style="color:#2563eb;">🧾 Fiche de paie</h2>
        <p><strong>Période :</strong> ${p.mois_nom || p.mois} ${p.annee}</p>
        <hr>
        <p><strong>Employé :</strong> ${p.prenom} ${p.nom}</p>
        <p><strong>Département :</strong> ${p.dept || '-'}</p>
        <hr>
        <table style="width:100%; border-collapse:collapse;">
          <tr><td style="padding:8px;"><strong>Salaire base</strong></td><td align="right">${Number(p.base || 0).toLocaleString('fr-FR')} DA</td></tr>
          <tr><td style="padding:8px;"><strong>Primes</strong></td><td align="right" style="color:#10b981;">+${Number(p.primes || 0).toLocaleString('fr-FR')} DA</td></tr>
          <tr><td style="padding:8px;"><strong>Retenues (absences)</strong></td><td align="right" style="color:#ef4444;">-${Number(p.retenues || 0).toLocaleString('fr-FR')} DA</td></tr>
          <tr><td style="padding:8px;"><strong>Cotisations CNAS</strong></td><td align="right" style="color:#ef4444;">-${Number(p.cotisations || 0).toLocaleString('fr-FR')} DA</td></tr>
          <tr style="background:#f0f9ff; font-weight:bold;"><td style="padding:12px;">NET À PAYER</td><td align="right" style="color:#2563eb; font-size:1.2rem;">${Number(net).toLocaleString('fr-FR')} DA</td></tr>
        </table>
        ${pdfHtml}
        <br>
        <button class="btn-print" onclick="printFiche()" style="margin-top:10px;"><i class="fa-solid fa-print"></i> Imprimer</button>
      </div>
    `;
    document.getElementById('ficheOverlay')?.classList.add('open');
  }
};

window.delPaie = async (id) => {
  if (!confirm('⚠️ Supprimer cette fiche de paie ? Cette action est irréversible.')) return;
  try {
    const res = await fetch('api_paies.php?action=supprimer', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id }) });
    const data = await res.json();
    if (data.success) { alert('✅ Fiche supprimée'); await loadPaies(); }
    else { alert('❌ Erreur: ' + data.message); }
  } catch (e) { alert('Erreur réseau'); }
};

document.getElementById('ficheClose')?.addEventListener('click', () => document.getElementById('ficheOverlay')?.classList.remove('open'));
window.printFiche = () => window.print();

// Filtres PAIE
document.getElementById('btnPaieDept')?.addEventListener('click', () => {
  let idx = (DEPT_CYCLE.indexOf(fpDept) + 1) % DEPT_CYCLE.length;
  fpDept = DEPT_CYCLE[idx];
  const txt = document.getElementById('txtPaieDept');
  if (txt) txt.textContent = fpDept === 'Tous' ? 'Département' : fpDept;
  paieCP = 1; renderPaie();
});
document.getElementById('btnPaieMois')?.addEventListener('click', () => {
  let idx = (MOIS_CYCLE.indexOf(fpMois) + 1) % MOIS_CYCLE.length;
  fpMois = MOIS_CYCLE[idx];
  const txt = document.getElementById('txtPaieMois');
  if (txt) txt.textContent = fpMois === 'Tous' ? 'Mois' : fpMois;
  paieCP = 1; renderPaie();
});
document.getElementById('searchPaie')?.addEventListener('input', (e) => { fpSearch = e.target.value.toLowerCase().trim(); paieCP = 1; renderPaie(); });

// ========== CONGÉS ==========
function renderConge() {
  let list = conges.filter(c =>
    (fcDept === 'Tous' || c.dept === fcDept) &&
    (fcStatut === 'Tous' || c.statut === fcStatut) &&
    (!fcSearch || [c.nom, c.prenom, c.dept].some(v => v?.toLowerCase().includes(fcSearch)))
  );
  const total = list.length, totalPg = Math.max(1, Math.ceil(total / RPP));
  if (congeCP > totalPg) congeCP = totalPg;
  const start = (congeCP - 1) * RPP, slice = list.slice(start, start + RPP);
  const tbody = document.getElementById('congeBody');
  const empty = document.getElementById('congeEmpty');
  if (!tbody) return;
  tbody.innerHTML = '';
  if (!slice.length) { if (empty) empty.style.display = 'block'; }
  else {
    if (empty) empty.style.display = 'none';
    slice.forEach(c => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <tr>
          <td>${c.id}</td>
          <td>${c.nom} ${c.prenom}</td>
          <td>${c.dept || ''}</td>
          <td>${c.type}</td>
          <td>${c.debut}</td>
          <td>${c.fin}</td>
          <td>${c.jours}j</span></td>
          <td><span class="s-badge ${c.statut === 'Accepté' ? 'ok' : 'aw'}">${c.statut}</span></td>
          <td>
            <button class="row-btn" onclick="editConge(${c.id})" title="Modifier statut"><i class="fa-solid fa-pen"></i></button>
            <button class="row-btn del" onclick="delConge(${c.id})" title="Supprimer"><i class="fa-solid fa-trash"></i></button>
          </td>
        </tr>
      `;
      tbody.appendChild(tr);
    });
  }
  const pgInfo = document.getElementById('congePgInfo');
  if (pgInfo) pgInfo.textContent = total === 0 ? '' : `${start + 1}–${Math.min(start + RPP, total)} / ${total}`;
  buildPg('congePgBtns', congeCP, totalPg, (i) => { congeCP = i; renderConge(); });
}

// MODIFIER CONGÉ
window.editConge = async (id) => {
  const conge = conges.find(c => c.id == id);
  if (!conge) { alert('❌ Congé non trouvé'); return; }
  const nouveauStatut = prompt(
    `Modifier le statut du congé #${id} (${conge.nom} ${conge.prenom})\nStatut actuel : ${conge.statut}\n\nEntrez :\n- Accepté\n- En attente\n- Refusé`,
    conge.statut
  );
  if (!nouveauStatut) return;
  if (!['Accepté', 'En attente', 'Refusé'].includes(nouveauStatut)) {
    alert('❌ Statut invalide. Utilisez : Accepté, En attente, Refusé');
    return;
  }
  try {
    const res = await fetch('api_conges.php?action=modifier', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        id: conge.id, type: conge.type, debut: conge.debut, fin: conge.fin,
        motif: conge.motif || '', statut: nouveauStatut
      })
    });
    const data = await res.json();
    if (data.success) { alert(`✅ Congé ${nouveauStatut} avec succès !`); loadConges(); }
    else { alert('❌ Erreur: ' + data.message); }
  } catch (e) { alert('❌ Erreur réseau'); }
};

window.delConge = async (id) => {
  if (!confirm('Supprimer ce congé ?')) return;
  const res = await fetch('api_conges.php?action=supprimer', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id }) });
  const data = await res.json();
  if (data.success) loadConges();
  else alert('Erreur: ' + data.message);
};

function openCongeModal() {
  const modal = document.getElementById('modalCongeOv');
  const form = document.getElementById('congeForm');
  if (modal && form) {
    form.reset();
    const select = document.getElementById('cEmpId');
    if (select) {
      select.innerHTML = '<option value="">-- Choisir employé --</option>';
      employees.forEach(emp => { select.innerHTML += `<option value="${emp.id}">${emp.nom} ${emp.prenom} (${emp.dept})</option>`; });
    }
    modal.classList.add('open');
  }
}
document.getElementById('btnAjouterConge')?.addEventListener('click', openCongeModal);
document.getElementById('congeModalClose')?.addEventListener('click', () => document.getElementById('modalCongeOv')?.classList.remove('open'));
document.getElementById('congeCancel')?.addEventListener('click', () => document.getElementById('modalCongeOv')?.classList.remove('open'));

document.getElementById('congeForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const data = {
    empId: parseInt(document.getElementById('cEmpId').value),
    type: document.getElementById('cType').value,
    debut: document.getElementById('cDebut').value,
    fin: document.getElementById('cFin').value,
    motif: '',
    statut: document.getElementById('cStatut').value
  };
  if (!data.empId) { alert('Choisissez un employé'); return; }
  const btn = e.target.querySelector('button[type="submit"]');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Enregistrement...';
  try {
    const res = await fetch('api_conges.php?action=ajouter', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
    const result = await res.json();
    if (result.success) { alert('Congé ajouté !'); document.getElementById('modalCongeOv')?.classList.remove('open'); loadConges(); }
    else alert('Erreur: ' + result.message);
  } catch (err) { alert('Erreur réseau'); }
  btn.disabled = false;
  btn.innerHTML = 'Enregistrer';
});

// FILTRES CONGÉS
document.getElementById('btnCongeDept')?.addEventListener('click', () => {
  let idx = (DEPT_CYCLE.indexOf(fcDept) + 1) % DEPT_CYCLE.length;
  fcDept = DEPT_CYCLE[idx];
  const txt = document.getElementById('txtCongeDept');
  if (txt) txt.textContent = fcDept === 'Tous' ? 'Département' : fcDept;
  congeCP = 1; renderConge();
});
document.getElementById('btnCongeStatut')?.addEventListener('click', () => {
  const s = ['Tous', 'Accepté', 'En attente', 'Refusé'];
  let idx = (s.indexOf(fcStatut) + 1) % s.length;
  fcStatut = s[idx];
  const txt = document.getElementById('txtCongeStatut');
  if (txt) txt.textContent = fcStatut === 'Tous' ? 'Statut' : fcStatut;
  congeCP = 1; renderConge();
});
document.getElementById('searchConge')?.addEventListener('input', (e) => { fcSearch = e.target.value.toLowerCase().trim(); congeCP = 1; renderConge(); });

// ========== ABSENCES ==========
function renderAbsence() {
  let list = absences.filter(a =>
    (fabDept === 'Tous' || a.dept === fabDept) &&
    (fabMois === 'Tous' || (a.date?.split('-')[1] === fabMois)) &&
    (fabType === 'Tous' || a.type === fabType) &&
    (!fabSearch || [a.nom, a.prenom, a.dept, a.type].some(v => v?.toLowerCase().includes(fabSearch)))
  );
  const total = list.length, totalPg = Math.max(1, Math.ceil(total / RPP));
  if (absCP > totalPg) absCP = totalPg;
  const start = (absCP - 1) * RPP, slice = list.slice(start, start + RPP);
  const tbody = document.getElementById('absenceBody');
  const empty = document.getElementById('absenceEmpty');
  if (!tbody) return;
  tbody.innerHTML = '';
  if (!slice.length) { if (empty) empty.style.display = 'block'; }
  else {
    if (empty) empty.style.display = 'none';
    slice.forEach(a => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <tr>
          <td>${a.id}</td>
          <td>${a.nom} ${a.prenom}</td>
          <td>${a.dept || ''}</td>
          <td>${a.date}</td>
          <td>${a.type}</td>
          <td>${a.motif || ''}</td>
          <td><span class="s-badge ${a.justifie === 'Oui' ? 'ok' : 'ab'}">${a.justifie}</span></td>
          <td>
            <button class="row-btn" onclick="editAbs(${a.id})" title="Modifier justification"><i class="fa-solid fa-pen"></i></button>
            <button class="row-btn del" onclick="delAbs(${a.id})" title="Supprimer"><i class="fa-solid fa-trash"></i></button>
          </td>
        </tr>
      `;
      tbody.appendChild(tr);
    });
  }
  const pgInfo = document.getElementById('absPgInfo');
  if (pgInfo) pgInfo.textContent = total === 0 ? '' : `${start + 1}–${Math.min(start + RPP, total)} / ${total}`;
  buildPg('absPgBtns', absCP, totalPg, (i) => { absCP = i; renderAbsence(); });
}

// MODIFIER ABSENCE - CORRIGÉE
window.editAbs = async (id) => {
  const absence = absences.find(a => a.id == id);
  if (!absence) {
    alert('❌ Absence non trouvée');
    return;
  }
  
  const nouvelleJustif = confirm(
    `📋 Modification de l'absence\n\n` +
    `Employé : ${absence.nom} ${absence.prenom}\n` +
    `Date : ${absence.date}\n` +
    `Type : ${absence.type}\n` +
    `Motif : ${absence.motif || 'Aucun'}\n\n` +
    `Actuellement : ${absence.justifie}\n\n` +
    `✅ OK = Justifiée (Oui)\n` +
    `❌ Annuler = Non justifiée (Non)`
  );
  
  const justifie = nouvelleJustif ? 'Oui' : 'Non';
  
  if (justifie === absence.justifie) {
    alert('Aucun changement effectué');
    return;
  }
  
  try {
    const res = await fetch('api_absences.php?action=modifier', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        id: absence.id,
        date: absence.date,
        type: absence.type,
        motif: absence.motif || '',
        justifie: justifie
      })
    });
    const data = await res.json();
    if (data.success) {
      alert(`✅ Absence mise à jour : ${justifie === 'Oui' ? 'Justifiée ✓' : 'Non justifiée ✗'}`);
      await loadAbsences();
      await loadPaies();
    } else {
      alert('❌ Erreur: ' + data.message);
    }
  } catch (e) {
    alert('❌ Erreur réseau: ' + e.message);
  }
};

window.delAbs = async (id) => {
  if (!confirm('Supprimer cette absence ?')) return;
  const res = await fetch('api_absences.php?action=supprimer', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id }) });
  const data = await res.json();
  if (data.success) loadAbsences();
  else alert('Erreur: ' + data.message);
};

function openAbsModal() {
  const modal = document.getElementById('modalAbsOv');
  const form = document.getElementById('absForm');
  if (modal && form) {
    form.reset();
    const select = document.getElementById('aEmpId');
    if (select) {
      select.innerHTML = '<option value="">-- Choisir employé --</option>';
      employees.forEach(emp => { select.innerHTML += `<option value="${emp.id}">${emp.nom} ${emp.prenom} (${emp.dept})</option>`; });
    }
    modal.classList.add('open');
  }
}
document.getElementById('btnAjouterAbs')?.addEventListener('click', openAbsModal);
document.getElementById('absModalClose')?.addEventListener('click', () => document.getElementById('modalAbsOv')?.classList.remove('open'));
document.getElementById('absCancel')?.addEventListener('click', () => document.getElementById('modalAbsOv')?.classList.remove('open'));

document.getElementById('absForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const data = {
    empId: parseInt(document.getElementById('aEmpId').value),
    type: document.getElementById('aType').value,
    date: document.getElementById('aDate').value,
    motif: document.getElementById('aMotif').value,
    justifie: document.getElementById('aJustifie').value
  };
  if (!data.empId) { alert('Choisissez un employé'); return; }
  const btn = e.target.querySelector('button[type="submit"]');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Enregistrement...';
  try {
    const res = await fetch('api_absences.php?action=ajouter', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
    const result = await res.json();
    if (result.success) { alert('Absence ajoutée !'); document.getElementById('modalAbsOv')?.classList.remove('open'); loadAbsences(); }
    else alert('Erreur: ' + result.message);
  } catch (err) { alert('Erreur réseau'); }
  btn.disabled = false;
  btn.innerHTML = 'Enregistrer';
});

// FILTRES ABSENCES
document.getElementById('btnAbsDept')?.addEventListener('click', () => {
  let idx = (DEPT_CYCLE.indexOf(fabDept) + 1) % DEPT_CYCLE.length;
  fabDept = DEPT_CYCLE[idx];
  const txt = document.getElementById('txtAbsDept');
  if (txt) txt.textContent = fabDept === 'Tous' ? 'Département' : fabDept;
  absCP = 1; renderAbsence();
});
document.getElementById('btnAbsMois')?.addEventListener('click', () => {
  let idx = (MOIS_CYCLE.indexOf(fabMois) + 1) % MOIS_CYCLE.length;
  fabMois = MOIS_CYCLE[idx];
  const txt = document.getElementById('txtAbsMois');
  if (txt) txt.textContent = fabMois === 'Tous' ? 'Mois' : fabMois;
  absCP = 1; renderAbsence();
});
document.getElementById('btnAbsType')?.addEventListener('click', () => {
  const t = ['Tous', 'Non justifiée', 'Maladie', 'Retard', 'Absence totale', 'Demi-journée'];
  let idx = (t.indexOf(fabType) + 1) % t.length;
  fabType = t[idx];
  const txt = document.getElementById('txtAbsType');
  if (txt) txt.textContent = fabType === 'Tous' ? 'Type' : fabType;
  absCP = 1; renderAbsence();
});
document.getElementById('searchAbs')?.addEventListener('input', (e) => { fabSearch = e.target.value.toLowerCase().trim(); absCP = 1; renderAbsence(); });

// ========== CHART ==========
let chartInstance = null;
function rebuildChart() {
  const ctx = document.getElementById('salaryChart')?.getContext('2d');
  if (!ctx) return;
  if (chartInstance) chartInstance.destroy();
  chartInstance = new Chart(ctx, {
    type: 'line',
    data: { labels: ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'], datasets: [{ data: [980000, 1020000, 1050000, 1030000, 1100000, 1150000, 1120000, 1180000, 1200000, 1250000, 1270000, 1285000], borderColor: '#2563eb', fill: true, tension: 0.4 }] },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { ticks: { callback: v => (v / 1000000).toFixed(1) + 'M' } } } }
  });
}
rebuildChart();

// ========== ACTIVITÉS ==========
const activityList = document.getElementById('activityList');
if (activityList) {
  const acts = [
    { icon: 'fa-user-plus', text: 'Nouveau compte créé', sub: 'Dr. Hamidi Kamel', time: '5 min' },
    { icon: 'fa-calendar-check', text: 'Congé approuvé', sub: 'Mme. Benali Sara', time: '22 min' },
    { icon: 'fa-money-bill-wave', text: 'Bulletins générés', sub: 'Mars 2026', time: '1h' }
  ];
  acts.forEach(a => {
    const li = document.createElement('li');
    li.className = 'activity-item';
    li.innerHTML = `<div class="act-icon"><i class="fa-solid ${a.icon}"></i></div><div><strong>${a.text}</strong><span>${a.sub}</span></div><span>${a.time}</span>`;
    activityList.appendChild(li);
  });
}

// Fermeture des modales
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', (e) => { if (e.target === overlay) overlay.classList.remove('open'); });
});

// ========== INIT ==========
loadEmployees();
loadConges();
loadAbsences();
loadPaies();
applyLang(currentLang);
// ══════════════════════════════════════════════════════════════════
// ══ NOTIFICATIONS ADMIN — bidirectionnel (employé + enseignant) ══
// ══════════════════════════════════════════════════════════════════

function _tdAdmin(d) {
    const s=Math.floor((Date.now()-new Date(d).getTime())/1000);
    if(s<60)return'À l\'instant';if(s<3600)return Math.floor(s/60)+'min';
    if(s<86400)return Math.floor(s/3600)+'h';return Math.floor(s/86400)+'j';
}

async function chargerNotifsAdmin() {
    try {
        const res  = await fetch('api_notifications.php?action=liste');
        const data = await res.json();
        if (!data.success) return;
        // Badge
        const badge = document.getElementById('notifBadge');
        if (badge) badge.textContent = data.non_lues||0;
        // Liste dropdown
        const list = document.getElementById('notifList');
        if (!list) return;
        list.innerHTML = '';
        if (!data.notifications.length) {
            list.innerHTML='<li style="padding:16px;text-align:center;color:#64748b;font-size:.85rem">Aucune notification</li>';
            return;
        }
        data.notifications.forEach(n => {
            const icon = n.type==='conge_demande'||n.type==='conge_demande_ens'?'🏖️':
                         n.type==='absence_declaree'||n.type==='absence_decl_ens'?'📋':'🔔';
            const roleLabel = n.role_emetteur==='enseignant'?'[Enseignant] ':'';
            const li = document.createElement('li');
            li.style.cssText='display:flex;align-items:flex-start;gap:10px;padding:12px 16px;border-bottom:1px solid #f1f5f9;cursor:pointer;';
            if (!n.lu) li.style.background='#dbeafe';
            li.innerHTML=`<span style="font-size:1.1rem">${icon}</span><div style="flex:1"><p style="margin:0;font-size:.85rem"><b>${roleLabel}</b>${n.message}</p><span style="font-size:.75rem;color:#64748b">${_tdAdmin(n.created_at)}</span></div>${!n.lu?'<span style="width:8px;height:8px;border-radius:50%;background:#2563eb;flex-shrink:0;margin-top:6px"></span>':''}`;
            li.onclick = () => {
                // fermer dropdown
                document.querySelectorAll('.notif-dropdown,.notif-panel').forEach(el=>el.classList.remove('open'));
                if (n.conge_id)   ouvrirRepCongeAdmin(n);
                if (n.absence_id) ouvrirRepAbsenceAdmin(n);
            };
            list.appendChild(li);
        });
    } catch(e){ console.warn('notifs admin:',e); }
}

// Bouton "Tout lire"
document.getElementById('notifReadAll')?.addEventListener('click', async () => {
    await fetch('api_notifications.php?action=tout_lire',{method:'POST'});
    chargerNotifsAdmin();
});

chargerNotifsAdmin();
setInterval(chargerNotifsAdmin, 20000);

// ──── MODAL RÉPONSE CONGÉ (admin) ─────────────────────────────
let _ca = null;
function ouvrirRepCongeAdmin(n) {
    _ca = n;
    let m = document.getElementById('_mRepConge');
    if (!m) {
        m = document.createElement('div');
        m.id = '_mRepConge';
        m.style.cssText='display:none;position:fixed;inset:0;background:rgba(15,23,42,.65);backdrop-filter:blur(6px);z-index:9000;align-items:center;justify-content:center';
        m.innerHTML=`<div style="background:#fff;border-radius:20px;padding:32px;width:500px;max-width:95vw;position:relative;box-shadow:0 24px 48px rgba(0,0,0,.25)">
            <button onclick="document.getElementById('_mRepConge').style.display='none'" style="position:absolute;top:14px;right:18px;background:none;border:none;font-size:1.5rem;cursor:pointer;color:#64748b">&times;</button>
            <h2 style="font-size:1.2rem;font-weight:800;margin-bottom:8px">🏖️ Répondre — Demande de congé</h2>
            <div id="_riConge" style="background:#f1f5f9;border-radius:12px;padding:14px;margin:14px 0;font-size:.87rem;line-height:1.7"></div>
            <label style="font-weight:600;font-size:.87rem;display:block;margin-bottom:6px">Motif de refus <span style="color:#64748b;font-weight:400">(si refus)</span></label>
            <textarea id="_mrConge" placeholder="Ex : Effectif insuffisant…" style="width:100%;min-height:65px;border:1.5px solid #e2e8f0;border-radius:10px;padding:10px;font-size:.87rem;resize:vertical;outline:none;box-sizing:border-box"></textarea>
            <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px">
                <button onclick="document.getElementById('_mRepConge').style.display='none'" style="padding:9px 18px;border:1.5px solid #e2e8f0;border-radius:10px;background:#fff;cursor:pointer;font-weight:600">Annuler</button>
                <button onclick="_refuserCAdmin()" style="padding:9px 18px;background:#ef4444;color:#fff;border:none;border-radius:10px;font-weight:700;cursor:pointer">❌ Refuser</button>
                <button onclick="_validerCAdmin()" style="padding:9px 18px;background:#16a34a;color:#fff;border:none;border-radius:10px;font-weight:700;cursor:pointer">✅ Accepter</button>
            </div></div>`;
        document.body.appendChild(m);
    }
    m.querySelector('#_riConge').innerHTML=`<strong>${n.message}</strong><br><span style="color:#64748b">${n.prenom||''} ${n.nom||''} ${n.role_emetteur==='enseignant'?'(Enseignant)':''}</span>`;
    m.querySelector('#_mrConge').value='';
    m.style.display='flex';
}
async function _validerCAdmin(){ await _sendRepConge('valide'); }
async function _refuserCAdmin(){
    const m=document.getElementById('_mrConge')?.value?.trim();
    if(!m){alert('Motif de refus requis');return;}
    await _sendRepConge('refuse',m);
}
async function _sendRepConge(dec,motif=''){
    const res=await fetch('api_notifications.php?action=repondre_conge',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({conge_id:_ca.conge_id,decision:dec,motif_refus:motif})});
    const data=await res.json();
    document.getElementById('_mRepConge').style.display='none';
    if(data.success){alert('✅ '+data.message);chargerNotifsAdmin();loadConges();}
    else alert('❌ '+data.message);
}

// ──── MODAL RÉPONSE ABSENCE (admin) ───────────────────────────
let _aa = null;
function ouvrirRepAbsenceAdmin(n) {
    _aa = n;
    let m = document.getElementById('_mRepAbs');
    if (!m) {
        m = document.createElement('div');
        m.id = '_mRepAbs';
        m.style.cssText='display:none;position:fixed;inset:0;background:rgba(15,23,42,.65);backdrop-filter:blur(6px);z-index:9000;align-items:center;justify-content:center';
        m.innerHTML=`<div style="background:#fff;border-radius:20px;padding:32px;width:500px;max-width:95vw;position:relative;box-shadow:0 24px 48px rgba(0,0,0,.25)">
            <button onclick="document.getElementById('_mRepAbs').style.display='none'" style="position:absolute;top:14px;right:18px;background:none;border:none;font-size:1.5rem;cursor:pointer;color:#64748b">&times;</button>
            <h2 style="font-size:1.2rem;font-weight:800;margin-bottom:8px">📋 Traiter — Absence déclarée</h2>
            <div id="_riAbs" style="background:#f1f5f9;border-radius:12px;padding:14px;margin:14px 0;font-size:.87rem;line-height:1.7"></div>
            <label style="font-weight:600;font-size:.87rem;display:block;margin-bottom:6px">Remarque <span style="color:#64748b;font-weight:400">(optionnel)</span></label>
            <textarea id="_mrAbs" placeholder="Ex : Justificatif non valide…" style="width:100%;min-height:60px;border:1.5px solid #e2e8f0;border-radius:10px;padding:10px;font-size:.87rem;resize:vertical;outline:none;box-sizing:border-box"></textarea>
            <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px">
                <button onclick="document.getElementById('_mRepAbs').style.display='none'" style="padding:9px 18px;border:1.5px solid #e2e8f0;border-radius:10px;background:#fff;cursor:pointer;font-weight:600">Annuler</button>
                <button onclick="_nonJustAdmin()" style="padding:9px 18px;background:#f59e0b;color:#fff;border:none;border-radius:10px;font-weight:700;cursor:pointer">⚠️ Non justifiée</button>
                <button onclick="_justAdmin()" style="padding:9px 18px;background:#16a34a;color:#fff;border:none;border-radius:10px;font-weight:700;cursor:pointer">✅ Justifiée</button>
            </div></div>`;
        document.body.appendChild(m);
    }
    m.querySelector('#_riAbs').innerHTML=`<strong>${n.message}</strong><br><span style="color:#64748b">${n.prenom||''} ${n.nom||''} ${n.role_emetteur==='enseignant'?'(Enseignant)':''}</span>`;
    m.querySelector('#_mrAbs').value='';
    m.style.display='flex';
}
async function _justAdmin(){ await _sendRepAbs('Oui'); }
async function _nonJustAdmin(){ await _sendRepAbs('Non',document.getElementById('_mrAbs')?.value?.trim()||''); }
async function _sendRepAbs(just,motif=''){
    const res=await fetch('api_notifications.php?action=repondre_absence',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({absence_id:_aa.absence_id,justifie:just,motif_refus:motif})});
    const data=await res.json();
    document.getElementById('_mRepAbs').style.display='none';
    if(data.success){alert('✅ '+data.message);chargerNotifsAdmin();loadAbsences();}
    else alert('❌ '+data.message);
}
function toggleNotif() {
    const dropdown = document.getElementById('notifDropdown');
    if (dropdown) dropdown.classList.toggle('open');
}
document.getElementById('btnNotif')?.addEventListener('click', function(e) {
    e.stopPropagation();
    toggleNotif();
});
document.addEventListener('click', function(e) {
    const wrap = document.getElementById('notifWrap');
    if (wrap && !wrap.contains(e.target)) {
        const dropdown = document.getElementById('notifDropdown');
        if (dropdown) dropdown.classList.remove('open');
    }
});