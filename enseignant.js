// ========== NAVIGATION ==========
function showPage(id, navEl) {
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById('page-' + id).classList.add('active');
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    if (navEl) navEl.classList.add('active');
    closeSidebar();
}

function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlayMobile').classList.toggle('show');
}

function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('overlayMobile').classList.remove('show');
}

// ========== DARK MODE ==========
function toggleDark() {
    document.body.classList.toggle('dark');
    let icon = document.getElementById('darkBtnIcon');
    if (icon) icon.className = document.body.classList.contains('dark') ? 'fas fa-sun' : 'fas fa-moon';
    localStorage.setItem('theme', document.body.classList.contains('dark') ? 'dark' : 'light');
}

if (localStorage.getItem('theme') === 'dark') toggleDark();

// ========== LANGUE ==========
let currentLang = localStorage.getItem('lang') || 'fr';

function toggleLang() {
    currentLang = currentLang === 'fr' ? 'ar' : 'fr';
    localStorage.setItem('lang', currentLang);
    document.getElementById('langIcon').textContent = currentLang === 'fr' ? 'FR' : 'AR';
    document.documentElement.dir = currentLang === 'ar' ? 'rtl' : 'ltr';
    showToast('🌐', currentLang === 'fr' ? 'Français' : 'العربية');
}

// ========== TOAST ==========
let toastTimer;

function showToast(icon, msg) {
    let t = document.getElementById('toast');
    if (!t) return;
    t.innerHTML = '<span>' + icon + '</span><span>' + msg + '</span>';
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 3000);
}

// ========== NOTIFICATIONS ==========
function toggleNotif() {
    document.getElementById('notifPanel').classList.toggle('open');
}

document.addEventListener('click', e => {
    if (!e.target.closest('#notifPanel') && !e.target.closest('.notif-btn'))
        document.getElementById('notifPanel')?.classList.remove('open');
});

// ========== CALENDRIER DYNAMIQUE ==========
let currentDate = new Date();

function buildCalendar() {
    let grid = document.getElementById('calGrid');
    if (!grid) return;
    
    let year = currentDate.getFullYear();
    let month = currentDate.getMonth();
    
    let monthNames = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
    let titleElement = document.querySelector('.cal-header h3');
    if (titleElement) titleElement.textContent = monthNames[month] + ' ' + year;
    
    let firstDay = new Date(year, month, 1);
    let startDay = firstDay.getDay() === 0 ? 6 : firstDay.getDay() - 1;
    let daysInMonth = new Date(year, month + 1, 0).getDate();
    let today = new Date();
    let todayDate = today.getDate();
    let todayMonth = today.getMonth();
    let todayYear = today.getFullYear();
    
    let html = '<div class="cal-dname">L</div><div class="cal-dname">M</div><div class="cal-dname">M</div><div class="cal-dname">J</div><div class="cal-dname">V</div><div class="cal-dname">S</div><div class="cal-dname">D</div>';
    
    for (let i = 0; i < startDay; i++) {
        html += '<div class="cal-day other-month"></div>';
    }
    
    for (let d = 1; d <= daysInMonth; d++) {
        let cls = 'cal-day';
        if (todayYear === year && todayMonth === month && d === todayDate) {
            cls += ' today';
        }
        html += `<div class="${cls}">${d}</div>`;
    }
    
    grid.innerHTML = html;
}

function prevMonth() {
    currentDate.setMonth(currentDate.getMonth() - 1);
    buildCalendar();
}

function nextMonth() {
    currentDate.setMonth(currentDate.getMonth() + 1);
    buildCalendar();
}

// Initialiser le calendrier
buildCalendar();

// Ajouter les événements aux boutons du calendrier
setTimeout(() => {
    let prevBtn = document.querySelector('.cal-nav button:first-child');
    let nextBtn = document.querySelector('.cal-nav button:last-child');
    if (prevBtn) prevBtn.onclick = prevMonth;
    if (nextBtn) nextBtn.onclick = nextMonth;
}, 100);

