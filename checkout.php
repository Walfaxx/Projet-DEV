<?php
// Démarre la session
session_start();

// Inclut la connexion à la base de données
include 'db_connect.php';

// Vérifie si l'utilisateur est connecté
if (!isset($_SESSION['isLoggedIn']) || $_SESSION['isLoggedIn'] !== true) {
    header('Location: login.php?redirect=checkout');
    exit;
}

// Compte les articles dans le panier
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare('SELECT SUM(quantity) as total FROM cart WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $cart_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
}

// Gère la finalisation de la commande
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_order'])) {
    $stmt = $pdo->prepare('DELETE FROM cart WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    header('Location: index.php?order_completed=1');
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalisation - Mon E-commerce</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Inclut la barre de navigation -->
    <?php include 'includes/nav.php'; ?>

    <!-- Formulaire de finalisation de commande -->
    <section class="checkout-form">
        <h2>Finalisation de la commande</h2>
        <form method="POST">
            <h3>Adresse de livraison</h3>
            <label for="shipping-address">Adresse :</label>
            <input type="text" id="shipping-address" name="shipping-address" required>
            <label for="shipping-city">Ville :</label>
            <input type="text" id="shipping-city" name="shipping-city" required>
            <h3>Adresse de facturation</h3>
            <label for="billing-address">Adresse :</label>
            <input type="text" id="billing-address" name="billing-address" required>
            <label for="billing-city">Ville :</label>
            <input type="text" id="billing-city" name="billing-city" required>
            <button type="submit" name="complete_order" class="btn">Payer</button>
        </form>
    </section>
</body>
</html>