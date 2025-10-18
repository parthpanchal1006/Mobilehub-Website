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

// Fetch the product by name from the URL (slug)
$product = null;
if (isset($_GET['name'])) {
    $slug = urldecode($_GET['name']);
    $name = str_replace('-', ' ', $slug);
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE name = ? LIMIT 1");
        $stmt->execute([$name]);
        $product = $stmt->fetch();
    } catch(PDOException $e) {
        $product = null;
    }
}

// Get selected storage from URL parameter or default to product's storage
$selected_storage = isset($_GET['storage']) ? $_GET['storage'] : ($product['storage'] ?? '128');

// Calculate price based on storage selection
$base_price = $product['price'] ?? 0;
$storage_multipliers = [
    '128' => 1.0,
    '256' => 1.3,
    '512' => 1.6
];
$current_price = $base_price * ($storage_multipliers[$selected_storage] ?? 1.0);

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Product Details</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" />
  <style>
    :root {
      --blue: #2196f3;
      --text: #222;
      --star: #f9ca1c;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
    body { background-color: #f5f5f5; }

    .container { max-width: 950px; margin: 24px auto; background: #fff; border-radius: 22px; box-shadow: 0 8px 32px rgba(60,60,60,0.13); padding: 18px 40px; display: flex; gap: 32px; /* align-items: flex-start; */ align-items: unset; }
    .product-img { flex: 1; display: flex; align-items: center; justify-content: center; background: #f7fafd; border-radius: 16px; padding: 32px; min-width: 340px; min-height: 340px; box-shadow: 0 2px 12px rgba(33,150,243,0.07); }
    .product-img img { max-width: 100%; max-height: 340px; object-fit: contain; }
    .product-info { flex: 2; display: flex; flex-direction: column; gap: 24px; }
    .product-name { font-size: 2.2rem; font-weight: 700; color: #222; margin-bottom: 8px; }
    .product-price { font-size: 2rem; color: #2196f3; font-weight: 700; }
    .product-old-price { font-size: 1.2rem; color: #888; text-decoration: line-through; margin-left: 16px; font-weight: 400; }
    .features-title { font-size: 1.15rem; font-weight: 600; color: #2196f3; margin-bottom: 8px; letter-spacing: 0.5px; }
    .product-desc { font-size: 1.08rem; color: #444; margin: 0 0 18px 0; background: #f7fafd; border: 1px solid #e3eaf3; border-radius: 12px; padding: 18px 22px; }
    .product-desc ul { margin: 0; padding-left: 22px; }
    .product-desc li { margin-bottom: 6px; line-height: 1.5; }
    

    
    /* Product Specs */
    .product-specs { 
        font-size: 0.9rem; 
        color: #666; 
        margin: 12px 0; 
        padding: 12px 16px;
        background: #f8f9fa;
        border-radius: 6px;
        border-left: 3px solid var(--blue);
    }
    
    /* Simple Storage and Specs */
    .storage-specs-box {
        margin: 20px 0;
    }
    .box-title {
        font-size: 1rem;
        font-weight: 600;
        color: #333;
        margin-bottom: 12px;
    }
    .storage-options {
        display: flex;
        gap: 8px;
        margin-bottom: 12px;
    }
    .storage-option {
        flex: 1;
        padding: 8px 12px;
        border: 1px solid #ddd;
        border-radius: 4px;
        cursor: pointer;
        background: #fff;
        text-align: center;
    }
    .storage-option.selected {
        border-color: var(--blue);
        background: var(--blue);
        color: white;
    }
    .storage-option .storage-size {
        font-size: 0.9rem;
        font-weight: 600;
    }
    .storage-option .price {
        font-size: 0.8rem;
        margin-top: 2px;
    }
    .specs-info {
        display: flex;
        gap: 16px;
        font-size: 0.9rem;
        color: #666;
    }
    .spec-item {
        flex: 1;
    }
    

    
    .product-actions { display: flex; flex-direction: column; gap: 16px; margin-top: 18px; }
    .btn { padding: 15px 0; border: none; border-radius: 25px; font-size: 1.13rem; font-weight: 600; cursor: pointer; transition: background 0.2s, color 0.2s; width: 100%; display: flex; align-items: center; justify-content: center; }
    .btn-cart { background: #2196f3; color: #fff; }
    .btn-cart:hover { background: #1769aa; }
    .btn-buy { background: #fff; color: #2196f3; border: 2px solid #2196f3; text-decoration: none !important; }
    .btn-buy:hover { background: #e3f2fd; }
    @media (max-width: 900px) { 
        .container { flex-direction: column; padding: 24px 4vw; gap: 24px; } 
        .product-img { min-width: 0; min-height: 220px; padding: 18px; }
        .storage-options { flex-direction: column; }
        .specs-info { flex-direction: column; }
    }
    
    /* Back Button */
    .back-btn {
        display: inline-block;
        margin: 32px 0 0 32px;
        color: #1976d2;
        background: #fff;
        border: 2px solid #1976d2;
        border-radius: 12px;
        padding: 10px 28px;
        font-size: 1.08rem;
        font-weight: 600;
        text-decoration: none;
        letter-spacing: 0.5px;
        box-shadow: 0 2px 8px rgba(21,101,192,0.04);
        transition: background 0.18s, color 0.18s, border 0.18s;
    }
    .back-btn:hover {
        background: #e3f2fd;
        color: #1565c0;
        border-color: #1565c0;
    }
    @media (max-width: 900px) {
        .back-btn {
            display: block;
            margin: 18px auto 0 auto;
            text-align: center;
        }
    }
  </style>
</head>
<body>

  <a href="index.php" class="back-btn">← Back</a>
  <main>
<?php if ($product): ?>
  <div class="container">
    <div class="product-img">
      <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
    </div>
    <div class="product-info">
      <div class="product-name"><?= htmlspecialchars($product['name']) ?></div>
      <div>
        <span class="product-price">₹<?= number_format($current_price) ?></span>
        <?php if (!empty($product['old_price'])): ?>
          <span class="product-old-price">₹<?= number_format($product['old_price']) ?></span>
        <?php endif; ?>
      </div>
      <div class="product-desc">
        <div class="features-title">Key Features</div>
        <?php
          if (!empty($product['description'])) {
            $points = explode("\n", $product['description']);
            echo '<ul>';
            foreach ($points as $point) {
              echo '<li>' . htmlspecialchars(trim($point)) . '</li>';
            }
            echo '</ul>';
          } else {
            echo 'No description available.';
          }
        ?>
      </div>
      
      <!-- Storage & Specifications -->
      <div class="storage-specs-box">
        <div class="box-title">Storage</div>
        
        <div class="storage-options">
          <?php
          $storage_options = ['128', '256', '512'];
          foreach ($storage_options as $storage) {
            $price = $base_price * ($storage_multipliers[$storage] ?? 1.0);
            $is_selected = $selected_storage === $storage;
            ?>
            <div class="storage-option <?= $is_selected ? 'selected' : '' ?>" 
                 onclick="selectStorage('<?= $storage ?>', <?= $price ?>)">
              <div class="storage-size"><?= $storage ?>GB</div>
              <div class="price">₹<?= number_format($price) ?></div>
            </div>
          <?php } ?>
        </div>
        
        <?php if (strtolower($product['brand']) !== 'apple'): ?>
        <div class="specs-info">
          <div class="spec-item">
            RAM: <?= htmlspecialchars($product['ram']) ?>
          </div>
        </div>
        <?php endif; ?>
      </div>
      
      <div class="product-actions">
        <form method="post" action="cart.php">
          <input type="hidden" name="product_id" value="<?= htmlspecialchars($product['product_id']) ?>">
          <input type="hidden" name="storage" value="<?= htmlspecialchars($selected_storage) ?>">
          <input type="hidden" name="ram" value="<?= htmlspecialchars($product['ram']) ?>">
          <input type="hidden" name="quantity" value="1">
          
          <button type="submit" name="add_to_cart" class="btn btn-cart"><i class="fas fa-shopping-cart"></i> Add to Cart</button>
        </form>
        <a href="buy_now.php?product_id=<?= htmlspecialchars($product['product_id']) ?>&storage=<?= htmlspecialchars($selected_storage) ?>&ram=<?= htmlspecialchars($product['ram']) ?>" class="btn btn-buy">Buy Now</a>
      </div>
    </div>
  </div>
<?php else: ?>
  <div style="max-width:600px;margin:80px auto;padding:40px;background:#fff;border-radius:16px;text-align:center;font-size:1.2rem;">
    Product not found.
  </div>
<?php endif; ?>
  </main>

<script>
function selectStorage(storage, price) {
    // Update URL with selected storage
    const currentUrl = new URL(window.location);
    currentUrl.searchParams.set('storage', storage);
    window.location.href = currentUrl.toString();
}
</script>
</body>
</html> 