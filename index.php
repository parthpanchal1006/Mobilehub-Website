<?php
if (session_status() == PHP_SESSION_NONE) session_start();

$servername = "localhost";
$username = "root";
$password = ""; // or your MySQL password
$dbname = "mobilehub"; // <-- use your real database name here

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- Get Cart Count ---
$cart_item_count = 0;
if (isset($_SESSION['user_id'])) {
    // For logged-in users, count items from the database
    $stmt = $conn->prepare("SELECT SUM(quantity) as total_items FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $cart_item_count = $row['total_items'] ?? 0;
    $stmt->close();
} else {
    // For guests, count items from the session
    $cart_item_count = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>MobileHub - Home</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" />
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
}

/* Animation removed */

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
  z-index: 1000;
}

.user-menu:hover .user-dropdown {
  opacity: 1;
  visibility: visible;
}

.user-dropdown a {
  display: block;
  padding: 12px 16px;
  color: var(--text);
  text-decoration: none;
  border-bottom: 1px solid #f0f0f0;
}

.user-dropdown a:last-child {
  border-bottom: none;
}

/* Animation removed */

    .full-banner,
    .second-banner {
      width: 100%;
      height: 613px;
      object-fit: cover;
      display: block;
      cursor: pointer;
    }

    h2.section-title,
    h2.ad-title {
      text-align: center;
      font-size: 2rem;
      margin: 40px 0 10px;
      color: var(--blue);
      font-weight: 600;
    }

    .product-grid {
      display: flex;
      flex-wrap: wrap;
      gap: 32px;
      padding: 20px 5vw 60px;
      justify-content: center;
    }

    .product-card {
      max-width: 320px;
      width: 100%;
      background: #f5f5f5;
      color: var(--text);
      border-radius: 18px;
      overflow: hidden;
      box-shadow: 0 8px 32px rgba(60, 60, 60, 0.1);
      cursor: pointer;
      display: flex;
      flex-direction: column;
      min-height: 400px;
      position: relative;
    }

    /* Animation removed */

    .product-image {
      width: 100%;
      height: 280px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #fff;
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

    .ad-section {
      text-align: center;
    }
    .ads-container {
  padding: 40px 5vw;
  text-align: center;
}

.ads-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 24px;
  margin-top: 20px;
}

.ads-grid img {
  width: 100%;
  border-radius: 12px;
  object-fit: cover;
  height: 220px;
  box-shadow: 0 8px 20px rgba(0,0,0,0.1);
  cursor: pointer;
}

/* Animation removed */
 
.brands-box {
  background: #f5f5f5;
  padding: 20px;
  margin: 0;        
  width: 100%;       /* Take full width */
  border-radius: 0;  /* No rounded corners if you want full edge-to-edge */
  box-shadow: none;  /* Remove shadow if you want clean edge-to-edge */
}

.brands-title {
  font-size: 24px;
  font-weight: bold;
  margin-bottom: 15px;
  text-align: center; 
   color: var(--blue);
}

.brands-container {
  display: flex;
  flex-wrap: wrap;
  gap: 20px;
  width: 100%;
  justify-content: center; /* Center items horizontally */
}

.brand-item {
  flex: 0 0 auto;
  width: 100px;
  height: 100px;
  background: #fff;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.brand-item img {
  max-width: 70%;
  max-height: 70%;
  object-fit: contain;
}

/* Animation removed */

.brand-item a {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 100%;
}
.footer {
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

.footer-connect {
  min-width: 220px;
}



/* --- Bottom blue bar --- */
.footer-bottom {
  background: var(--blue);  /* 25% blue */
  color: #fff;
  text-align: center;
  padding: 15px 5vw;
  font-size: 14px;
}


.ad-split-row {
  display: flex;
  gap: 20px; /* space between images */
  padding: 0;
  margin: 0;
  width: 100%;
}

.ad-split-row .ad-image {
  flex: 1;
  overflow: hidden; /* important to clip the image when scaled */
}

.ad-split-row .ad-image img {
  width: 100%;
  height: auto;
  display: block;
  object-fit: cover;
}
/* Animation removed */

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
  z-index: 2;
  backdrop-filter: blur(6px);
  -webkit-backdrop-filter: blur(6px);
}
/* Animation removed */

  </style>
