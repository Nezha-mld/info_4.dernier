// ── NAVIGATION (patched for chart) ──
function showPage(id, navEl) {
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById('page-' + id).classList.add('active');
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    if (navEl) navEl.classList.add('active');
    else {
        const all = document.querySelectorAll('.nav-item');
        all.forEach(n => { if (n.textContent.trim().toLowerCase().includes(id)) n.classList.add('active'); });
    }
    window.scrollTo(0, 0);
    closeSidebar();
    // chart removed
}

// ── CALENDAR ──
(function buildCal() {
    const grid = document.getElementById('calGrid');
    ['L','M','M','J','V','S','D'].forEach(d => {
        const el = document.createElement('div');
        el.className = 'cal-dname'; el.textContent = d; grid.appendChild(el);
    });
    const offset = 6; // 1 March 2026 = Sunday → Mon-based offset = 6
    for (let i = 0; i < offset; i++) {
        const el = document.createElement('div');
        el.className = 'cal-day other-month'; el.textContent = 22 + i; grid.appendChild(el);
    }
    const conges = [15,16,17,18,19];
    const pending = [10,11,12,13,14];
    for (let d = 1; d <= 31; d++) {
        const el = document.createElement('div'); el.className = 'cal-day'; el.textContent = d;
        if (d === 5) el.classList.add('today');
        else if (conges.includes(d)) el.classList.add('conge');
        else if (pending.includes(d)) el.classList.add('pending');
        else if (d === 28) el.classList.add('absent');
        grid.appendChild(el);
    }
})();

// ── CLOCK ──
function getCurTime() {
    return new Date().toLocaleTimeString('fr-FR', {hour:'2-digit', minute:'2-digit'});
}
function updateClock() {
    const now = new Date();
    const t = now.toLocaleTimeString('fr-FR');
    const d = now.toLocaleDateString('fr-FR', {weekday:'long',day:'numeric',month:'long',year:'numeric'});
    const pc = document.getElementById('pointageClock');
    const pd = document.getElementById('pointageDate');
    if (pc) pc.textContent = t;
    if (pd) pd.textContent = d.charAt(0).toUpperCase() + d.slice(1);
}
setInterval(updateClock, 1000); updateClock();

// ── TOAST ──
let toastTimer;
function showToast(icon, msg) {
    const t = document.getElementById('toast');
    document.getElementById('toastIcon').textContent = icon;
    document.getElementById('toastMsg').textContent = msg;
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 3200);
}

// ── NOTIFICATIONS ──
function toggleNotif() {
    document.getElementById('notifPanel').classList.toggle('open');
}
document.addEventListener('click', e => {
    if (!e.target.closest('#notifPanel') && !e.target.closest('.notif-btn'))
        document.getElementById('notifPanel').classList.remove('open');
});

// ── DARK MODE ──
function toggleDark() {
    const isDark = document.body.classList.toggle('dark');
    // Update header icon button
    const darkIcon = document.getElementById('darkBtnIcon');
    if (darkIcon) {
        darkIcon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
    }
    try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch(e) {}
}
// Restore saved theme
try { if (localStorage.getItem('theme') === 'dark') toggleDark(); } catch(e) {}

// ── LANGUAGE TOGGLE ──
let currentLang = 'fr';