// ========== PRÉSENCE CHART ==========
let presenceChartInstance = null;

function initPresenceChart() {
    let canvas = document.getElementById('presenceChart');
    if (!canvas) return;
    
    if (presenceChartInstance) presenceChartInstance.destroy();
    
    presenceChartInstance = new Chart(canvas, {
        type: 'bar',
        data: {
            labels: ['20/02', '21/02', '24/02', '25/02', '26/02', '27/02', '28/02', '03/03', '04/03', '05/03'],
            datasets: [{
                data: [100, 100, 100, 100, 100, 60, 25, 100, 100, 100],
                backgroundColor: ['#2563eb', '#2563eb', '#2563eb', '#2563eb', '#2563eb', '#f59e0b', '#ef4444', '#2563eb', '#2563eb', '#2563eb'],
                borderRadius: 6,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let value = context.raw;
                            if (value === 100) return 'Présent';
                            if (value === 60) return 'Retard';
                            if (value === 25) return 'Absent';
                            return value + '%';
                        }
                    }
                }
            },
            scales: {
                y: { 
                    display: false,
                    max: 100
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 10 }, color: '#64748b' }
                }
            }
        }
    });
}
// ========== POINTAGE RÉEL (avec BDD) ==========
let pointageState = 'none';
let entreeTime = null;
let sortieTime = null;
let pointageId = null;

function getNowTime() {
    let now = new Date();
    return now.getHours().toString().padStart(2,'0') + ':' + now.getMinutes().toString().padStart(2,'0') + ':' + now.getSeconds().toString().padStart(2,'0');
}

function getTodayDate() {
    let now = new Date();
    return now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2,'0') + '-' + String(now.getDate()).padStart(2,'0');
}

function calcWorkingTime(start, end) {
    if (!start || !end) return '—';
    let s = new Date('2000-01-01 ' + start);
    let e = new Date('2000-01-01 ' + end);
    let diff = (e - s) / 1000;
    if (diff <= 0) return '—';
    let h = Math.floor(diff / 3600);
    let m = Math.floor((diff % 3600) / 60);
    return h + 'h ' + m + 'min';
}

function updatePointageUI() {
    let elEntree = document.getElementById('heureEntree');
    let elSortie = document.getElementById('heureSortie');
    let elTemps = document.getElementById('tempsTotal');
    let status = document.getElementById('pointageStatus');
    let btn = document.getElementById('btnPointage');
    let icon = document.getElementById('iconPointage');
    let txt = document.getElementById('txtPointage');

    if (pointageState === 'entree' && entreeTime) {
        if (elEntree) elEntree.textContent = entreeTime;
        if (status) status.textContent = '🟢 Présent (en cours)';
        if (icon) icon.className = 'fas fa-sign-out-alt';
        if (txt) txt.textContent = 'Pointer sortie';
        if (btn) btn.disabled = false;
    } 
    else if (pointageState === 'sortie' && entreeTime && sortieTime) {
        if (elEntree) elEntree.textContent = entreeTime;
        if (elSortie) elSortie.textContent = sortieTime;
        if (elTemps) elTemps.textContent = calcWorkingTime(entreeTime, sortieTime);
        if (status) status.textContent = '✅ Terminé';
        if (btn) btn.disabled = true;
    }
    else {
        if (elEntree) elEntree.textContent = '—';
        if (elSortie) elSortie.textContent = '—';
        if (elTemps) elTemps.textContent = '—';
        if (status) status.textContent = '⏳ En attente';
        if (icon) icon.className = 'fas fa-sign-in-alt';
        if (txt) txt.textContent = 'Pointer entrée';
        if (btn) btn.disabled = false;
    }
}