</head>
<body>
  <header>
    <div class="logo">
      <a href="index.php">
        <img src="Img/img_logo.png" alt="MobileHub Logo" />
      </a>
    </div>
    <div class="search-bar">
      <form action="products.php" method="GET">
        <input type="text" name="search" placeholder="Search mobiles" />
      </form>
    </div>
    <div class="nav-icons">
      <a href="products.php"><i class="fas fa-mobile-alt"></i> Products</a>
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

  <main>
    <section class="banner">
      <img src="Img/banner.png" alt="Welcome to MobileHub Banner" class="full-banner" />
    </section>
<section>
  <div class="brands-box">
    <div class="brands-title">Shop by Brands</div>
    <div class="brands-container">
      <div class="brand-item">
        <a href="products.php?brand=apple">
          <img src="Img/logo1.png" alt="Apple">
        </a>
      </div>
      <div class="brand-item">
        <a href="products.php?brand=samsung">
          <img src="Img/sam2.png" alt="Samsung">
        </a>
      </div>
      <div class="brand-item">
        <a href="products.php?brand=oppo">
          <img src="Img/oppo3.png" alt="Oppo">
        </a>
      </div>
      <div class="brand-item">
        <a href="products.php?brand=realme">
          <img src="Img/realme.png" alt="Realme">
        </a>
      </div>
      <div class="brand-item">
        <a href="products.php?brand=google">
          <img src="Img/google.png" alt="Google">
        </a>
      </div>
      <div class="brand-item">
        <a href="products.php?brand=vivo">
          <img src="Img/vivo.png" alt="Vivo">
        </a>
      </div>
      <div class="brand-item">
        <a href="products.php?brand=oneplus">
          <img src="Img/oneplus.png" alt="OnePlus">
        </a>
      </div>
    </div>
  </div>
</section>
    <h2 class="section-title">Most Popular Smartphones</h2>

    <section class="product-grid">
      <?php
      // Show 3 products for each brand
      $brands = ['apple', 'samsung', 'oppo', 'vivo', 'oneplus', 'google', 'realme'];
      $products = [];
      foreach ($brands as $brand) {
        $stmt = $conn->prepare("SELECT * FROM products WHERE brand=? LIMIT 3");
        $stmt->bind_param('s', $brand);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
          $products[] = $row;
        }
        $stmt->close();
      }
      // Display all product cards
      foreach ($products as $row) {
          $product_name = $row['name'];
          $slug = urlencode(str_replace(' ', '-', $product_name));
          ?>
          <div class="product-card">
              <a href="product_details.php?name=<?php echo $slug; ?>" style="text-decoration:none;color:inherit;">
                <div class="product-image">
                    <img src="<?php echo $row['image']; ?>" alt="<?php echo $row['name']; ?>">
                </div>
                <div class="product-details">
                    <div class="product-name"><?php echo $row['name']; ?></div>
                    <div class="price">
                        <?php echo number_format($row['price']); ?>
                        <span><?php echo number_format($row['old_price']); ?></span>
                    </div>
                </div>
              </a>
              <form method="POST" action="cart.php">
                <input type="hidden" name="product_id" value="<?php echo $row['product_id']; ?>">
                <button type="submit" name="add_to_cart" class="add-to-cart-btn" title="Add to Cart"><i class="fas fa-shopping-cart"></i></button>
              </form>
          </div>
          <?php
      }
      $conn->close();
      ?>
    </section>

    <section class="ad-section">
      <h2 class="ad-title">Sponsored Advertisement</h2>
      <a href="product_details.php?name=iPhone-16-%28Ultramarine%29">
        <img src="Img/banner.jpg" alt="Advertisement" class="second-banner" />
      </a>
    </section>

  <section class="ad-split-row">
    <div class="ad-image">
      <a href="product_details.php?name=SAMSUNG-Galaxy-S25-5G-%28Navy%29">
        <img src="Img/b3.webp" alt="Samsung S25 Series" />
      </a>
    </div>
    <div class="ad-image">
      <a href="product_details.php?name=vivo-V40e-5G-%28Royal-Bronze%29">
        <img src="Img/b4.webp" alt="Vivo V40e" />
      </a>
    </div>
  </section>
 </main>


<footer class="footer">
  <div class="footer-main">
    <div class="footer-logo">
      <img src="Img/img_logo.Png" alt="MobileHub Logo">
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
</body>
</html>
