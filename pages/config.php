<?php
// configuration timezone france
date_default_timezone_set('Europe/Paris');

$hote = 'localhost';
$base = 'projet2';
$utilisateur = 'root';
$mot_de_passe = '';

try {
    $pdo = new PDO(
        "mysql:host=$hote;dbname=$base;charset=utf8",
        $utilisateur,
        $mot_de_passe
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // fuseau horaire france
    $pdo->exec("SET time_zone = '+02:00'"); 

} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>