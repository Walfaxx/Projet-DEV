<?php
session_start();
include 'db_connect.php';

if (!isset($_GET['order_id'])) {
    header('Location: index.php');
    exit;
}

$order_id = (int)$_GET['order_id'];

$stmt = $pdo->prepare('SELECT o.* FROM orders o WHERE o.id = ?');
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die('Commande introuvable.');
}


?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commande confirmée - Mon E-commerce</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/nav.php'; ?>

    <section class="order-success">
        <h2>Merci pour votre commande !</h2>

        <div class="meta">
            <div class="item">
                <strong>Commande</strong>
                <div>#<?php echo htmlspecialchars($order['id']); ?></div>
            </div>
            <div class="item">
                <strong>Client</strong>
                <div><?php echo htmlspecialchars($order['user_email'] ?? ''); ?></div>
            </div>
            <div class="item">
                <strong>Montant</strong>
                <div><?php echo htmlspecialchars($order['prix']); ?> €</div>
            </div>
        </div>

        <h3>Adresses</h3>
        <div class="addresses">
            <p><strong>Livraison</strong><br><?php echo htmlspecialchars($order['shipping_address']); ?><br><?php echo htmlspecialchars($order['shipping_city']); ?></p>
            <p><strong>Facturation</strong><br><?php echo htmlspecialchars($order['billing_address']); ?><br><?php echo htmlspecialchars($order['billing_city']); ?></p>
        </div>

        <a href="index.php" class="btn">Retour à l'accueil</a>
    </section>
</body>
</html>