async function chargerPointageAujourdhui() {
    try {
        let res = await fetch('api_pointage.php?action=ajourdhui');
        let data = await res.json();
        if (data.success && data.pointage) {
            entreeTime = data.pointage.heure_entree;
            sortieTime = data.pointage.heure_sortie;
            if (entreeTime && !sortieTime) pointageState = 'entree';
            else if (entreeTime && sortieTime) pointageState = 'sortie';
            else pointageState = 'none';
            
            localStorage.setItem('pointageState_enseignant', pointageState);
            localStorage.setItem('entreeTime_enseignant', entreeTime || '');
            localStorage.setItem('sortieTime_enseignant', sortieTime || '');
            updatePointageUI();
        }
    } catch(e) { console.error('Erreur chargement pointage', e); }
}

async function doPointage() {
    if (pointageState === 'none') {
        // POINTER ENTRÉE
        let now = getNowTime();
        let date = getTodayDate();
        try {
            let res = await fetch('api_pointage.php?action=entree', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ heure: now, date: date })
            });
            let data = await res.json();
            if (data.success) {
                entreeTime = now;
                pointageState = 'entree';
                localStorage.setItem('pointageState_enseignant', pointageState);
                localStorage.setItem('entreeTime_enseignant', entreeTime);
                updatePointageUI();
                showToast('✅', 'Entrée enregistrée à ' + now);
            } else {
                showToast('❌', data.message);
                if (data.message.includes('déjà')) chargerPointageAujourdhui();
            }
        } catch(e) { showToast('❌', 'Erreur réseau'); }
    }
    else if (pointageState === 'entree') {
        // POINTER SORTIE
        let now = getNowTime();
        try {
            let res = await fetch('api_pointage.php?action=sortie', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ heure: now })
            });
            let data = await res.json();
            if (data.success) {
                sortieTime = now;
                pointageState = 'sortie';
                localStorage.setItem('pointageState_enseignant', pointageState);
                localStorage.setItem('sortieTime_enseignant', sortieTime);
                updatePointageUI();
                showToast('👋', 'Sortie enregistrée à ' + now);
            } else {
                showToast('❌', data.message);
            }
        } catch(e) { showToast('❌', 'Erreur réseau'); }
    }
}

// Charger l'état au démarrage
chargerPointageAujourdhui();

// ========== MODAL CONGÉ ==========
function openCongeModal() {
    document.getElementById('congeModal').style.display = 'flex';
}

function closeCongeModal() {
    document.getElementById('congeModal').style.display = 'none';
}

async function submitCongeValidated() {
    let dateDebut = document.getElementById('congeDebut')?.value;
    let dateFin = document.getElementById('congeFin')?.value;
    let type = document.getElementById('congeType')?.value;
    let motif = document.getElementById('congeMotif')?.value || '';
    
    if (!dateDebut || !dateFin) { 
        showToast('⚠️', 'Veuillez renseigner les dates'); 
        return; 
    }
    if (new Date(dateFin) < new Date(dateDebut)) { 
        showToast('❌', 'La date de fin doit être après le début'); 
        return; 
    }
    
    let btn = document.querySelector('#congeModal .btn-primary');
    let originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Envoi...';
    
    try {
        let res = await fetch('api_conges_enseignant.php?action=ajouter', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ type, debut: dateDebut, fin: dateFin, motif })
        });
        let data = await res.json();
        if (data.success) {
            showToast('✅', data.message || 'Demande envoyée ! L\'admin sera notifié.');
            closeCongeModal();
            chargerMesConges();
            chargerSoldeConges();
        } else {
            showToast('❌', data.message);
        }
    } catch(e) { 
        showToast('❌', 'Erreur réseau'); 
    }
    btn.disabled = false;
    btn.innerHTML = originalText;
}

// ========== MODAL ABSENCE ==========
function openAbsenceModal() {
    document.getElementById('absenceModal').style.display = 'flex';
}

function closeAbsenceModal() {
    document.getElementById('absenceModal').style.display = 'none';
}

