<?php
// buy_now.php
session_start();

// Require user login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// DB connection
$conn = new mysqli('localhost', 'root', '', 'mobilehub');
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

// Get product_id and specifications from query
$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
$storage = isset($_GET['storage']) ? $_GET['storage'] : '128';
$ram = isset($_GET['ram']) ? $_GET['ram'] : '8GB';

// Fetch product details
$product = null;
if ($product_id) {
    $result = $conn->query("SELECT * FROM products WHERE product_id = $product_id");
    if ($result && $result->num_rows > 0) {
        $product = $result->fetch_assoc();
    }
}

if (!$product) {
    echo '<h2>Product not found.</h2>';
    $conn->close();
    exit;
}

// Calculate price based on storage selection
$base_price = floatval($product['price']);
$storage_multipliers = [
    '128' => 1.0,
    '256' => 1.3,
    '512' => 1.6
];
$price = $base_price * ($storage_multipliers[$storage] ?? 1.0);
// PHP: use posted quantity if form submitted
$quantity = 1;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quantity'])) {
    $quantity = max(1, intval($_POST['quantity']));
}
$subtotal = $price * $quantity;
$cgst = $subtotal * 0.09;
$sgst = $subtotal * 0.09;
$total = $subtotal + $cgst + $sgst;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method'] ?? '';
    $user_id = $_SESSION['user_id'];
    $order_date = date('Y-m-d H:i:s');
    $status = 'Paid';

    // Insert into order table
    $stmt = $conn->prepare("INSERT INTO `order` (user_id, product_id, quantity, price, total_price, order_date, status, storage, ram) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('iiiddssss', $user_id, $product_id, $quantity, $price, $total, $order_date, $status, $storage, $ram);
    $stmt->execute();
    $order_id = $stmt->insert_id;
    $stmt->close();

    // Do not echo or exit; let the page render the styled modal
    $conn->close();
}
?>
<?php

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Summary - Buy Now</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        :root {
            --main-blue: #1565c0;
            --accent-blue: #1976d2;
            --white: #fff;
            --light-gray: #f5f7fa;
            --text-dark: #222;
        }
        body {
            background: #f5f7fa;
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            min-height: 100vh;
        }
        .main-flex {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            gap: 32px;
            margin: 48px 0;
        }
        .product-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(21,101,192,0.08);
            display: flex;
            align-items: center;
            padding: 28px 32px;
            min-width: 420px;
            max-width: 520px;
            gap: 24px;
        }
        .product-img-wrap img {
            width: 100px;
            height: 120px;
            object-fit: contain;
            border-radius: 12px;
            background: #f5f7fa;
        }
        .product-info {
            flex: 1;
        }
        .product-title {
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .product-price {
            color: #1976d2;
            font-size: 1.1rem;
            font-weight: 600;
        }
        .product-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .quantity-selector label {
            font-weight: 600;
            color: #333;
            font-size: 0.9rem;
        }
        .qty-box {
            width: 80px;
            height: 38px;
            border: 1.5px solid #e0e0e0;
            border-radius: 10px;
            text-align: center;
            font-size: 1.1rem;
            font-weight: 600;
            background: #fff;
            margin: 0 2px;
            color: #222;
            box-shadow: none;
            outline: none;
            transition: border 0.15s;
            cursor: pointer;
        }
        .qty-box:focus {
            border: 1.5px solid #1976d2;
        }
        .delete-icon {
            color: #e53935;
            font-size: 1.3rem;
            cursor: pointer;
            margin-left: 2px;
        }
        .summary-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(21,101,192,0.08);
            min-width: 320px;
            max-width: 340px;
            padding: 32px 28px 24px 28px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .summary-title {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 18px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 1.05rem;
            margin-bottom: 8px;
        }
        .summary-row.total {
            font-size: 1.18rem;
            font-weight: 700;
            margin-top: 10px;
            margin-bottom: 18px;
        }
        .summary-divider {
            border-bottom: 1.5px solid #e0e0e0;
            margin: 10px 0 10px 0;
        }
        .payment-btn {
            width: 100%;
            background: #1976d2;
            color: #fff;
            font-weight: 700;
            font-size: 1.1rem;
            border: none;
            border-radius: 10px;
            padding: 14px 0;
            margin-top: 10px;
            cursor: pointer;
            transition: background 0.2s;
            box-shadow: 0 2px 8px rgba(21,101,192,0.08);
        }
        .payment-btn:hover {
            background: #1565c0;
        }
        .pay-method-label {
            font-size: 1.05rem;
            font-weight: 600;
            color: #1976d2;
            margin-bottom: 8px;
            margin-top: 10px;
        }
        .form-check {
            margin-bottom: 8px;
        }
        .form-check-input:checked {
            background-color: #1976d2;
            border-color: #1976d2;
        }
        .success-modal {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(21,101,192,0.10);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        .success-modal h2 {
            color: #1976d2;
            font-size: 2rem;
            margin-bottom: 12px;
        }
        .success-modal p {
            color: #222;
            font-size: 1.1rem;
            margin-bottom: 6px;
        }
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
            .main-flex {
                flex-direction: column;
                align-items: stretch;
                gap: 18px;
                margin: 24px 0;
            }
            .product-card, .summary-card {
                min-width: unset;
                max-width: 98vw;
                width: 98vw;
                margin: 0 auto;
            }
            .back-btn {
                display: block;
                margin: 18px auto 0 auto;
                text-align: center;
            }
        }
    </style>
</head>
<body>
<a href="javascript:history.back()" class="back-btn">← Back</a>
<div class="main-flex">
    <div class="product-card">
        <div class="product-img-wrap">
            <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
        </div>
        <div class="product-info">
            <div class="product-title"><?php echo htmlspecialchars($product['name']); ?></div>
            <div class="product-price">₹<?php echo number_format($price, 2); ?></div>
            <div class="product-specs">
                <strong>Storage:</strong> <?php echo htmlspecialchars($storage); ?>GB
                <?php if (strtolower($product['brand']) !== 'apple'): ?>
                    | <strong>RAM:</strong> <?php echo htmlspecialchars($ram); ?>
                <?php endif; ?>
            </div>
        </div>
        <div class="product-actions">
            <div class="quantity-selector">
                <label for="quantity">Quantity:</label>
                <select id="quantity" class="qty-box">
                    <option value="1" <?php echo $quantity == 1 ? 'selected' : ''; ?>>1</option>
                    <option value="2" <?php echo $quantity == 2 ? 'selected' : ''; ?>>2</option>
                    <option value="3" <?php echo $quantity == 3 ? 'selected' : ''; ?>>3</option>
                </select>
            </div>
        </div>
    </div>
    <div class="summary-card">
        <div class="summary-title">Order Summary</div>
        <div class="summary-row">
            <span>Subtotal</span>
            <span id="summary-subtotal">₹<?php echo number_format($subtotal, 2); ?></span>
        </div>
        <div class="summary-row">
            <span>CGST (9%)</span>
            <span id="summary-cgst">₹<?php echo number_format($cgst, 2); ?></span>
        </div>
        <div class="summary-row">
            <span>SGST (9%)</span>
            <span id="summary-sgst">₹<?php echo number_format($sgst, 2); ?></span>
        </div>
        <div class="summary-row">
            <span>Shipping</span>
            <span style="color:#43a047;font-weight:600">FREE</span>
        </div>
        <div class="summary-divider"></div>
        <div class="summary-row total">
            <span>Total</span>
            <span id="summary-total">₹<?php echo number_format($total, 2); ?></span>
        </div>
        <form method="get" action="payment.php">
            <input type="hidden" name="img" value="<?php echo htmlspecialchars($product['image']); ?>">
            <input type="hidden" name="name" value="<?php echo htmlspecialchars($product['name']); ?>">
            <input type="hidden" name="price" value="<?php echo $price; ?>">
            <input type="hidden" name="quantity" id="hidden-quantity" value="<?php echo $quantity; ?>">
            <input type="hidden" name="order_id" value="<?php echo isset($order_id) ? $order_id : 1; ?>">
            <input type="hidden" name="storage" value="<?php echo htmlspecialchars($storage); ?>">
            <input type="hidden" name="ram" value="<?php echo htmlspecialchars($ram); ?>">
            <button type="submit" class="payment-btn">Payment</button>
        </form>
    </div>
</div>
<script>
const price = <?php echo $price; ?>;
const cgstRate = 0.09;
const sgstRate = 0.09;
let quantity = <?php echo $quantity; ?>;

const qtyInput = document.getElementById('quantity');

function updateSummary() {
    quantity = parseInt(qtyInput.value) || 1;
    const subtotal = price * quantity;
    const cgst = subtotal * cgstRate;
    const sgst = subtotal * sgstRate;
    const total = subtotal + cgst + sgst;
    document.getElementById('summary-subtotal').textContent = '₹' + subtotal.toLocaleString('en-IN');
    document.getElementById('summary-cgst').textContent = '₹' + cgst.toLocaleString('en-IN', {maximumFractionDigits:2, minimumFractionDigits:2});
    document.getElementById('summary-sgst').textContent = '₹' + sgst.toLocaleString('en-IN', {maximumFractionDigits:2, minimumFractionDigits:2});
    document.getElementById('summary-total').textContent = '₹' + total.toLocaleString('en-IN', {maximumFractionDigits:2, minimumFractionDigits:2});
    document.getElementById('hidden-quantity').value = quantity;
}
qtyInput.addEventListener('change', updateSummary);
updateSummary();
</script>
</body>
</html> 