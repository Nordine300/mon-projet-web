<?php
// demarre la session
session_start();

// inclusion config bdd
require_once 'config.php';

// pas connecte -> connexion
if (!isset($_SESSION['login'])) {
    header('Location: connexion.php');
    exit();
}

// recuperation login en session
$login = $_SESSION['login'];

// recuperation historique connexion par id pour garder ordre exact
$requete = $pdo->prepare("
    SELECT id, date_tentative, heure_tentative, succes 
    FROM connexions 
    WHERE login = :login 
    ORDER BY id DESC
");
$requete->execute([':login' => $login]);
$historique = $requete->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Tableau de bord</title>
    <!-- lien css -->
    <link rel="stylesheet" href="../styles/style.css">
</head>
<body>

    <div class="conteneur">

        <!-- message bienvenue -->
        <h1>Bienvenue, <?php echo htmlspecialchars($login); ?></h1>

        <!-- bouton deconnexion -->
        <a href="deconnexion.php" class="bouton-deconnexion">Se deconnecter</a>

        <h2>Historique de connexion</h2>

        <!-- tableau historique -->
        <?php if (count($historique) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Heure</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- boucle sur chaque tentative -->
                    <?php foreach ($historique as $ligne): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($ligne['date_tentative']); ?></td>
                            <td><?php echo htmlspecialchars($ligne['heure_tentative']); ?></td>
                            <!-- conversion entier pour eviter probleme booleen -->
                            <td class="<?php echo intval($ligne['succes']) === 1 ? 'succes' : 'erreur'; ?>">
                                <?php echo intval($ligne['succes']) === 1 ? 'Reussie' : 'Echouee'; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <!-- aucune tentative trouvee -->
            <p>Aucune tentative de connexion trouvee.</p>
        <?php endif; ?>

    </div>

</body>
</html>