<?php
// demarre la session
session_start();

// inclusion config bdd
require_once 'config.php';

// deja connecte -> tableau de bord
if (isset($_SESSION['login'])) {
    header('Location: tableau-de-bord.php');
    exit();
}

// variable erreur
$erreur = '';

// formulaire soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // nettoyage donnee formulaire
    $login = trim($_POST['login']);
    $mot_de_passe = trim($_POST['mot_de_passe']);

    // recherche login en bdd
    $requete = $pdo->prepare("SELECT * FROM utilisateurs WHERE login = :login");
    $requete->execute([':login' => $login]);
    $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);

    // profil bloque
    if ($utilisateur && $utilisateur['profil_bloque']) {

        // calcul fin blocage
        $fin_blocage = new DateTime($utilisateur['date_blocage']);
        $fin_blocage->modify('+5 minutes');
        $maintenant = new DateTime();

        // deblocage automatique apres 5 min
        if ($maintenant >= $fin_blocage) {
            $deblocage = $pdo->prepare("UPDATE utilisateurs SET profil_bloque = 0, date_blocage = NULL WHERE login = :login");
            $deblocage->execute([':login' => $login]);
            
            // reinitialisation du compteur des tentatives echouees
            $reset_tentatives = $pdo->prepare("DELETE FROM connexions WHERE login = :login AND succes = 0");
            $reset_tentatives->execute([':login' => $login]);
            
            $erreur = "Compte debloque, vous pouvez reessayer.";

        } else {
            // nouveau calcul independant du temps restant
            $fin_blocage2 = new DateTime($utilisateur['date_blocage']);
            $fin_blocage2->modify('+5 minutes');
            $maintenant2 = new DateTime();
            $diff = $fin_blocage2->diff($maintenant2);
            $minutes_totales = ($diff->h * 60) + $diff->i;
            $secondes_affichage = $diff->s;
            $erreur = "Compte bloque. Il reste " . $minutes_totales . " minute(s) et " . $secondes_affichage . " seconde(s).";
        }

    } else {

        // comptage echec 24h
        $requete_tentatives = $pdo->prepare("
            SELECT COUNT(*) as nb_echecs 
            FROM connexions 
            WHERE login = :login 
            AND succes = 0 
            AND date_tentative >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        $requete_tentatives->execute([':login' => $login]);
        $tentatives = $requete_tentatives->fetch(PDO::FETCH_ASSOC);

        // 3 echec -> blocage profil
        if ($tentatives['nb_echecs'] >= 3) {

            // enregistrement echec avant blocage
            $log = $pdo->prepare("
                INSERT INTO connexions (login, date_tentative, heure_tentative, succes) 
                VALUES (:login, CURDATE(), CURTIME(), 0)
            ");
            $log->execute([':login' => $login]);

            // mise a jour blocage + date blocage
            $blocage = $pdo->prepare("UPDATE utilisateurs SET profil_bloque = 1, date_blocage = NOW() WHERE login = :login");
            $blocage->execute([':login' => $login]);

            $erreur = "Compte bloque. Il reste 5 minute(s) et 0 seconde(s).";

        } else {

            // verification mot de passe
            if ($utilisateur && $mot_de_passe === $utilisateur['mot_de_passe']) {

                // login en session
                $_SESSION['login'] = $login;

                // enregistrement connexion reussie
                $log = $pdo->prepare("
                    INSERT INTO connexions (login, date_tentative, heure_tentative, succes) 
                    VALUES (:login, CURDATE(), CURTIME(), 1)
                ");
                $log->execute([':login' => $login]);

                // redirection tableau de bord
                header('Location: tableau-de-bord.php');
                exit();

            } else {

                // enregistrement echec connexion
                $log = $pdo->prepare("
                    INSERT INTO connexions (login, date_tentative, heure_tentative, succes) 
                    VALUES (:login, CURDATE(), CURTIME(), 0)
                ");
                $log->execute([':login' => $login]);

                $erreur = "Login ou mot de passe incorrect.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion</title>
    <!-- lien css -->
    <link rel="stylesheet" href="../styles/style.css">
</head>
<body>

    <div class="conteneur">

        <!-- nom du developpeur -->
        <p class="developpeur">Developpe par : Kylian</p>

        <h1>Connexion</h1>

        <!-- affichage erreur -->
        <?php if ($erreur): ?>
            <p class="erreur"><?php echo htmlspecialchars($erreur); ?></p>
        <?php endif; ?>

        <!-- formulaire connexion -->
        <form method="POST" action="">

            <label for="login">Login</label>
            <input type="text" id="login" name="login" required>

            <label for="mot_de_passe">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" required>

            <button type="submit">Se connecter</button>

        </form>

        <!-- lien inscription -->
        <a href="inscription.php">Creer un compte</a>

    </div>

</body>
</html>