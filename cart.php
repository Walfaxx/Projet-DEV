<?php
// Démarre la session
session_start();

// Inclut la connexion à la base de données
include 'db_connect.php';

// Gère la suppression d'un article du panier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_item'])) {
    $cart_item_id = (int)$_POST['cart_item_id'];
    // Vérifie que l'article appartient à l'utilisateur ou à la session
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare('DELETE FROM cart WHERE id = ? AND user_id = ?');
        $stmt->execute([$cart_item_id, $_SESSION['user_id']]);
    } elseif (isset($_SESSION['session_id'])) {
        $stmt = $pdo->prepare('DELETE FROM cart WHERE id = ? AND session_id = ?');
        $stmt->execute([$cart_item_id, $_SESSION['session_id']]);
    }
    // Redirige avec un message de confirmation
    header('Location: cart.php?removed=1');
    exit;
}

// Compte les articles dans le panier et calcule le total
$cart_items = [];
$total = 0;
if (isset($_SESSION['user_id'])) {
    // Utilisateur connecté : récupérer les articles liés à user_id
    $stmt = $pdo->prepare("
        SELECT c.*, p.name, p.price 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} elseif (isset($_SESSION['session_id'])) {
    // Utilisateur non connecté : récupérer les articles liés à session_id
    $stmt = $pdo->prepare("
        SELECT c.*, p.name, p.price 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.session_id = ?
    ");
    $stmt->execute([$_SESSION['session_id']]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}
$cart_count = count($cart_items) > 0 ? array_sum(array_column($cart_items, 'quantity')) : 0;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panier - Mon E-commerce</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Inclut la barre de navigation -->
    <?php include 'includes/nav.php'; ?>

    <!-- Contenu du panier -->
    <section class="cart">
        <h2>Votre Panier</h2>
        <?php if (isset($_GET['removed']) && $_GET['removed'] == 1): ?>
            <p class="success">Article retiré du panier !</p>
        <?php endif; ?>
        <?php if (empty($cart_items)): ?>
            <p>Votre panier est vide.</p>
        <?php else: ?>
            <div id="cart-items">
                <?php foreach ($cart_items as $item): ?>
                    <div class="cart-item">
                        <span><?php echo htmlspecialchars($item['name']); ?> (x<?php echo $item['quantity']; ?>)</span>
                        <span><?php echo $item['price'] * $item['quantity']; ?>€</span>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="cart_item_id" value="<?php echo $item['id']; ?>">
                            <button type="submit" name="remove_item" class="btn remove-btn">Retirer</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
            <p id="cart-total">Total : <?php echo $total; ?>€</p>
            <form method="POST" action="checkout.php">
                <button type="submit" name="proceed_to_order" class="btn">Commander</button>
            </form>
        <?php endif; ?>
    </section>
</body>
</html>