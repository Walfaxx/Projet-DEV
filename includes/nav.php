<?php
// Compte les articles dans le panier
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    // Utilisateur connecté : compter uniquement les articles liés à user_id
    $stmt = $pdo->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
} elseif (isset($_SESSION['session_id'])) {
    // Utilisateur non connecté : compter les articles liés à session_id
    $stmt = $pdo->prepare("SELECT SUM(quantity) as total FROM cart WHERE session_id = ?");
    $stmt->execute([$_SESSION['session_id']]);
    $cart_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
}

// Récupère l'email de l'utilisateur connecté, si applicable
$user_email = '';
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare('SELECT email FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $user_email = $user ? $user['email'] : '';
}
?>

<!-- Barre de navigation commune à toutes les pages -->
<nav>
    <div class="logo">Mon E-commerce</div>
    <ul>
        <li><a href="index.php">Accueil</a></li>
        <li><a href="category.php">Catégories</a></li>
        <li><a href="cart.php">Panier (<?php echo $cart_count; ?>)</a></li>
        <li><a href="contact.php">Contact</a></li>
        <?php if (isset($_SESSION['isLoggedIn']) && $_SESSION['isLoggedIn'] === true): ?>
            <li><span><?php echo htmlspecialchars($user_email); ?></span></li>
            <li><a href="logout.php">Déconnexion</a></li>
        <?php else: ?>
            <li><a href="login.php">Connexion/Inscription</a></li>
        <?php endif; ?>
    </ul>
</nav>