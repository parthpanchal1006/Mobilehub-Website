<?php
if (session_status() == PHP_SESSION_NONE) session_start();

// --- Authentication Check ---
if (!isset($_SESSION['user_id'])) {
    // If a guest tries to add to cart, save it in session and redirect to login
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
        $product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        if ($product_id) {
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }
            $_SESSION['cart'][$product_id] = ($_SESSION['cart'][$product_id] ?? 0) + 1;
        }
    }
    header('Location: login.php?error=login_required_cart');
    exit();
}

// Database connection
$host = 'localhost';
$dbname = 'MobileHub';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$user_id = $_SESSION['user_id'];

// --- Cart Actions (Database-Driven) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle checkout of all cart items (multi-order) regardless of product_id
    if (isset($_POST['checkout_all'])) {
        // Fetch all cart items for the current user
        $stmt = $pdo->prepare("\n            SELECT p.product_id, p.name, p.price, p.brand, c.quantity, c.storage, c.ram\n            FROM cart c\n            JOIN products p ON c.product_id = p.product_id\n            WHERE c.user_id = ?\n        ");
        $stmt->execute([$user_id]);
        $items = $stmt->fetchAll();

        if (!empty($items)) {
            // Price multipliers based on storage size (align with buy_now.php)
            $storageMultipliers = [
                '128' => 1.0,
                '256' => 1.3,
                '512' => 1.6,
            ];

            // Insert one order (and payment placeholder) per item
            foreach ($items as $it) {
                $unitPrice = (float)$it['price'] * ($storageMultipliers[$it['storage']] ?? 1.0);
                $quantity = (int)$it['quantity'];
                if ($quantity < 1) { $quantity = 1; }
                if ($quantity > 3) { $quantity = 3; }

                $subtotal = $unitPrice * $quantity;
                $cgst = $subtotal * 0.09;
                $sgst = $subtotal * 0.09;
                $total = $subtotal + $cgst + $sgst;

                // Create order row
                $orderDate = date('Y-m-d H:i:s');
                $status = 'Confirmed'; // Default for multi-checkout; payment marked pending for COD
                $stmtOrder = $pdo->prepare("INSERT INTO `order` (user_id, product_id, quantity, price, total_price, order_date, status, storage, ram) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmtOrder->execute([$user_id, $it['product_id'], $quantity, $unitPrice, $total, $orderDate, $status, $it['storage'], $it['ram']]);
                $newOrderId = $pdo->lastInsertId();

                // Record a payment row with COD pending so orders page shows status
                try {
                    $stmtPay = $pdo->prepare("INSERT INTO payment (order_id, user_id, payment_method, payment_status) VALUES (?, ?, ?, ?)");
                    $stmtPay->execute([$newOrderId, $user_id, 'COD', 'Pending']);
                } catch (Exception $e) {
                    // If payment table/schema differs, ignore gracefully
                }
            }

            // Clear cart for this user
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$user_id]);
        }

        // Redirect to orders page
        header('Location: orders.php');
        exit();
    }

    $product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    
    if ($product_id) {
        // Add to cart
        if (isset($_POST['add_to_cart'])) {
            $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT) ?: 1;
            $storage = $_POST['storage'] ?? '128';
            $ram = $_POST['ram'] ?? '8GB';
            
            // Check if quantity exceeds limit
            if ($quantity > 3) {
                $quantity = 3;
            }
            
            $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity, storage, ram) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + ?, 3), storage = ?, ram = ?");
            $stmt->execute([$user_id, $product_id, $quantity, $storage, $ram, $quantity, $storage, $ram]);
        }
        // Update quantity
        elseif (isset($_POST['update_quantity'])) {
            $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
            if ($quantity > 0) {
                // Enforce quantity limit of 3
                if ($quantity > 3) {
                    $quantity = 3;
                }
                $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
                $stmt->execute([$quantity, $user_id, $product_id]);
            } else {
                $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
                $stmt->execute([$user_id, $product_id]);
            }
        }
        // Remove from cart
        elseif (isset($_POST['remove_from_cart'])) {
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$user_id, $product_id]);
        }
    }
    // Redirect to the cart page to prevent form resubmission
    $redirect_url = isset($_POST['return_url']) ? $_POST['return_url'] : 'cart.php';
    header('Location: ' . $redirect_url);
    exit();
}

// --- Fetch Cart Products for Display from Database ---
$cart_products = [];
$total_price = 0;

