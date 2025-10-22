<?php
// Démarre la session
session_start();

// Inclut la connexion à la base de données
include 'db_connect.php';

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

// Vérifie si une catégorie spécifique est demandée
$category_id = isset($_GET['cat']) ? $_GET['cat'] : '';

// Si aucune catégorie n'est spécifiée, afficher toutes les catégories
if (empty($category_id)) {
    $stmt = $pdo->query('SELECT * FROM categories');
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $page_title = 'Toutes les catégories';
} else {
    // Récupère la catégorie spécifique
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([$category_id]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);
    $page_title = $category ? htmlspecialchars($category['name']) : 'Catégorie inconnue';

    // Récupère les produits de la catégorie
    $stmt = $pdo->prepare('SELECT * FROM products WHERE category_id = ?');
    $stmt->execute([$category_id]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Mon E-commerce</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Inclut la barre de navigation -->
    <?php include 'includes/nav.php'; ?>

    <!-- Section des catégories ou produits -->
    <section class="categories">
        <h2><?php echo $page_title; ?></h2>
        <?php if (empty($category_id)): ?>
            <!-- Afficher toutes les catégories -->
            <div class="category-list">
                <?php if (empty($categories)): ?>
                    <p>Aucune catégorie disponible.</p>
                <?php else: ?>
                    <?php foreach ($categories as $category): ?>
                        <div class="category-item">
                            <?php if (!empty($category['image'])): ?>
                                <img src="<?php echo htmlspecialchars($category['image']); ?>" alt="<?php echo htmlspecialchars($category['name']); ?>" class="product-image">
                            <?php else: ?>
                                <img src="images/placeholder.jpg" alt="Image non disponible" class="product-image">
                            <?php endif; ?>
                            <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                            <a href="category.php?cat=<?php echo htmlspecialchars($category['id']); ?>" class="btn">Voir les produits</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- Afficher les produits de la catégorie -->
            <div class="product-list">
                <?php if (empty($products)): ?>
                    <p>Aucun produit dans cette catégorie. Vérifiez que des produits existent dans la base de données pour category_id = <?php echo htmlspecialchars($category_id); ?>.</p>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <div class="product-item">
                            <?php if (!empty($product['image'])): ?>
                                <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image">
                            <?php else: ?>
                                <img src="images/placeholder.jpg" alt="Image non disponible" class="product-image">
                            <?php endif; ?>
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p><?php echo htmlspecialchars($product['price']); ?>€</p>
                            <a href="product.php?id=<?php echo $product['id']; ?>" class="btn">Voir le produit</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</body>
</html>