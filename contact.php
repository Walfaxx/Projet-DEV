<?php
// Démarre la session
session_start();

// Inclut la connexion à la base de données
include 'db_connect.php';

// Compte les articles dans le panier
$cart_count = 0;
if (isset($_SESSION['session_id']) || isset($_SESSION['user_id'])) {
    $identifier = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : $_SESSION['session_id'];
    $field = isset($_SESSION['user_id']) ? 'user_id' : 'session_id';
    $stmt = $pdo->prepare("SELECT SUM(quantity) as total FROM cart WHERE $field = ?");
    $stmt->execute([$identifier]);
    $cart_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
}

// Gère l'envoi du formulaire de contact
$message_sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $message_sent = true;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - Mon E-commerce</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Inclut la barre de navigation -->
    <?php include 'includes/nav.php'; ?>

    <!-- Formulaire de contact -->
    <section class="contact-form">
        <h2>Nous contacter</h2>
        <?php if ($message_sent): ?>
            <p class="success">Message envoyé !</p>
        <?php endif; ?>
        <form method="POST">
            <label for="name">Nom :</label>
            <input type="text" id="name" name="name" required>
            <label for="email">Email :</label>
            <input type="email" id="email" name="email" required>
            <label for="message">Message :</label>
            <textarea id="message" name="message" required></textarea>
            <button type="submit" name="send_message" class="btn">Envoyer</button>
        </form>
    </section>
</body>
</html>