async function submitAbsenceDeclaration() {
    const date = document.getElementById('absenceDate')?.value;
    const type = document.getElementById('absenceType')?.value;
    const motif = document.getElementById('absenceMotif')?.value || '';
    
    if (!date) {
        showToast('⚠️', 'Veuillez sélectionner une date');
        return;
    }
    
    const btn = document.querySelector('#absenceModal .btn-primary');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Envoi...';
    
    try {
        const res = await fetch('api_absences_enseignant.php?action=ajouter', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ date, type, motif })
        });
        const data = await res.json();
        if (data.success) {
            showToast('✅', data.message || 'Absence déclarée. L\'admin sera notifié.');
            closeAbsenceModal();
            chargerMesAbsences();
        } else {
            showToast('❌', 'Erreur: ' + data.message);
        }
    } catch (err) {
        showToast('❌', 'Erreur réseau');
    }
    btn.disabled = false;
    btn.innerHTML = originalText;
}

// ========== BULLETINS & DOCUMENTS ==========
function downloadFichePaie(id, periode) {
    showToast('📄', 'Génération du PDF pour ' + periode);
    window.location.href = 'api_generer_document.php?action=fiche_paie&id=' + id;
}

async function downloadDocument(docType, docName) {
    showToast('📄', 'Génération du PDF...');
    window.location.href = 'api_generer_document.php?action=' + docType;
}

function submitDocRequest() {
    let type = document.getElementById('docType')?.value;
    if (!type) { 
        showToast('⚠️', 'Sélectionnez un type'); 
        return; 
    }
    showToast('📤', 'Demande de "' + type + '" envoyée');
}

// ========== PHOTO PROFIL ==========
function changePhoto(event) {
    let file = event.target.files[0];
    if (!file) return;
    let reader = new FileReader();
    reader.onload = function(e) {
        let img = document.getElementById('profilAvatarImg');
        let txt = document.getElementById('profilAvatarTxt');
        if (img) { 
            img.src = e.target.result; 
            img.style.display = 'block'; 
        }
        if (txt) txt.style.display = 'none';
        localStorage.setItem('enseignant_photo', e.target.result);
        showToast('📸', 'Photo mise à jour');
    };
    reader.readAsDataURL(file);
}

let savedPhoto = localStorage.getItem('enseignant_photo');
if (savedPhoto) {
    let img = document.getElementById('profilAvatarImg');
    let txt = document.getElementById('profilAvatarTxt');
    if (img) { 
        img.src = savedPhoto; 
        img.style.display = 'block'; 
    }
    if (txt) txt.style.display = 'none';
}

// ========== PROFIL ==========
function updateProfil() {
    let email = document.getElementById('profilEmail')?.value;
    let tel = document.getElementById('profilTel')?.value;
    localStorage.setItem('enseignant_email', email);
    localStorage.setItem('enseignant_tel', tel);
    showToast('✅', 'Coordonnées mises à jour');
}

let savedEmail = localStorage.getItem('enseignant_email');
let savedTel = localStorage.getItem('enseignant_tel');
if (savedEmail && document.getElementById('profilEmail')) document.getElementById('profilEmail').value = savedEmail;
if (savedTel && document.getElementById('profilTel')) document.getElementById('profilTel').value = savedTel;

// ========== SÉCURITÉ ==========
function checkPwdStrength(pwd) {
    let bar = document.getElementById('pwdBar');
    if (!bar) return;
    let score = 0;
    if (pwd.length >= 8) score++;
    if (/[A-Z]/.test(pwd)) score++;
    if (/[0-9]/.test(pwd)) score++;
    if (/[^A-Za-z0-9]/.test(pwd)) score++;
    let widths = ['0%', '25%', '50%', '75%', '100%'];
    let colors = ['var(--red)', 'var(--red)', 'var(--orange)', '#eab308', 'var(--green)'];
    bar.style.width = widths[score];
    bar.style.background = colors[score];
}

