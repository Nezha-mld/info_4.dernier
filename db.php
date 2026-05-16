<?php
// Informations de connexion à la base de données
$host = "localhost";      // Le serveur (souvent localhost avec XAMPP)
$dbname = "ma_base";      // Le nom de votre base de données
$username = "root";       // L'utilisateur par défaut de MySQL
$password = "";           // Le mot de passe par défaut (vide sur XAMPP)

try {
    // Création de la connexion avec PDO (plus sécurisé)
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    
    // Configuration pour afficher les erreurs SQL si elles surviennent
   // $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ATTR_ERRMODE_EXCEPTION);
   $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    
    // Si vous voyez ce message, c'est que la connexion fonctionne !
    // (Vous pourrez supprimer cette ligne une fois le test réussi)
    // echo "Connexion réussie à la base de données !";
    
} catch (PDOException $e) {
    // Si la connexion échoue, on affiche l'erreur
    die("Erreur de connexion : " . $e->getMessage());
}
?>
