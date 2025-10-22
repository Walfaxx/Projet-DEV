<?php
// Démarre la session
session_start();

// Génère un session_id unique si non défini
if (!isset($_SESSION['session_id'])) {
    $_SESSION['session_id'] = session_id();
}

// Inclut la connexion à la base de données
include 'db_connect.php';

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

// Gère la connexion
$login_error = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['isLoggedIn'] = true;
        
        // Transférer et fusionner le panier de session_id à user_id
        if (isset($_SESSION['session_id'])) {
            // Récupérer les articles du panier temporaire (session_id)
            $stmt = $pdo->prepare('SELECT product_id, quantity FROM cart WHERE session_id = ?');
            $stmt->execute([$_SESSION['session_id']]);
            $temp_cart = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($temp_cart as $item) {
                // Vérifier si le produit existe déjà dans le panier de l'utilisateur
                $stmt = $pdo->prepare('SELECT * FROM cart WHERE user_id = ? AND product_id = ?');
                $stmt->execute([$user['id'], $item['product_id']]);
                $existing_item = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existing_item) {
                    // Fusionner : additionner les quantités
                    $stmt = $pdo->prepare('UPDATE cart SET quantity = quantity + ? WHERE id = ?');
                    $stmt->execute([$item['quantity'], $existing_item['id']]);
                } else {
                    // Transférer : insérer comme nouvel article
                    $stmt = $pdo->prepare('INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)');
                    $stmt->execute([$user['id'], $item['product_id'], $item['quantity']]);
                }
            }
            
            // Supprimer le panier temporaire (session_id)
            $stmt = $pdo->prepare('DELETE FROM cart WHERE session_id = ?');
            $stmt->execute([$_SESSION['session_id']]);
        }
        
        $redirect = isset($_GET['redirect']) && $_GET['redirect'] === 'checkout' ? 'checkout.php' : 'index.php';
        header('Location: ' . $redirect);
        exit;
    } else {
        $login_error = true;
    }
}

// Gère l'inscription
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $email = $_POST['reg-email'];
    $password = password_hash($_POST['reg-password'], PASSWORD_DEFAULT);
    try {
        $stmt = $pdo->prepare('INSERT INTO users (email, password) VALUES (?, ?)');
        $stmt->execute([$email, $password]);
        $user_id = $pdo->lastInsertId();
        $_SESSION['user_id'] = $user_id;
        $_SESSION['isLoggedIn'] = true;
        
        // Transférer et fusionner le panier de session_id à user_id
        if (isset($_SESSION['session_id'])) {
            // Récupérer les articles du panier temporaire
            $stmt = $pdo->prepare('SELECT product_id, quantity FROM cart WHERE session_id = ?');
            $stmt->execute([$_SESSION['session_id']]);
            $temp_cart = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($temp_cart as $item) {
                // Vérifier si le produit existe déjà dans le panier de l'utilisateur
                $stmt = $pdo->prepare('SELECT * FROM cart WHERE user_id = ? AND product_id = ?');
                $stmt->execute([$user_id, $item['product_id']]);
                $existing_item = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existing_item) {
                    // Fusionner : additionner les quantités
                    $stmt = $pdo->prepare('UPDATE cart SET quantity = quantity + ? WHERE id = ?');
                    $stmt->execute([$item['quantity'], $existing_item['id']]);
                } else {
                    // Transférer : insérer comme nouvel article
                    $stmt = $pdo->prepare('INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)');
                    $stmt->execute([$user_id, $item['product_id'], $item['quantity']]);
                }
            }
            
            // Supprimer le panier temporaire
            $stmt = $pdo->prepare('DELETE FROM cart WHERE session_id = ?');
            $stmt->execute([$_SESSION['session_id']]);
        }
        
        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        $login_error = true; // En cas d'email déjà utilisé
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion/Inscription - Mon E-commerce</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Inclut la barre de navigation -->
    <?php include 'includes/nav.php'; ?>

    <!-- Formulaire de connexion/inscription -->
    <section class="login-form">
        <h2>Connexion</h2>
        <?php if ($login_error): ?>
            <p class="error">Erreur de connexion ou email déjà utilisé.</p>
        <?php endif; ?>
        <form method="POST">
            <label for="email">Email :</label>
            <input type="email" id="email" name="email" required>
            <label for="password">Mot de passe :</label>
            <input type="password" id="password" name="password" required>
            <button type="submit" name="login" class="btn">Se connecter</button>
        </form>
        <h2>Inscription</h2>
        <form method="POST">
            <label for="reg-email">Email :</label>
            <input type="email" id="reg-email" name="reg-email" required>
            <label for="reg-password">Mot de passe :</label>
            <input type="password" id="reg-password" name="reg-password" required>
            <button type="submit" name="register" class="btn">S'inscrire</button>
        </form>
    </section>
</body>
</html>