async function updatePassword() {
    let oldPwd = document.getElementById('oldPwd')?.value;
    let newPwd = document.getElementById('newPwd')?.value;
    let confirmPwd = document.getElementById('confirmPwd')?.value;

    if (!oldPwd || !newPwd) {
        showToast('⚠️', 'Remplissez tous les champs');
        return;
    }
    if (newPwd !== confirmPwd) {
        showToast('❌', 'Les mots de passe ne correspondent pas');
        return;
    }
    if (newPwd.length < 6) {
        showToast('⚠️', 'Minimum 6 caractères');
        return;
    }

    let btn = document.querySelector('#page-securite .btn-primary');
    let original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Modification...';

    try {
        let res = await fetch('api_changer_mdp.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ old: oldPwd, new: newPwd })
        });
        let data = await res.json();
        if (data.success) {
            showToast('✅', 'Mot de passe mis à jour');
            document.getElementById('oldPwd').value = '';
            document.getElementById('newPwd').value = '';
            document.getElementById('confirmPwd').value = '';
        } else {
            showToast('❌', data.message);
        }
    } catch(e) {
        showToast('❌', 'Erreur réseau');
    }
    btn.disabled = false;
    btn.innerHTML = original;
}

// ========== LOGOUT ==========
function confirmLogout() { 
    document.getElementById('logoutModal').style.display = 'flex'; 
}

function closeLogoutModal() { 
    document.getElementById('logoutModal').style.display = 'none'; 
}

// ========== INITIALISATION ==========
document.addEventListener('DOMContentLoaded', function() {
    initPresenceChart();
});
// ========== NOTIFICATIONS POUR ENSEIGNANT ==========
function tempsDepuis(date) {
    const diff = Math.floor((Date.now() - new Date(date).getTime()) / 1000);
    if (diff < 60) return 'à l\'instant';
    if (diff < 3600) return Math.floor(diff / 60) + ' min';
    if (diff < 86400) return Math.floor(diff / 3600) + 'h';
    return Math.floor(diff / 86400) + 'j';
}

async function chargerNotifications() {
    try {
        const res = await fetch('api_notifications.php?action=liste');
        const data = await res.json();
        if (!data.success) return;

        // Mise à jour du badge de la cloche
        const dot = document.querySelector('.notif-dot');
if (dot) {
    if (data.non_lues > 0) {
        dot.style.display = 'flex';
        dot.textContent = data.non_lues > 9 ? '9+' : data.non_lues;
    } else {
        dot.style.display = 'none';
        dot.textContent = '';
    }
}

        // Panneau des notifications
        const panel = document.getElementById('notifPanel');
        if (!panel) return;

        // Garder l’en‑tête, vider le reste
        const header = panel.querySelector('.notif-header');
        panel.innerHTML = '';
        if (header) panel.appendChild(header);

        if (!data.notifications.length) {
            panel.insertAdjacentHTML('beforeend', '<div class="notif-entry"><span class="notif-entry-icon">📭</span><div style="color:var(--text-muted);font-size:.85rem">Aucune notification</div></div>');
            return;
        }

        data.notifications.slice(0, 8).forEach(n => {
            let icon = '🔔';
if (n.type === 'conge_resultat') {
    icon = n.message.includes('acceptée') ? '✅' : '❌';
} else if (n.type === 'absence_resultat') {
    icon = n.message.includes('justifiée') ? '✅' : '⚠️';
}
            const entry = document.createElement('div');
            entry.className = 'notif-entry';
            if (!n.lu) entry.style.background = 'var(--primary-light, #dbeafe)';
            entry.innerHTML = `<span class="notif-entry-icon">${icon}</span>
                               <div style="flex:1">
                                   <div style="font-size:.85rem">${n.message}</div>
                                   <div style="font-size:.75rem;color:var(--text-muted);margin-top:3px">${tempsDepuis(n.created_at)}</div>
                               </div>`;
            entry.style.cursor = 'pointer';
            entry.onclick = async () => {
    await fetch('api_notifications.php?action=marquer_lu', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: n.id })
    });

    entry.remove();

    let dot = document.querySelector('.notif-dot');
    let currentText = dot.textContent;
    let currentCount = currentText === '9+' ? 10 : parseInt(currentText);
    if (!isNaN(currentCount) && currentCount > 0) {
        let newCount = currentCount - 1;
        if (newCount === 0) {
            dot.style.display = 'none';
            dot.textContent = '';
        } else {
            dot.textContent = newCount > 9 ? '9+' : newCount;
        }
    }

    if (panel.querySelectorAll('.notif-entry').length === 0) {
        panel.insertAdjacentHTML('beforeend', '<div class="notif-entry"><span class="notif-entry-icon">📭</span><div style="color:var(--text-muted);font-size:.85rem">Aucune notification</div></div>');
    }

    if (typeof chargerMesConges === 'function') chargerMesConges();
    if (typeof chargerMesAbsences === 'function') chargerMesAbsences();
};
            panel.appendChild(entry);
        });
    } catch(e) {
        console.warn('Erreur chargement notifications:', e);
    }
}

