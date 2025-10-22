<?php
// Démarre la session
session_start();

// Inclut la connexion à la base de données
include 'db_connect.php';

// Récupère les catégories
$stmt = $pdo->query('SELECT * FROM categories');
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <title>Accueil - Mon E-commerce</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Inclut la barre de navigation -->
    <?php include 'includes/nav.php'; ?>

    <!-- Message de déconnexion -->
    <?php if (isset($_GET['logout']) && $_GET['logout'] == 1): ?>
        <p class="success">Vous avez été déconnecté avec succès.</p>
    <?php endif; ?>

    <!-- En-tête avec fond cyber -->
    <header class="header">
        <div class="header-content">
            <h1>_CYBER_SHOP_</h1>
            <p>Entrez dans la matrice du e-commerce. Découvrez notre collection de produits Hacking et Vêtements.</p>
            <a href="category.php" class="cta-button">[ACCÉDER À LA BOUTIQUE]</a>
        </div>
    </header>

    <!-- Section des catégories en vedette -->
    <section class="categories">
        <h2>Nos Catégories</h2>
        <div class="category-list">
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
        </div>
    </section>
</body>
</html>