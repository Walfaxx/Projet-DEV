<?php
// Démarre la session
session_start();

// Génère un session_id unique si non défini
if (!isset($_SESSION['session_id'])) {
    $_SESSION['session_id'] = session_id();
}

// Inclut la connexion à la base de données
include 'db_connect.php';

// Récupère l'ID du produit depuis l'URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

// Gère l'ajout au panier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart']) && $product) {
    $identifier = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : $_SESSION['session_id'];
    $field = isset($_SESSION['user_id']) ? 'user_id' : 'session_id';
    
    // Vérifie si le produit est déjà dans le panier
    $stmt = $pdo->prepare("SELECT * FROM cart WHERE $field = ? AND product_id = ?");
    $stmt->execute([$identifier, $product_id]);
    $cart_item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($cart_item) {
        // Met à jour la quantité
        $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + 1 WHERE id = ?");
        $stmt->execute([$cart_item['id']]);
    } else {
        // Ajoute un nouvel article
        $stmt = $pdo->prepare("INSERT INTO cart ($field, product_id, quantity) VALUES (?, ?, 1)");
        $stmt->execute([$identifier, $product_id]);
    }
    
    header('Location: product.php?id=' . $product_id . '&added=1');
    exit;
}

// Compte les articles dans le panier
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
} elseif (isset($_SESSION['session_id'])) {
    $stmt = $pdo->prepare("SELECT SUM(quantity) as total FROM cart WHERE session_id = ?");
    $stmt->execute([$_SESSION['session_id']]);
    $cart_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produit - Mon E-commerce</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Inclut la barre de navigation -->
    <?php include 'includes/nav.php'; ?>

    <!-- Détails du produit -->
    <section class="product-details">
        <?php if ($product): ?>
            <?php if (!empty($product['image'])): ?>
                <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image">
            <?php else: ?>
                <img src="images/placeholder.jpg" alt="Image non disponible" class="product-image">
            <?php endif; ?>
            <h2><?php echo htmlspecialchars($product['name']); ?></h2>
            <p><?php echo htmlspecialchars($product['description']); ?></p>
            <p><?php echo htmlspecialchars($product['price']); ?>€</p>
            <form method="POST">
                <button type="submit" name="add_to_cart" class="btn">Ajouter au panier</button>
            </form>
            <?php if (isset($_GET['added'])): ?>
                <p class="success">Produit ajouté au panier !</p>
            <?php endif; ?>
        <?php else: ?>
            <p>Produit non trouvé.</p>
        <?php endif; ?>
    </section>
</body>
</html>