<?php
// Démarre la session
session_start();

// Vide les données de session et détruit la session
$_SESSION = [];
session_destroy();

// Retour à la connexion
header('Location: connexion.php');
exit();
?>