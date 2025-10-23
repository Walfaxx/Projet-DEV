<?php
session_start();

include 'db_connect.php';

if (!isset($_SESSION['isLoggedIn']) || $_SESSION['isLoggedIn'] !== true) {
    header('Location: login.php?redirect=checkout');
    exit;
}

$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare('SELECT SUM(quantity) as total FROM cart WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $cart_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_order'])) {
    // Validate required fields
    $shipping_address = trim($_POST['shipping-address'] ?? '');
    $shipping_city = trim($_POST['shipping-city'] ?? '');
    $billing_address = trim($_POST['billing-address'] ?? '');
    $billing_city = trim($_POST['billing-city'] ?? '');

    if (empty($shipping_address) || empty($shipping_city) || empty($billing_address) || empty($billing_city)) {
        $error = 'Veuillez remplir toutes les adresses.';
    } else {
        try {
            // Begin transaction
            $pdo->beginTransaction();

            // Fetch cart items for user (include product name and price)
            $stmt = $pdo->prepare('SELECT c.product_id, c.quantity, p.price, p.name FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($items)) {
                throw new Exception('Votre panier est vide.');
            }

            // Calculate total
            $total = 0.00;
            foreach ($items as $it) {
                $total += $it['price'] * $it['quantity'];
            }

            // product_names column removed from DB; we don't build it anymore

            // Get user email
            $user_email = null;
            if (isset($_SESSION['user_id'])) {
                $stmtU = $pdo->prepare('SELECT email FROM users WHERE id = ?');
                $stmtU->execute([$_SESSION['user_id']]);
                $u = $stmtU->fetch(PDO::FETCH_ASSOC);
                $user_email = $u ? $u['email'] : null;
            }

            // Insert order with prix and user_email
            $stmt = $pdo->prepare('INSERT INTO orders (user_id, prix, user_email, shipping_address, shipping_city, billing_address, billing_city) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['user_id'], $total, $user_email, $shipping_address, $shipping_city, $billing_address, $billing_city]);
            $order_id = $pdo->lastInsertId();

                // Insert each product of the order into products_orders
                $stmtPO = $pdo->prepare('INSERT INTO products_orders (order_id, product_id, product_name, quantity, unit_price) VALUES (?, ?, ?, ?, ?)');
                foreach ($items as $it) {
                    $stmtPO->execute([$order_id, $it['product_id'], $it['name'], $it['quantity'], $it['price']]);
                }

            // Clear user's cart
            $stmt = $pdo->prepare('DELETE FROM cart WHERE user_id = ?');
            $stmt->execute([$_SESSION['user_id']]);

            $pdo->commit();

            // Redirect to order success page
            header('Location: order_success.php?order_id=' . $order_id);
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Une erreur est survenue lors de la création de la commande : ' . $e->getMessage();
        }
    }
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
    <?php include 'includes/nav.php'; ?>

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