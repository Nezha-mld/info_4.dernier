document.addEventListener('DOMContentLoaded', function () {

    // ---- MODAL MANAGEMENT ----
    const modal = document.getElementById('loginModal');
    const loginBtns = [document.getElementById('loginBtn'), document.getElementById('loginBtn2')];
    const closeBtn = document.querySelector('.close-btn');

    function openModal() {
        modal.classList.add('open');
        document.body.style.overflow = 'hidden';
        setTimeout(() => {
            const emailInput = document.getElementById('email');
            if (emailInput) emailInput.focus();
        }, 300);
    }

    function closeModal() {
        modal.classList.remove('open');
        document.body.style.overflow = '';
    }

    loginBtns.forEach(btn => {
        if (btn) btn.addEventListener('click', openModal);
    });

    if (closeBtn) closeBtn.addEventListener('click', closeModal);

    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('open')) closeModal();
    });

    // ---- SMOOTH SCROLL ----
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                closeModal();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // ---- PASSWORD TOGGLE ----
    const togglePwd = document.getElementById('togglePwd');
    const passwordInput = document.getElementById('password');

    if (togglePwd && passwordInput) {
        togglePwd.addEventListener('click', function () {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            this.querySelector('i').className = isPassword ? 'fas fa-eye-slash' : 'fas fa-eye';
        });
    }

    // ---- FORM VALIDATION (MINIMUM 8 CARACTÈRES) ----
    const emailInput = document.getElementById('email');
    const emailError = document.getElementById('emailError');
    const passwordError = document.getElementById('passwordError');
    const form = document.getElementById('loginForm');

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const minPasswordLength = 8;

    function showError(el, msg) {
        el.textContent = msg;
        el.style.display = 'block';
    }
    function hideError(el) {
        el.style.display = 'none';
    }

    if (emailInput) {
        emailInput.addEventListener('input', function () {
            if (!this.value) return hideError(emailError);
            if (!emailRegex.test(this.value)) showError(emailError, 'Format email invalide (ex: nom@universite.dz)');
            else hideError(emailError);
        });
    }

    if (passwordInput) {
        passwordInput.addEventListener('input', function () {
            if (!this.value) return hideError(passwordError);
            if (this.value.length < minPasswordLength) {
                showError(passwordError, `Le mot de passe doit contenir au moins ${minPasswordLength} caractères.`);
            } else {
                hideError(passwordError);
            }
        });

        passwordInput.addEventListener('keydown', e => { if (e.key === ' ') e.preventDefault(); });
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();

            let valid = true;

            if (!emailRegex.test(emailInput.value)) {
                showError(emailError, 'Veuillez entrer un email valide.');
                emailInput.focus();
                valid = false;
            }

            if (valid && (passwordInput.value.length < minPasswordLength)) {
                showError(passwordError, `Le mot de passe doit contenir au moins ${minPasswordLength} caractères.`);
                passwordInput.focus();
                valid = false;
            }

            if (valid) {
                const btn = form.querySelector('.btn-submit-integrated');
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Connexion en cours...';
                btn.disabled = true;

                setTimeout(() => {
                    window.location.href = form.getAttribute('action');
                }, 1200);
            }
        });
    }

    // ---- HEADER SCROLL EFFECT ----
    const header = document.querySelector('.main-header');
    window.addEventListener('scroll', function () {
        if (window.scrollY > 20) {
            header.style.boxShadow = '0 2px 20px rgba(0,0,0,0.1)';
        } else {
            header.style.boxShadow = '0 1px 12px rgba(0,0,0,0.06)';
        }
    });

    // ---- ANIMATE ON SCROLL ----
    const observerOptions = { threshold: 0.15 };
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    document.querySelectorAll('.obj-card, .module-card, .stat-item').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        observer.observe(el);
    });

});

// Second bloc fusionné (pour éviter les doublons)
document.addEventListener('DOMContentLoaded', function() {
    
    const modal = document.getElementById('loginModal');
    const loginBtn = document.getElementById('loginBtn');
    const closeBtn = document.querySelector('.close-btn');

    if (loginBtn) {
        loginBtn.addEventListener('click', () => {
            modal.style.display = "block";
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            modal.style.display = "none";
        });
    }

    window.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }

    const scrollArrow = document.getElementById('scrollArrow');
    const detailsSection = document.getElementById('detailsSection');

    if (scrollArrow && detailsSection) {
        scrollArrow.addEventListener('click', () => {
            detailsSection.scrollIntoView({ behavior: 'smooth' });
        });
    }

    // Validation finale (déjà gérée dans le premier bloc, mais on garde une sécurité)
    const form = document.getElementById('loginForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            if (password.length < 8) {
                e.preventDefault();
                alert("Le mot de passe doit contenir au moins 8 caractères.");
            }
        });
    }
});