// Fonction pour ouvrir/fermer le panneau (si pas déjà définie)
function toggleNotif() {
    const panel = document.getElementById('notifPanel');
    if (panel) panel.classList.toggle('open');
}

// ══════════════════════════════════════════════════════════════
// ══ BACKEND — Congés, Absences, Photo (enseignant) ══
// ══════════════════════════════════════════════════════════════

// ── Solde congés ──
async function chargerSoldeConges() {
    try {
        const res  = await fetch('api_conges_enseignant.php?action=solde');
        const data = await res.json();
        if (!data.success) return;
        const bar = document.getElementById('congeProgressBar');
        if (bar && data.total > 0) bar.style.width = Math.round((data.pris / data.total) * 100) + '%';
        const soldeEl = document.querySelector('#congeModal p b, #congeModal .solde-val');
        if (soldeEl) soldeEl.textContent = data.restant + ' jours';
    } catch(e) {}
}

// ── Charger mes congés depuis BDD ──
async function chargerMesConges() {
    try {
        const res  = await fetch('api_conges_enseignant.php?action=mes_conges');
        const data = await res.json();
        if (!data.success) return;
        const tbody = document.querySelector('#congesTable tbody');
        if (!tbody) return;
        tbody.innerHTML = '';
        if (!data.conges.length) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:20px">Aucune demande de congé</td></tr>';
            return;
        }
        data.conges.forEach(c => {
            const cls = { Accepté:'badge-approved', Refusé:'badge-rejected', 'En attente':'badge-pending' }[c.statut] || 'badge-pending';
            const tr  = document.createElement('tr');
            tr.innerHTML = `
                <td>${c.type}</td>
                <td>${c.debut ? new Date(c.debut).toLocaleDateString('fr-FR') : '—'}</td>
                <td>${c.fin   ? new Date(c.fin).toLocaleDateString('fr-FR')   : '—'}</td>
                <td>${c.jours} jour(s)</td>
                <td><span class="badge ${cls}">${c.statut}</span></td>
                <td>${c.motif_refus || '—'}</td>`;
            tbody.appendChild(tr);
        });
    } catch(e) { console.warn('Erreur congés:', e); }
}