const TRANSLATIONS = {
  fr: {
    'nav-dashboard':       'Tableau de bord',
    'nav-paie':            'Paie & Bulletins',
    'nav-conges':          'Congés & Vacances',
    'nav-absences':        'Absences & Pointage',
    'nav-docs':            'Mes Documents',
    'nav-profil':          'Mon Profil',
    'nav-securite':        'Sécurité',
    'btn-deconnexion':     'Déconnexion',
    'page-title-dashboard':'Tableau de bord',
    'page-sub-dashboard':  'Bienvenue, Sami Khelifa — Mars 2026',
    'stat-conges-label':   'Jours congés restants',
    'stat-absences-label': 'Absences ce mois',
    'stat-paie-label':     'Prochain bulletin',
    'stat-salaire-label':  'Salaire net',
    'badge-employe':       'Employé',
  },
  ar: {
    'nav-dashboard':       'لوحة التحكم',
    'nav-paie':            'الراتب والكشوف',
    'nav-conges':          'الإجازات والعطل',
    'nav-absences':        'الغيابات والحضور',
    'nav-docs':            'وثائقي',
    'nav-profil':          'ملفي الشخصي',
    'nav-securite':        'الأمان',
    'btn-deconnexion':     'تسجيل الخروج',
    'page-title-dashboard':'لوحة التحكم',
    'page-sub-dashboard':  'أهلاً، سامي خليفة — مارس 2026',
    'stat-conges-label':   'أيام الإجازة المتبقية',
    'stat-absences-label': 'الغيابات هذا الشهر',
    'stat-paie-label':     'كشف الراتب القادم',
    'stat-salaire-label':  'صافي الراتب',
    'badge-employe':       'موظف',
  }
};

function applyTranslations(lang) {
  const T = TRANSLATIONS[lang];
  document.querySelectorAll('[data-i18n]').forEach(el => {
    const key = el.getAttribute('data-i18n');
    if (T[key]) el.textContent = T[key];
  });
  document.documentElement.setAttribute('dir', lang === 'ar' ? 'rtl' : 'ltr');
  document.documentElement.setAttribute('lang', lang === 'ar' ? 'ar' : 'fr');
}

function toggleLang() {
    currentLang = currentLang === 'fr' ? 'ar' : 'fr';
    const icon = document.getElementById('langIcon');
    if (icon) icon.textContent = currentLang === 'fr' ? 'FR' : 'AR';
    applyTranslations(currentLang);
    if (currentLang === 'ar') {
        showToast('🇩🇿', 'اللغة : العربية');
    } else {
        showToast('🇫🇷', 'Langue : Français');
    }
}

// ── MOBILE SIDEBAR ──
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlayMobile').classList.toggle('show');
}
function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('overlayMobile').classList.remove('show');
}

