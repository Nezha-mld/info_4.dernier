<?php
require_once 'db.php';

// Chargement des liens réseaux sociaux depuis la base de données
$reseaux = [];
try {
    $stmt = $pdo->query("SELECT * FROM reseaux_sociaux ORDER BY ordre ASC");
    $reseaux = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Si la table n'existe pas encore, on utilise des valeurs par défaut
    $reseaux = [
        ['nom' => 'Facebook',  'url' => '#', 'icone' => 'fab fa-facebook-f'],
        ['nom' => 'Twitter',   'url' => '#', 'icone' => 'fab fa-twitter'],
        ['nom' => 'LinkedIn',  'url' => '#', 'icone' => 'fab fa-linkedin-in'],
        ['nom' => 'Instagram', 'url' => '#', 'icone' => 'fab fa-instagram'],
        ['nom' => 'Telegram',  'url' => '#', 'icone' => 'fab fa-telegram-plane'],
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniRH</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <header class="main-header">
        <div class="header-container">
            <div class="logo-wrapper">
                <img src="logo.jpg" alt="UniRH Logo" class="header-logo-img">
                <span class="logo-text">UniRH</span>
            </div>
            <button id="loginBtn" class="btn-header-login">Se connecter</button>
        </div>
    </header>

    <div class="app-container">
        <section class="hero-full-screen">
            <div class="overlay">
                <div class="hero-content">
                    <h1>Gestion de l'administration RH universitaire</h1>
                    <p>L'excellence administrative au service de l'université</p>
                    <div id="scrollArrow" class="scroll-arrow">
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>
            </div>
        </section>

        <section id="detailsSection" class="details-section">
            <div class="section-header">
                <p class="subtitle">POURQUOI NOUS CHOISIR ?</p>
                <h2 class="main-title">Conçu pour simplifier votre quotidien RH</h2>
            </div>

            <div class="objectives-grid">
                <div class="obj-card">
                    <div class="icon-wrapper"><i class="fas fa-bolt"></i></div>
                    <h3>Gain de temps</h3>
                    <p>Automatisation complète des processus de paie mensuelle.</p>
                </div>
                <div class="obj-card">
                    <div class="icon-wrapper"><i class="fas fa-mouse-pointer"></i></div>
                    <h3>Facilité</h3>
                    <p>Interface intuitive accessible à tout le personnel universitaire.</p>
                </div>
                <div class="obj-card">
                    <div class="icon-wrapper"><i class="fas fa-shield-alt"></i></div>
                    <h3>Sécurité</h3>
                    <p>Protection totale de vos données RH avec chiffrement SSL.</p>
                </div>
                <div class="obj-card">
                    <div class="icon-wrapper"><i class="fas fa-bullseye"></i></div>
                    <h3>Précision</h3>
                    <p>Zéro erreur dans les calculs de salaires et cotisations CNAS.</p>
                </div>
            </div>
        </section>

        <footer class="main-footer">
            <div class="footer-container">
                <div class="footer-col">
                    <h2 class="footer-logo">UniRH</h2>
                    <p class="copyright">© 2026</p>
                </div>
                <div class="footer-col">
                    <h3>Gestion RH</h3>
                    <ul>
                        <li><a href="#">Calcul de Paie</a></li>
                        <li><a href="#">Gestion des Congés</a></li>
                        <li><a href="#">Absences & Pointage</a></li>
                        <li><a href="#">Grille Indiciaire</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h3>Université</h3>
                    <ul>
                        <li><a href="#">À propos de nous</a></li>
                        <li><a href="#">Portail Personnel</a></li>
                        <li><a href="#">Actualités RH</a></li>
                        <li><a href="#">Contact</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h3>Informations</h3>
                    <ul>
                        <li><a href="#">Conditions d'utilisation</a></li>
                        <li><a href="#">Politique de confidentialité</a></li>
                        <li><a href="#">Support technique</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h3>Suivez-nous</h3>
                    <div class="social-icons">
                        <?php foreach ($reseaux as $rs): ?>
                            <a href="<?= htmlspecialchars($rs['url']) ?>"
                               target="_blank"
                               rel="noopener noreferrer"
                               title="<?= htmlspecialchars($rs['nom']) ?>">
                                <i class="<?= htmlspecialchars($rs['icone']) ?>"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </footer>
    </div>

    <div id="loginModal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <div class="card">
                <h1 class="title">Portail de connexion</h1>
                <form action="login.php" method="POST">
                    <div class="field">
                        <label for="email">Email universitaire <span class="required">*</span></label>
                        <input type="email" id="email" name="email" placeholder="exemple@universite.dz" required>
                        <div class="error-message" id="emailError"></div>
                    </div>
                    <div class="field">
                        <label for="password">Mot de passe <span class="required">*</span></label>
                        <input type="password" id="password" name="password" placeholder="******" maxlength="20" required>
                        <div class="error-message" id="passwordError"></div>
                    </div>
                    <button type="submit" class="btn-submit-integrated">Se connecter</button>
                </form>
            </div>
        </div>
    </div>

    <script src="main.js"></script>
</body>
</html>