$stmt = $pdo->prepare("
    SELECT p.product_id, p.name, p.price, p.image, p.brand, c.quantity, c.storage, c.ram
    FROM cart c
    JOIN products p ON c.product_id = p.product_id
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$fetched_products = $stmt->fetchAll();

foreach ($fetched_products as $product) {
    $subtotal = $product['price'] * $product['quantity'];
    $total_price += $subtotal;
    $cart_products[] = [
        'id' => $product['product_id'],
        'name' => $product['name'],
        'price' => $product['price'],
        'image' => $product['image'],
        'brand' => $product['brand'],
        'quantity' => $product['quantity'],
        'storage' => $product['storage'],
        'ram' => $product['ram'],
        'subtotal' => $subtotal
    ];
}
?>
<?php

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Your Shopping Cart</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" />
  <style>
    /* Add your existing header/footer/global styles here */
    :root { --blue: #2196f3; --text: #222; }
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
    body { background-color: #f5f5f5; }
    header { background-color: #fff; padding: 15px 30px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #ddd; position: sticky; top: 0; z-index: 1000; }
    .logo img { width: 45px; height: 45px; border-radius: 50%; object-fit: cover; }
    .search-bar { flex: 1; margin: 0 40px; }
    .search-bar input { width: 100%; padding: 8px 12px; border: 1px solid #ccc; border-radius: 20px; }
    .nav-icons { display: flex; align-items: center; gap: 25px; }
    .nav-icons a { text-decoration: none; color: #333; font-size: 16px; display: flex; align-items: center; gap: 6px; }
    .nav-icons a:hover { color: var(--blue); }
    .user-menu { position: relative; display: inline-block; }
    .user-name { color: var(--blue); font-weight: 600; cursor: pointer; padding: 8px 12px; border-radius: 20px; background: rgba(33, 150, 243, 0.1); transition: all 0.3s ease; }
    .user-name:hover { background: rgba(33, 150, 243, 0.2); }
    .user-dropdown { position: absolute; top: 100%; right: 0; background: white; border-radius: 10px; box-shadow: 0 8px 25px rgba(0,0,0,0.15); min-width: 180px; opacity: 0; visibility: hidden; transform: translateY(-10px); transition: all 0.3s ease; z-index: 1000; }
    .user-menu:hover .user-dropdown { opacity: 1; visibility: visible; transform: translateY(0); }
    .user-dropdown a { display: block; padding: 12px 16px; color: var(--text); text-decoration: none; border-bottom: 1px solid #f0f0f0; transition: background 0.3s ease; }
    .user-dropdown a:last-child { border-bottom: none; }
    .user-dropdown a:hover { background: #f8f9fa; color: var(--blue); }
    .footer { width: 100%; margin-top: 60px; }
    .footer-main { background: #f5f5f5; padding: 40px 5vw; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 40px; }
    .footer-logo { display: flex; flex-direction: column; }
    .footer-logo img { width: 125px; height: 125px; border-radius: 50%; margin-bottom: 10px; }
    .footer-logo p { color: #333; font-size: 14px; }
    .footer-contact { min-width: 200px; }
    .footer-contact h3 { font-size: 18px; margin-bottom: 10px; color: #333; }
    .footer-contact p { margin: 4px 0; font-size: 14px; color: #555; }

    .footer-bottom { background: var(--blue); color: #fff; text-align: center; padding: 15px 5vw; font-size: 14px; }

    /* Cart Page Specific Styles */
    .cart-container { max-width: 1100px; margin: 40px auto; padding: 0 20px; }
    .cart-header { font-size: 2rem; font-weight: 600; color: var(--text); margin-bottom: 24px; }
    .cart-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 32px; align-items: flex-start; }
    .cart-items { background: #fff; border-radius: 16px; padding: 24px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
    .cart-item { display: flex; align-items: center; gap: 20px; padding-bottom: 20px; margin-bottom: 20px; border-bottom: 1px solid #eee; }
    .cart-item:last-child { border-bottom: none; }
    .cart-item-img { width: 80px; height: 80px; object-fit: contain; }
    .cart-item-details { flex: 1; }
    .cart-item-name { font-weight: 600; margin-bottom: 4px; }
    .cart-item-price { color: var(--blue); }
    .cart-item-specs { font-size: 0.9rem; color: #666; margin-top: 4px; }
    .cart-item-actions { display: flex; align-items: center; gap: 12px; }
    .quantity-form { display: flex; align-items: center; }
    .quantity-input { width: 40px; text-align: center; border: 1px solid #ccc; border-radius: 6px; padding: 4px; }
    .remove-btn { background: none; border: none; color: #e74c3c; cursor: pointer; font-size: 1.2rem; }
    .cart-empty { text-align: center; padding: 80px 20px; background: #fff; border-radius: 16px; }
    .cart-empty h2 { font-size: 1.5rem; margin-bottom: 16px; }
    .cart-empty a { color: var(--blue); text-decoration: none; font-weight: 600; }
    .checkout-btn { width: 100%; padding: 14px; background: var(--blue); color: #fff; border: none; border-radius: 8px; font-size: 1.1rem; font-weight: 600; cursor: pointer; margin-top: 20px; transition: background 0.2s; }
    .checkout-btn:hover { background: #1769aa; }
    .buy-now-container {
        background: #fff;
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        padding: 24px 32px;
        margin: 32px 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        min-width: 220px;
    }
  </style>
</head>
<body>
  <!-- Header -->
  <header>
    <div class="logo"><a href="index.php"><img src="Img/img_logo.png" alt="MobileHub Logo" /></a></div>
    <div class="search-bar"><form action="products.php" method="GET"><input type="text" name="search" placeholder="Search mobiles" /></form></div>
    <div class="nav-icons">
      <a href="index.php"><i class="fas fa-home"></i> Home</a>
      <a href="products.php"><i class="fas fa-mobile-alt"></i> Products</a>
      <?php if (isset($_SESSION['user_id'])): ?>
        <div class="user-menu">
          <span class="user-name">
            <i class="fas fa-user"></i> 
            <?php echo htmlspecialchars($_SESSION['user_name']); ?>
          </span>
          <div class="user-dropdown">
            <a href="profile.php"><i class="fas fa-user-circle"></i> Profile</a>
            <a href="orders.php"><i class="fas fa-shopping-bag"></i> Orders</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </header>

  <main>
    <div class="cart-container">
      <h1 class="cart-header">Your Cart</h1>
      <?php if (empty($cart_products)): ?>
        <div class="cart-empty">
          <h2>Your cart is empty.</h2>
          <p>Looks like you haven't added anything to your cart yet.</p>
          <a href="products.php">Start Shopping</a>
        </div>
      <?php else: ?>
        <div class="cart-grid">
          <?php if (!empty($cart_products)): ?>
            <div class="cart-items">
                <?php foreach ($cart_products as $item): ?>
                    <div class="cart-item">
                        <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="cart-item-img">
                        <div class="cart-item-details">
                            <div class="cart-item-name"><?= htmlspecialchars($item['name']) ?></div>
                            <div class="cart-item-price">₹<?= number_format($item['price']) ?></div>
                            <?php if (isset($item['storage']) && isset($item['ram'])): ?>
                                <div class="cart-item-specs">
                                    Storage: <?= htmlspecialchars($item['storage']) ?>GB
                                    <?php if (strtolower($item['brand'] ?? '') !== 'apple'): ?>
                                        | RAM: <?= htmlspecialchars($item['ram']) ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="cart-item-actions">
                            <form method="post" action="cart.php" class="quantity-form">
                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                <select name="quantity" onchange="this.form.submit()" class="quantity-input">
                                    <option value="1" <?= $item['quantity'] == 1 ? 'selected' : '' ?>>1</option>
                                    <option value="2" <?= $item['quantity'] == 2 ? 'selected' : '' ?>>2</option>
                                    <option value="3" <?= $item['quantity'] == 3 ? 'selected' : '' ?>>3</option>
                                </select>
                                <input type="hidden" name="update_quantity" value="1">
                            </form>
                            <form method="post" action="cart.php" style="display: inline;">
                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                <button type="submit" name="remove_from_cart" class="remove-btn" title="Remove Item"><i class="fas fa-trash-alt"></i></button>
                            </form>
                            <a href="buy_now.php?product_id=<?= $item['id'] ?>&storage=<?= htmlspecialchars($item['storage'] ?? '128') ?>&ram=<?= htmlspecialchars($item['ram'] ?? '8GB') ?>" class="checkout-btn" style="display:inline-block; text-decoration:none; margin-left:12px;">Buy Now</a>
                        </div>
                    </div>
                <?php endforeach; ?>
                <!-- Checkout All Button (show only when 2+ items in cart) -->
                <?php if (count($cart_products) >= 2): ?>
                <form method="post" action="cart.php" style="margin-top: 10px;">
                    <button type="submit" name="checkout_all" class="checkout-btn">Checkout All (COD)</button>
                </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </main>
  
  <!-- Footer -->
  <footer class="footer">
    <div class="footer-main">
      <div class="footer-logo"><img src="Img/img_logo.png" alt="MobileHub Logo"><p>MobileHub &copy; 2025. All rights reserved.</p></div>
      <div class="footer-contact"><h3>Contact Us</h3><p>Email: support@mobilehub.com</p><p>Phone: +91 98765 43210</p><p>Address: Ahmedabad, Gujarat, India</p></div>

    </div>
    <div class="footer-bottom"><p>Stay connected with us!</p></div>
  </footer>
</body>
</html> 