// ── ABSENCE MODAL ──
function openAbsenceModal() {
    const m = document.getElementById('absenceModal');
    m.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
function closeAbsenceModal() {
    document.getElementById('absenceModal').style.display = 'none';
    document.body.style.overflow = '';
}
async function submitAbsence() {
    const date  = document.getElementById('absDate')?.value;
    const duree = document.getElementById('absDuree')?.value || 'Journée entière';
    const sels  = document.querySelectorAll('#absenceModal select');
    const type  = sels[1]?.value || 'Maladie';
    const desc  = document.querySelector('#absenceModal textarea')?.value || '';
    if (!date) { showToast('⚠️', 'Veuillez saisir la date de l\'absence'); return; }
    const btn  = document.querySelector('#absenceModal .btn-primary');
    if (!btn) { showToast('❌','Bouton introuvable'); return; }
    const orig = btn.innerHTML; btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Envoi...';
    try {
        const res  = await fetch('api_absences_employe.php?action=declarer', {
            method:'POST', headers:{'Content-Type':'application/json'},
            body: JSON.stringify({date, type: duree+' — '+type, motif: desc})
        });
        const data = await res.json();
        if (data.success) { showToast('✅', data.message); closeAbsenceModal(); chargerMesAbsences(); chargerStatsAbsences(); }
        else showToast('❌', data.message||'Erreur');
    } catch(e) { showToast('❌','Erreur réseau'); }
    btn.disabled = false; btn.innerHTML = orig;
}
document.getElementById('absenceModal').addEventListener('click', function(e) {
    if (e.target === this) closeAbsenceModal();
});
// Show/hide date fin field
document.getElementById('absDuree').addEventListener('change', function() {
    document.getElementById('absDateFinGroup').style.display = this.value === 'Plusieurs jours' ? 'flex' : 'none';
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') { closeAbsenceModal(); closeCongeModal(); }
});

// ── PHOTO PROFIL — sauvegardée en BDD (persiste au refresh) ──
function _appliquerPhoto(src) {
    const img  = document.getElementById('profilAvatarImg');
    const txt  = document.getElementById('profilAvatarText');
    const sImg = document.getElementById('sidebarAvatarImg');
    const sTxt = document.getElementById('sidebarAvatarTxt');
    const ha   = document.querySelector('.header-avatar');
    if (img)  { img.src = src;  img.style.display = 'block'; }
    if (txt)    txt.style.display = 'none';
    if (sImg) { sImg.src = src; sImg.style.display = 'block'; }
    if (sTxt)   sTxt.style.display = 'none';
    if (ha)     ha.innerHTML = `<img src="${src}" style="width:36px;height:36px;border-radius:50%;object-fit:cover">`;
}
async function _chargerPhoto() {
    try {
        const res  = await fetch('api_photo.php?action=get');
        const data = await res.json();
        if (data.success && data.photo) _appliquerPhoto(data.photo);
    } catch(e) {}
}
async function changePhoto(event) {
    const file = event.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = async function(e) {
        _appliquerPhoto(e.target.result);
        try {
            const res  = await fetch('api_photo.php?action=sauvegarder', {
                method:'POST', headers:{'Content-Type':'application/json'},
                body: JSON.stringify({photo: e.target.result})
            });
            const data = await res.json();
            showToast(data.success ? '📸' : '❌', data.success ? 'Photo enregistrée !' : data.message);
        } catch(err) { showToast('❌','Erreur réseau'); }
    };
    reader.readAsDataURL(file);
}
_chargerPhoto(); // charger la photo dès le démarrage

// ── DOCUMENT MODAL ──
let docsList = [];
function openDocModal() {
    document.getElementById('docModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
function closeDocModal() {
    document.getElementById('docModal').style.display = 'none';
    document.body.style.overflow = '';
}
function submitDoc() {
    const type = document.getElementById('docType').value;
    if (!type) { showToast('⚠️', 'Veuillez sélectionner un type de document'); return; }
    const today = new Date().toLocaleDateString('fr-FR');
    docsList.push({ type, date: today, statut: 'En attente' });
    renderDocs();
    closeDocModal();
    showToast('✅', 'Demande "' + type + '" envoyée au service RH !');
    document.getElementById('docType').value = '';
}
function renderDocs() {
    const empty = document.getElementById('emptyDocsMsg');
    const list = document.getElementById('docsList');
    const tbody = document.getElementById('docsTableBody');
    if (docsList.length === 0) {
        empty.style.display = 'block';
        list.style.display = 'none';
    } else {
        empty.style.display = 'none';
        list.style.display = 'block';
        tbody.innerHTML = docsList.map((d, i) => `
            <tr>
                <td><i class="fas fa-file-alt" style="color:var(--primary);margin-right:8px"></i><b>${d.type}</b></td>
                <td>${d.date}</td>
                <td><span class="badge badge-pending">En attente</span></td>
                <td><button class="btn btn-outline btn-sm" onclick="showToast('📥','${d.type} téléchargé !')"><i class="fas fa-download"></i> Télécharger</button></td>
            </tr>`).join('');
    }
}
document.getElementById('docModal').addEventListener('click', function(e) {
    if (e.target === this) closeDocModal();
});

// ── DOWNLOAD BULLETIN ──
function downloadBulletin(periode) {
    showToast('📥', 'Bulletin ' + periode + ' téléchargé !');
    // Simulation téléchargement PDF
    const content = `BULLETIN DE PAIE - ${periode}\nEmployé: Sami Khelifa\nSalaire brut: 95 200 DA\nPrimes: +7 770 DA\nDéductions: -7 770 DA\nSalaire net: 87 430 DA`;
    const blob = new Blob([content], {type:'text/plain'});
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'bulletin_' + periode.replace(' ','_') + '.txt';
    a.click();
}

// ── CONGÉ MODAL ──
function openCongeModal() {
    const m = document.getElementById('congeModal');
    m.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
function closeCongeModal() {
    const m = document.getElementById('congeModal');
    m.style.display = 'none';
    document.body.style.overflow = '';
}
function submitConge() {
    closeCongeModal();
    showToast('✅', 'Demande de congé envoyée avec succès !');
}
document.getElementById('congeModal').addEventListener('click', function(e) {
    if (e.target === this) closeCongeModal();
});


// ── PRÉSENCE CHART ──
let presenceChartInstance = null;
function initPresenceChart() {
    const canvas = document.getElementById('presenceChart');
    if (!canvas) return;
    if (presenceChartInstance) { presenceChartInstance.destroy(); presenceChartInstance = null; }
    const labels = ['20/02','21/02','24/02','25/02','26/02','27/02','28/02','03/03','04/03','05/03'];
    const status = [1,1,1,1,1,2,0,1,1,1]; // 0=absent 1=présent 2=retard
    const colors = status.map(v => v===1?'#2563eb':v===2?'#f59e0b':'#ef4444');
    const heights = status.map(v => v===0?25:v===2?60:100);
    presenceChartInstance = new Chart(canvas, {
        type:'bar',
        data:{ labels, datasets:[{ data:heights, backgroundColor:colors, borderRadius:6, borderSkipped:false }] },
        options:{
            responsive:true,
            plugins:{ legend:{display:false}, tooltip:{ callbacks:{ label: ctx => status[ctx.dataIndex]===1?'Présent':status[ctx.dataIndex]===2?'Retard':'Absent' }}},
            scales:{ y:{display:false,max:120}, x:{grid:{display:false}, ticks:{font:{size:10},color:'#64748b'}} }
        }
    });
}

// Init chart on page load
initPresenceChart();

const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.1 });

document.querySelectorAll('.stat-card, .obj-card, .white-card, .bulletin-card').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
    observer.observe(el);
});

