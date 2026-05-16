<?php
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Mot de passe en texte clair (comme dans ta base : '123456')
    if ($user && $password === $user['mot_de_passe']) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role']    = $user['role'];

        // Pointage automatique
        if ($user['role'] !== 'admin') {
            $stmt_p = $pdo->prepare("SELECT id FROM personnel WHERE user_id = ?");
            $stmt_p->execute([$user['id']]);
            $personnel = $stmt_p->fetch();

            if ($personnel) {
                $p_id  = $personnel['id'];
                $today = date('Y-m-d');
                $now   = date('H:i:s');

                $check = $pdo->prepare("SELECT id FROM pointage WHERE personnel_id = ? AND date_pointage = ?");
                $check->execute([$p_id, $today]);

                if (!$check->fetch()) {
                    $ins = $pdo->prepare("INSERT INTO pointage (personnel_id, date_pointage, heure_entree) VALUES (?, ?, ?)");
                    $ins->execute([$p_id, $today, $now]);
                }
            }
        }

        if ($user['role'] === 'admin') {
            header("Location: admin.php");
        } elseif ($user['role'] === 'enseignant') {
            header("Location: enseignant.php");
        } else {
            header("Location: employe.php");
        }
        exit();

    } else {
        echo "<script>alert('Email ou mot de passe incorrect !'); window.location.href='index.php';</script>";
    }
}
?>