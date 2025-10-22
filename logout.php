<?php
// Démarre la session
session_start();

// Inclut la connexion à la base de données
include 'db_connect.php';

// Déconnecte l'utilisateur sans supprimer le panier
unset($_SESSION['user_id']);
unset($_SESSION['isLoggedIn']);
unset($_SESSION['session_id']); // Supprime le session_id pour repartir de zéro

// Redirige vers la page d'accueil avec un message de confirmation
header('Location: index.php?logout=1');
exit;
?>