// ── FILTER TABLE (recherche dynamique) ──
function filterTable(tableId, query) {
    const table = document.getElementById(tableId);
    if (!table) return;
    const rows = table.querySelectorAll('tbody tr');
    const q = query.toLowerCase().trim();
    rows.forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}

// ── PASSWORD STRENGTH ──
function checkPwdStrength(pwd) {
    const bar = document.getElementById('pwdBar');
    const label = document.getElementById('pwdLabel');
    if (!bar || !label) return;
    let score = 0;
    if (pwd.length >= 8) score++;
    if (/[A-Z]/.test(pwd)) score++;
    if (/[0-9]/.test(pwd)) score++;
    if (/[^A-Za-z0-9]/.test(pwd)) score++;
    const configs = [
        { w: '0%',   color: 'var(--red)',    text: 'Entrez un mot de passe' },
        { w: '25%',  color: 'var(--red)',    text: '🔴 Très faible' },
        { w: '50%',  color: 'var(--orange)', text: '🟠 Moyen' },
        { w: '75%',  color: '#eab308',       text: '🟡 Bon' },
        { w: '100%', color: 'var(--green)',  text: '🟢 Excellent' },
    ];
    const c = configs[pwd.length === 0 ? 0 : score];
    bar.style.width = c.w;
    bar.style.background = c.color;
    label.textContent = c.text;
    label.style.color = c.color;
}

// ── SUBMIT PASSWORD with validation ──
async function submitPassword() {
    const oldPwd = document.getElementById('oldPwd')?.value;
    const newPwd = document.getElementById('newPwd')?.value;
    const confirmPwd = document.getElementById('confirmPwd')?.value;

    if (!oldPwd || !newPwd || !confirmPwd) {
        showToast('⚠️', 'Veuillez remplir tous les champs');
        return;
    }
    if (newPwd.length < 6) {
        showToast('⚠️', 'Le nouveau mot de passe doit contenir au moins 6 caractères');
        return;
    }
    if (newPwd !== confirmPwd) {
        showToast('❌', 'Les mots de passe ne correspondent pas');
        return;
    }

    const btn = document.querySelector('#page-securite .btn-primary');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Modification...';

    try {
        const res = await fetch(window.location.href, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ action: 'changer_mdp', old: oldPwd, new: newPwd, confirm: confirmPwd })
        });
        const data = await res.json();
        if (data.success) {
            showToast('✅', data.message);
            document.getElementById('oldPwd').value = '';
            document.getElementById('newPwd').value = '';
            document.getElementById('confirmPwd').value = '';
            // Option : rafraîchir la page pour que les futurs tests utilisent le nouveau mot de passe
            // setTimeout(() => location.reload(), 1500);
        } else {
            showToast('❌', data.message);
        }
    } catch (err) {
        showToast('❌', 'Erreur réseau');
    }
    btn.disabled = false;
    btn.innerHTML = originalText;
}