// ── Charger mes absences depuis BDD ──
async function chargerMesAbsences() {
    try {
        const res  = await fetch('api_absences_enseignant.php?action=mes_absences');
        const data = await res.json();
        if (!data.success) return;
        const tbody = document.querySelector('#absencesTable tbody');
        if (!tbody) return;
        tbody.innerHTML = '';
        if (!data.absences.length) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:20px">Aucune absence</td></tr>';
            return;
        }
        data.absences.forEach(a => {
            const badge = a.justifie === 'Oui'
                ? '<span class="badge badge-approved">Justifiée</span>'
                : '<span class="badge badge-rejected">Non justifiée</span>';
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${a.date ? new Date(a.date).toLocaleDateString('fr-FR') : '—'}</td>
                <td>${a.type  || '—'}</td>
                <td>${a.motif || '—'}</td>
                <td>${badge}</td>`;
            tbody.appendChild(tr);
        });
    } catch(e) { console.warn('Erreur absences:', e); }
}

// ── Photo profil — BDD (persiste au refresh) ──
async function _chargerPhotoEns() {
    try {
        const res  = await fetch('api_photo.php?action=get');
        const data = await res.json();
        if (data.success && data.photo) {
            const img = document.getElementById('profilAvatarImg');
            const txt = document.getElementById('profilAvatarTxt');
            if (img) { img.src = data.photo; img.style.display = 'block'; }
            if (txt) txt.style.display = 'none';
        }
    } catch(e) {}
}
async function changePhoto(event) {
    const file = event.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = async function(e) {
        const img = document.getElementById('profilAvatarImg');
        const txt = document.getElementById('profilAvatarTxt');
        if (img) { img.src = e.target.result; img.style.display = 'block'; }
        if (txt) txt.style.display = 'none';
        try {
            const res  = await fetch('api_photo.php?action=sauvegarder', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ photo: e.target.result })
            });
            const data = await res.json();
            showToast(data.success ? '📸' : '❌', data.success ? 'Photo enregistrée !' : data.message);
        } catch(err) { showToast('❌', 'Erreur réseau'); }
    };
    reader.readAsDataURL(file);
}
// ========== ACTIVITÉ RÉCENTE DYNAMIQUE (Enseignant) ==========
async function loadRecentActivity() {
    const container = document.getElementById('recentActivityContainer');
    if (!container) return;

    try {
        const [notifRes, congesRes, absRes] = await Promise.all([
            fetch('api_notifications.php?action=liste'),
            fetch('api_conges_enseignant.php?action=mes_conges'),
            fetch('api_absences_enseignant.php?action=mes_absences')
        ]);

        const notifData = await notifRes.json();
        const congesData = await congesRes.json();
        const absData = await absRes.json();

        let events = [];

        // 1. Notifications
        if (notifData.success && notifData.notifications) {
            notifData.notifications.slice(0, 3).forEach(n => {
                let icon = '🔔', bgClass = 'var(--primary-light)', color = 'var(--primary)', badge = 'Info', badgeClass = 'badge-info';
                if (n.type === 'conge_resultat') {
                    if (n.message.includes('acceptée')) {
                        icon = '✅'; bgClass = 'var(--green-light)'; color = 'var(--green)'; badge = 'Approuvé'; badgeClass = 'badge-approved';
                    } else if (n.message.includes('refusée')) {
                        icon = '❌'; bgClass = 'var(--red-light)'; color = 'var(--red)'; badge = 'Refusé'; badgeClass = 'badge-rejected';
                    }
                } else if (n.type === 'absence_resultat') {
                    if (n.message.includes('justifiée')) {
                        icon = '✅'; bgClass = 'var(--green-light)'; color = 'var(--green)'; badge = 'Approuvée'; badgeClass = 'badge-approved';
                    } else {
                        icon = '⚠️'; bgClass = 'var(--orange-light)'; color = 'var(--orange)'; badge = 'Non justifiée'; badgeClass = 'badge-rejected';
                    }
                }
                events.push({
                    title: n.type === 'conge_resultat' ? 'Congé' : (n.type === 'absence_resultat' ? 'Absence' : 'Notification'),
                    desc: n.message.length > 60 ? n.message.substring(0,60)+'...' : n.message,
                    badge: badge, badgeClass: badgeClass, icon: icon, bgClass: bgClass, color: color,
                    date: new Date(n.created_at)
                });
            });
        }

        // 2. Congés enseignant
        if (congesData.success && congesData.conges) {
            congesData.conges.slice(0, 2).forEach(c => {
                let icon, badge, badgeClass, bgClass, color;
                if (c.statut === 'Accepté') {
                    icon = '✅'; badge = 'Approuvé'; badgeClass = 'badge-approved'; bgClass = 'var(--green-light)'; color = 'var(--green)';
                } else if (c.statut === 'Refusé') {
                    icon = '❌'; badge = 'Refusé'; badgeClass = 'badge-rejected'; bgClass = 'var(--red-light)'; color = 'var(--red)';
                } else {
                    icon = '⏳'; badge = 'En attente'; badgeClass = 'badge-pending'; bgClass = 'var(--orange-light)'; color = 'var(--orange)';
                }
                const debutDate = c.debut ? new Date(c.debut).toLocaleDateString('fr-FR') : '—';
                const finDate = c.fin ? new Date(c.fin).toLocaleDateString('fr-FR') : '—';
                events.push({
                    title: `Congé ${c.type || ''}`,
                    desc: `${debutDate} → ${finDate} · ${c.jours || '?'}j`,
                    badge: badge, badgeClass: badgeClass, icon: icon, bgClass: bgClass, color: color,
                    date: new Date(c.created_at || c.date_demande || Date.now())
                });
            });
        }

        // 3. Absences enseignant
        if (absData.success && absData.absences) {
            absData.absences.slice(0, 2).forEach(a => {
                const justifie = a.justifie === 'Oui';
                const icon = justifie ? '✅' : '⚠️';
                const badge = justifie ? 'Approuvée' : 'Non justifiée';
                const badgeClass = justifie ? 'badge-approved' : 'badge-rejected';
                const bgClass = justifie ? 'var(--green-light)' : 'var(--red-light)';
                const color = justifie ? 'var(--green)' : 'var(--red)';
                events.push({
                    title: 'Absence',
                    desc: `${new Date(a.date).toLocaleDateString('fr-FR')} · ${a.type || 'Journée'}`,
                    badge: badge, badgeClass: badgeClass, icon: icon, bgClass: bgClass, color: color,
                    date: new Date(a.created_at || a.date)
                });
            });
        }

        // Tri par date (plus récent d'abord)
        events.sort((a, b) => b.date - a.date);
        const latestEvents = events.slice(0, 5);

        if (latestEvents.length === 0) {
            container.innerHTML = `<div style="text-align:center;padding:20px;color:var(--text-muted)">📭 Aucune activité récente</div>`;
            return;
        }

        let html = '';
        for (let ev of latestEvents) {
            html += `
                <div class="activity-item">
                    <div class="activity-icon" style="background:${ev.bgClass};color:${ev.color}">
                        <span style="font-size:1.1rem;">${ev.icon}</span>
                    </div>
                    <div class="activity-info">
                        <div class="activity-title">${ev.title}</div>
                        <div class="activity-desc">${ev.desc}</div>
                    </div>
                    <span class="badge ${ev.badgeClass}">${ev.badge}</span>
                </div>
            `;
        }
        container.innerHTML = html;

    } catch (error) {
        console.error('Erreur loadRecentActivity (enseignant) :', error);
        container.innerHTML = `<div style="text-align:center;padding:20px;color:var(--red)">⚠️ Erreur de chargement</div>`;
    }
}

// Initialisation au démarrage
document.addEventListener('DOMContentLoaded', () => {
    chargerNotifications();
    chargerMesConges();
    chargerMesAbsences();
    chargerSoldeConges();
    _chargerPhotoEns();
    loadRecentActivity();   // <---- AJOUT
});

// Rafraîchissement auto toutes les 30 secondes
setInterval(() => {
    loadRecentActivity();
}, 30000);
setInterval(chargerNotifications, 30000);