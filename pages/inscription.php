<?php
// Démarre la session
session_start();

// Charge la config
require_once 'config.php';

// Déjà connecté -> va au tableau de bord
if (isset($_SESSION['login'])) {
    header('Location: tableau-de-bord.php');
    exit();
}

// Variables pour les erreurs et succès
$erreur = '';
$succes = '';

// Formulaire envoyé ?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Enlève les espaces
    $login = trim($_POST['login']);
    $mot_de_passe = trim($_POST['mot_de_passe']);
    $email = trim($_POST['email']);

    // VÉRIFIE LE MOT DE PASSE - C'EST LA PARTIE IMPORTANTE
    // Y a minimum 12 caractères ?
    if (strlen($mot_de_passe) < 12) {
        $erreur = "Le mot de passe doit faire 12 caractère minimum.";

    // Y a une majuscule ?
    } elseif (!preg_match('/[A-Z]/', $mot_de_passe)) {
        $erreur = "Le mot de passe doit contenir une majuscule.";

    // Y a une minuscule ?
    } elseif (!preg_match('/[a-z]/', $mot_de_passe)) {
        $erreur = "Le mot de passe doit contenir une minuscule.";

    // Y a un chiffre ?
    } elseif (!preg_match('/[0-9]/', $mot_de_passe)) {
        $erreur = "Le mot de passe doit contenir un chiffre.";

    // Y a un caractère spécial ?
    } elseif (!preg_match('/[\W_]/', $mot_de_passe)) {
        $erreur = "Le mot de passe doit contenir un caractère spécial.";

    // Email est bon ?
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = "L'adresse mail n'est pas valide.";

    } else {

        // Vérifie si le login est pas déjà utilisé
        $verif_login = $pdo->prepare("SELECT id FROM utilisateurs WHERE login = :login");
        $verif_login->execute([':login' => $login]);

        // Vérifie si l'email est pas déjà utilisé
        $verif_email = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = :email");
        $verif_email->execute([':email' => $email]);

        if ($verif_login->fetch()) {
            $erreur = "Ce login est déjà utilisé.";

        } elseif ($verif_email->fetch()) {
            $erreur = "Cette adresse mail est déjà utilisée.";

        } else {

            // Crée le compte - youpee !
            $insertion = $pdo->prepare("
                INSERT INTO utilisateurs (login, mot_de_passe, email, profil_bloque) 
                VALUES (:login, :mot_de_passe, :email, 0)
            ");
            $insertion->execute([
                ':login' => $login,
                ':mot_de_passe' => $mot_de_passe,
                ':email' => $email
            ]);

            $succes = "Compte créé avec succès ! Vous pouvez vous connecter.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inscription</title>
    <!-- lien css -->
    <link rel="stylesheet" href="../styles/style.css">
</head>
<body>

    <div class="conteneur">

        <h1>Creer un compte</h1>

        <!-- affichage erreur -->
        <?php if ($erreur): ?>
            <p class="erreur"><?php echo htmlspecialchars($erreur); ?></p>
        <?php endif; ?>

        <!-- affichage succes -->
        <?php if ($succes): ?>
            <p class="succes"><?php echo htmlspecialchars($succes); ?></p>
        <?php endif; ?>

        <!-- formulaire inscription -->
        <form method="POST" action="">

            <label for="login">Login</label>
            <input type="text" id="login" name="login" required>

            <label for="email">Adresse mail</label>
            <input type="email" id="email" name="email" required>

            <label for="mot_de_passe">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" required>

            <!-- rappel regles mot de passe -->
            <ul class="regles">
                <li>12 caractere minimum</li>
                <li>1 majuscule minimum</li>
                <li>1 minuscule minimum</li>
                <li>1 chiffre minimum</li>
                <li>1 caractere special minimum</li>
            </ul>

            <button type="submit">Creer le compte</button>

        </form>

        <!-- lien connexion -->
        <a href="connexion.php">Deja un compte ? Se connecter</a>

    </div>

</body>
</html>