// ── PRINT BULLETIN ──
function printBulletin() {
    showToast('🖨️', 'Impression du bulletin en cours...');
    setTimeout(() => window.print(), 600);
}

// ── LOGOUT CONFIRMATION ──
function confirmLogout() {
    const modal = document.getElementById('logoutModal');
    if (modal) modal.style.display = 'flex';
}

async function submitCongeValidated() {
    const type   = document.querySelector('#congeModal select')?.value || '';
    const motif  = document.querySelector('#congeModal input[type="text"]')?.value || '';
    const inputs = document.querySelectorAll('#congeModal input[type="date"]');
    const debut  = inputs[0]?.value, fin = inputs[1]?.value;
    if (!debut || !fin) { showToast('⚠️','Veuillez renseigner les dates de congé'); return; }
    if (new Date(fin) < new Date(debut)) { showToast('❌','La date de fin ne peut pas être avant le début'); return; }
    const btn  = document.querySelector('#congeModal .btn-primary');
    if (!btn) return;
    const orig = btn.innerHTML; btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Envoi...';
    try {
        const res  = await fetch('api_conges_employe.php?action=ajouter', {
            method:'POST', headers:{'Content-Type':'application/json'},
            body: JSON.stringify({type, debut, fin, motif})
        });
        const data = await res.json();
        if (data.success) { showToast('✅', data.message); closeCongeModal(); chargerMesConges(); chargerSoldeConges(); }
        else showToast('❌', data.message||'Erreur');
    } catch(e) { showToast('❌','Erreur réseau'); }
    btn.disabled = false; btn.innerHTML = orig;
}

// ══════════════════════════════════════════════════════════════
// ══ BACKEND — NOTIFICATIONS, CONGÉS, ABSENCES, PHOTO ══
// ══════════════════════════════════════════════════════════════

function _tdepuis(d) {
    const s = Math.floor((Date.now()-new Date(d).getTime())/1000);
    if(s<60) return 'À l\'instant'; if(s<3600) return Math.floor(s/60)+'min';
    if(s<86400) return Math.floor(s/3600)+'h'; return Math.floor(s/86400)+'j';
}

async function chargerNotifications() {
    try {
        const res = await fetch('api_notifications.php?action=liste');
        const data = await res.json();
        if (!data.success) return;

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

        const panel = document.getElementById('notifPanel');
        if (!panel) return;
        panel.querySelectorAll('.notif-entry').forEach(e => e.remove());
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
            if (!n.lu) entry.style.background = 'var(--primary-light,#dbeafe)';
            entry.innerHTML = `<span class="notif-entry-icon">${icon}</span><div style="flex:1"><div style="font-size:.85rem">${n.message}</div><div style="font-size:.75rem;color:var(--text-muted);margin-top:3px">${_tdepuis(n.created_at)}</div></div>`;
            entry.style.cursor = 'pointer';
            entry.onclick = async () => {
                // 1. Marquer comme lue sur le serveur
                await fetch('api_notifications.php?action=marquer_lu', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: n.id })
                });

                // 2. Supprimer l'entrée du panneau
                entry.remove();

                // 3. Mettre à jour le badge localement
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

                // 4. Si le panneau devient vide, afficher le message "Aucune notification"
                if (panel.querySelectorAll('.notif-entry').length === 0) {
                    panel.insertAdjacentHTML('beforeend', '<div class="notif-entry"><span class="notif-entry-icon">📭</span><div style="color:var(--text-muted);font-size:.85rem">Aucune notification</div></div>');
                }

                // 5. Optionnel : recharger les congés/absences si besoin
                if (typeof chargerMesConges === 'function') chargerMesConges();
                if (typeof chargerMesAbsences === 'function') chargerMesAbsences();
            };
            panel.appendChild(entry);
        });
    } catch(e) {
        console.warn('Erreur chargement notifications:', e);
    }
}

