<?php
if (session_status() == PHP_SESSION_NONE) session_start();

// Database connection
$host = 'localhost';
$dbname = 'MobileHub';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ]);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// --- Get Cart Count ---
$cart_item_count = 0;
if (isset($_SESSION['user_id'])) {
    // For logged-in users, count items from the database
    $stmt = $pdo->prepare("SELECT SUM(quantity) as total_items FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $row = $stmt->fetch();
    $cart_item_count = $row['total_items'] ?? 0;
} else {
    // For guests, count items from the session
    $cart_item_count = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
}

// --- Product Fetching Logic ---
$selected_brand = isset($_GET['brand']) ? strtolower($_GET['brand']) : '';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

$products = [];
$page_title = 'All Products';

try {
    if (!empty($search_query)) {
        // --- Handle Search Query ---
        $page_title = "Search Results for \"" . htmlspecialchars($search_query) . "\"";
        $searchTerm = '%' . $search_query . '%';
        $stmt = $pdo->prepare("SELECT * FROM products WHERE name LIKE ? OR brand LIKE ? OR description LIKE ? ORDER BY RAND()");
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    } elseif (!empty($selected_brand)) {
        // --- Handle Brand Filter ---
        $page_title = ucfirst($selected_brand) . " Products";
        $stmt = $pdo->prepare("SELECT * FROM products WHERE LOWER(brand) = ? ORDER BY RAND()");
        $stmt->execute([$selected_brand]);
    } else {
        // --- Get All Products ---
        $stmt = $pdo->prepare("SELECT * FROM products ORDER BY RAND()");
        $stmt->execute();
    }
    $products = $stmt->fetchAll();
} catch(PDOException $e) {
    // Handle error or set products to empty array
    $products = [];
}

// Define which brands to show based on the parameter
$show_apple = empty($selected_brand) || $selected_brand === 'apple';
$show_samsung = empty($selected_brand) || $selected_brand === 'samsung';
$show_oneplus = empty($selected_brand) || $selected_brand === 'oneplus';
$show_vivo = empty($selected_brand) || $selected_brand === 'vivo';
$show_oppo = empty($selected_brand) || $selected_brand === 'oppo';
$show_realme = empty($selected_brand) || $selected_brand === 'realme';
$show_google = empty($selected_brand) || $selected_brand === 'google';

$brandImages = [
  'apple' => 'logo1.png',
  'samsung' => 'sam2.png',
  'oppo' => 'oppo3.png',
  'vivo' => 'vivo.png',
  'oneplus' => 'oneplus.png',
  'realme' => 'realme.png',
  'google' => 'google.png'
];
?>
<?php

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($page_title) ?> - MobileHub</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" />

  <style>
    :root {
      --blue: #2196f3;
      --text: #222;
      --star: #f9ca1c;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
    }

    body {
      background-color: #f5f5f5;
    }

    header {
      background-color: #fff;
      padding: 15px 30px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 1px solid #ddd;
      position: sticky;
      top: 0;
      z-index: 1000;
    }

    .logo img {
      width: 45px;
      height: 45px;
      border-radius: 50%;
      object-fit: cover;
    }

    .search-bar {
      flex: 1;
      margin: 0 40px;
    }

    .search-bar input {
      width: 100%;
      padding: 8px 12px;
      border: 1px solid #ccc;
      border-radius: 20px;
    }

    .nav-icons {
      display: flex;
      align-items: center;
      gap: 25px;
    }

    .nav-icons a {
      text-decoration: none;
      color: #333;
      font-size: 16px;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .nav-icons a:hover {
      color: var(--blue);
    }

    .user-menu {
      position: relative;
      display: inline-block;
    }

    .user-name {
      color: var(--blue);
      font-weight: 600;
      cursor: pointer;
      padding: 8px 12px;
      border-radius: 20px;
      background: rgba(33, 150, 243, 0.1);
      transition: all 0.3s ease;
    }

    .user-name:hover {
      background: rgba(33, 150, 243, 0.2);
    }

    .user-dropdown {
      position: absolute;
      top: 100%;
      right: 0;
      background: white;
      border-radius: 10px;
      box-shadow: 0 8px 25px rgba(0,0,0,0.15);
      min-width: 180px;
      opacity: 0;
      visibility: hidden;
      transform: translateY(-10px);
      transition: all 0.3s ease;
      z-index: 1000;
    }

    .user-menu:hover .user-dropdown {
      opacity: 1;
      visibility: visible;
      transform: translateY(0);
    }

    .user-dropdown a {
      display: block;
      padding: 12px 16px;
      color: var(--text);
      text-decoration: none;
      border-bottom: 1px solid #f0f0f0;
      transition: background 0.3s ease;
    }

    .user-dropdown a:last-child {
      border-bottom: none;
    }

    .user-dropdown a:hover {
      background: #f8f9fa;
      color: var(--blue);
    }

    .brand-section {
      margin: 40px 0;
      padding: 0 5vw;
    }

    .brand-container {
      background: #fff;
      border-radius: 20px;
      padding: 30px;
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
      margin-bottom: 40px;
      border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .brand-header {
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 30px;
      padding: 20px;
      background: transparent;
      border-radius: 15px;
      box-shadow: none;
    }

    .brand-logo {
      width: 120px;
      height: 120px;
      border-radius: 50%;
      background: white;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }

    .brand-logo img {
      max-width: 80%;
      max-height: 80%;
      object-fit: contain;
    }

    .product-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 30px;
      margin-top: 20px;
    }

    .product-card {
      background: #f5f5f5;
      color: var(--text);
      border-radius: 18px;
      overflow: hidden;
      box-shadow: 0 8px 32px rgba(60, 60, 60, 0.1);
      transition: 0.3s;
      cursor: pointer;
      display: flex;
      flex-direction: column;
      position: relative;
    }

    .product-card:hover {
      box-shadow: 0 12px 36px rgba(60, 60, 60, 0.16);
      transform: translateY(-2px) scale(1.01);
    }

    .product-image {
      width: 100%;
      height: 250px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #fff;
      padding: 20px;
    }

    .product-image img {
      max-width: 90%;
      max-height: 220px;
      object-fit: contain;
    }

    .product-details {
      padding: 18px;
      flex: 1;
      display: flex;
      flex-direction: column;
    }

    .product-name {
      font-size: 1rem;
      font-weight: 600;
      margin-bottom: 8px;
    }

    .product-description {
      font-size: 0.9rem;
      color: #666;
      margin-bottom: 8px;
      line-height: 1.3;
    }

    .price {
      font-size: 1.3rem;
      color: var(--blue);
      font-weight: 700;
    }

    .price span {
      text-decoration: line-through;
      color: #888;
      font-size: 1rem;
      font-weight: 400;
      margin-left: 8px;
    }

    .add-to-cart-btn {
      position: absolute;
      bottom: 18px;
      right: 18px;
      width: 38px;
      height: 38px;
      border-radius: 50%;
      background: rgba(255,255,255,0.25);
      color: #2196f3;
      border: 1.5px solid rgba(255,255,255,0.5);
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 4px 16px rgba(33,150,243,0.10), 0 1.5px 6px rgba(0,0,0,0.08);
      font-size: 18px;
      cursor: pointer;
      transition: background 0.2s, box-shadow 0.2s;
      z-index: 2;
      backdrop-filter: blur(6px);
      -webkit-backdrop-filter: blur(6px);
    }

    .add-to-cart-btn:hover {
      background: rgba(255,255,255,0.45);
      box-shadow: 0 6px 24px rgba(33,150,243,0.18), 0 2px 8px rgba(0,0,0,0.10);
      color: #1769aa;
    }

    footer {
      width: 100%;
      margin-top: 60px;
    }

/* --- Top white section --- */
    .footer-main {
  background: #f5f5f5;  /* 75% white */
      padding: 40px 5vw;
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      gap: 40px;
    }

    .footer-logo {
      display: flex;
      flex-direction: column;
    }

    .footer-logo img {
      width: 125px;
      height: 125px;
      border-radius: 50%;
      margin-bottom: 10px;
    }

    .footer-logo p {
      color: #333;
      font-size: 14px;
    }

    .footer-contact {
      min-width: 200px;
    }

    .footer-contact h3 {
      font-size: 18px;
      margin-bottom: 10px;
      color: #333;
    }

    .footer-contact p {
      margin: 4px 0;
      font-size: 14px;
      color: #555;
    }



/* --- Bottom blue bar --- */
    .footer-bottom {
  background: var(--blue);  /* 25% blue */
  color: #fff;
      text-align: center;
  padding: 15px 5vw;
      font-size: 14px;
    }

    @media (max-width: 768px) {
      .brand-header {
        flex-direction: column;
        text-align: center;
      }

      .brand-title {
        font-size: 2rem;
      }

      .product-grid {
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
      }
    }
  </style>
</head>
<body>
  <header>
    <div class="logo">
      <a href="index.php">
      <img src="img/img_logo.png" alt="MobileHub Logo">
      </a>
    </div>
    <div class="search-bar">
      <form action="products.php" method="GET">
        <input type="text" name="search" placeholder="Search mobiles" value="<?= htmlspecialchars($search_query) ?>">
      </form>
    </div>
    <div class="nav-icons">
      <a href="index.php"><i class="fas fa-home"></i> Home</a>
      <a href="cart.php"><i class="fas fa-shopping-cart"></i> Cart
        <?php if ($cart_item_count > 0): ?>
          <span style="background: var(--blue); color: #fff; border-radius: 50%; padding: 2px 8px; font-size: 12px; margin-left: 4px;"><?= $cart_item_count ?></span>
        <?php endif; ?>
      </a>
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
      <?php else: ?>
        <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
      <?php endif; ?>
    </div>
  </header>

  <!-- Brand Selector Section -->
  <div class="brand-selector" style="display:flex;justify-content:center;gap:32px;margin:40px 0 20px 0;flex-wrap:wrap;">
    <?php
      $brands = [
        'apple' => 'logo1.png',
        'samsung' => 'sam2.png',
        'google' => 'google.png',
        'oppo' => 'oppo3.png',
        'vivo' => 'vivo.png',
        'realme' => 'realme.png',
        'oneplus' => 'oneplus.png'
      ];
      foreach ($brands as $brand => $img) {
        $isSelected = ($selected_brand === $brand);
        echo '<a href="products.php?brand=' . $brand . '" style="text-align:center;text-decoration:none;">';
        echo '<div style="width:80px;height:80px;border-radius:50%;background:' . ($isSelected ? '#2196f3' : '#fff') . ';box-shadow:0 2px 8px rgba(0,0,0,0.08);display:flex;align-items:center;justify-content:center;margin:0 auto;border:1px solid #eee;">';
        echo '<img src="img/' . htmlspecialchars($img) . '" alt="' . ucfirst($brand) . '" style="max-width:60%;max-height:60%;object-fit:contain;">';
        echo '</div>';
        echo '<div style="margin-top:8px;font-size:15px;color:' . ($isSelected ? '#2196f3' : '#333') . ';font-weight:' . ($isSelected ? 'bold' : 'normal') . ';">' . ucfirst($brand) . '</div>';
        echo '</a>';
      }
    ?>
  </div>

  <!-- Brand Sections -->
  <div class="brand-section">
    <div class="brand-container">
      <div class="product-grid" style="margin-top: 0;">
        <?php if (count($products) > 0): ?>
          <?php foreach ($products as $product): ?>
            <?php $slug = urlencode(str_replace(' ', '-', $product['name'])); ?>
            <div class="product-card">
              <a href="product_details.php?name=<?= $slug ?>" style="text-decoration:none;color:inherit;">
                <div class="product-image">
                  <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                </div>
                <div class="product-details">
                  <div class="product-name"><?= htmlspecialchars($product['name']) ?></div>
                  <div class="price">₹<?= number_format($product['price']) ?><?php if (!empty($product['old_price'])): ?> <span>₹<?= number_format($product['old_price']) ?></span><?php endif; ?></div>
                </div>
              </a>
              <form method="POST" action="cart.php">
                <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                <button type="submit" name="add_to_cart" class="add-to-cart-btn" title="Add to Cart"><i class="fas fa-shopping-cart"></i></button>
              </form>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div style="padding:40px 20px;text-align:center;background:#fff;border-radius:12px;width:100%;">
            <h2 style="font-size:1.5rem; margin-bottom: 8px;">No Products Found</h2>
            <p style="color: #666;">
              <?php if (!empty($search_query)): ?>
                Sorry, we couldn't find any products matching "<?= htmlspecialchars($search_query) ?>".
              <?php else: ?>
                There are no products available in this category.
              <?php endif; ?>
            </p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

    <div class="footer-main">
      <div class="footer-logo">
      <img src="Img/img_logo.png" alt="MobileHub Logo">
      <p>MobileHub &copy; 2025. All rights reserved.</p>
      </div>

      <div class="footer-contact">
        <h3>Contact Us</h3>
      <p>Email: support@mobilehub.com</p>
        <p>Phone: +91 98765 43210</p>
      <p>Address: Ahmedabad, Gujarat, India</p>
      </div>


  </div>

    <div class="footer-bottom">
    <p>Stay connected with us!</p>
    </div>
  </footer>

  <script>
  </script>
</body>
</html> 