async function chargerSoldeConges() {
    try {
        const res  = await fetch('api_conges_employe.php?action=solde');
        const data = await res.json();
        if (!data.success) return;
        const bar = document.getElementById('congeProgressBar');
        if (bar && data.total>0) bar.style.width = Math.round((data.pris/data.total)*100)+'%';
    } catch(e){}
}

async function chargerMesConges() {
    try {
        const res  = await fetch('api_conges_employe.php?action=mes_conges');
        const data = await res.json();
        if (!data.success) return;
        const tbody = document.querySelector('#congesTable tbody');
        if (!tbody) return;
        tbody.innerHTML = '';
        if (!data.conges.length) { tbody.innerHTML='<tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:20px">Aucune demande</td></tr>'; return; }
        data.conges.forEach(c => {
            const cls = {Accepté:'badge-approved',Refusé:'badge-rejected','En attente':'badge-pending'}[c.statut]||'badge-pending';
            const tr  = document.createElement('tr');
            tr.innerHTML = `<td>${c.type}</td><td>${c.debut?new Date(c.debut).toLocaleDateString('fr-FR'):'—'}</td><td>${c.fin?new Date(c.fin).toLocaleDateString('fr-FR'):'—'}</td><td>${c.jours}j</td><td><span class="badge ${cls}">${c.statut}</span></td><td>${c.motif_refus||'—'}</td>`;
            tbody.appendChild(tr);
        });
    } catch(e){}
}

async function chargerMesAbsences() {
    try {
        const res  = await fetch('api_absences_employe.php?action=mes_absences');
        const data = await res.json();
        if (!data.success) return;
        const tbody = document.querySelector('#absencesTable tbody');
        if (!tbody) return;
        tbody.innerHTML = '';
        if (!data.absences.length) { tbody.innerHTML='<tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:20px">Aucune absence</td></tr>'; return; }
        data.absences.forEach(a => {
            const badge = a.justifie==='Oui'?'<span class="badge badge-approved">Approuvée</span>':'<span class="badge badge-rejected">Non justifiée</span>';
            const tr    = document.createElement('tr');
            tr.innerHTML = `<td>${a.date?new Date(a.date).toLocaleDateString('fr-FR'):'—'}</td><td>${a.type||'—'}</td><td>${a.motif||'—'}</td><td>${badge}</td>`;
            tbody.appendChild(tr);
        });
    } catch(e){}
}

async function chargerStatsAbsences() {
    try {
        const res  = await fetch('api_absences_employe.php?action=stats');
        const data = await res.json();
        if (!data.success) return;
        const cards = document.querySelectorAll('#page-absences .stat-card .stat-value');
        if (cards[0]) cards[0].textContent = data.stats.total;
        if (cards[1]) cards[1].textContent = data.stats.non_justifiees;
        if (cards[2]) cards[2].textContent = data.stats.justifiees;
    } catch(e){}
}
// ========== ACTIVITÉ RÉCENTE DYNAMIQUE ==========
async function loadRecentActivity() {
    const container = document.getElementById('recentActivityContainer');
    if (!container) return;

    try {
        const [notifRes, congesRes, absRes] = await Promise.all([
            fetch('api_notifications.php?action=liste'),
            fetch('api_conges_employe.php?action=mes_conges'),
            fetch('api_absences_employe.php?action=mes_absences')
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

        // 2. Congés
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

        // 3. Absences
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

        // Tri par date (du plus récent au plus ancien)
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
        console.error('Erreur loadRecentActivity:', error);
        container.innerHTML = `<div style="text-align:center;padding:20px;color:var(--red)">⚠️ Erreur de chargement</div>`;
    }
}

// Lancement au démarrage
document.addEventListener('DOMContentLoaded', () => {
    chargerNotifications();
    chargerMesConges();
    chargerMesAbsences();
    chargerStatsAbsences();
    chargerSoldeConges();
    loadRecentActivity();   // <---- ZID HA
});
setInterval(chargerNotifications, 30000);