<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$product_img = $_GET['img'] ?? '';
$product_name = $_GET['name'] ?? '';
$price = isset($_GET['price']) ? floatval($_GET['price']) : 0;
$quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 1;
$storage = $_GET['storage'] ?? '128';
$ram = $_GET['ram'] ?? '8GB';
$subtotal = $price * $quantity;
$cgst = $subtotal * 0.09;
$sgst = $subtotal * 0.09;
$total = $subtotal + $cgst + $sgst;

$payment_success = false;
$selected_method = '';
$order_id = null;

// Create order first when page loads (only once per session)
$session_key = 'order_' . md5($product_name . $price . $quantity . $user_id);
if (!isset($_GET['order_id']) || $_GET['order_id'] == 1) {
    // Check if order already exists in session
    if (!isset($_SESSION[$session_key])) {
        $conn = new mysqli('localhost', 'root', '', 'mobilehub');
        if (!$conn->connect_error) {
            // Get product_id from product name
            $stmt = $conn->prepare("SELECT product_id FROM products WHERE name = ? LIMIT 1");
            $stmt->bind_param('s', $product_name);
            $stmt->execute();
            $result = $stmt->get_result();
            $product = $result->fetch_assoc();
            $product_id = $product['product_id'] ?? 0;
            $stmt->close();

            if ($product_id) {
                // Create order
                $order_date = date('Y-m-d H:i:s');
                $status = 'Pending';
                $stmt = $conn->prepare("INSERT INTO `order` (user_id, product_id, quantity, price, total_price, order_date, status, storage, ram) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param('iiiddssss', $user_id, $product_id, $quantity, $price, $total, $order_date, $status, $storage, $ram);
                $stmt->execute();
                $order_id = $stmt->insert_id;
                $stmt->close();
                
                // Store order_id in session to prevent duplicate creation
                $_SESSION[$session_key] = $order_id;
            }
            $conn->close();
        }
    } else {
        // Use existing order_id from session
        $order_id = $_SESSION[$session_key];
    }
} else {
    $order_id = intval($_GET['order_id']);
}

// Handle UPI payment via GET request (QR code click)
if (isset($_GET['upi_payment']) && $_GET['upi_payment'] === 'success') {
    $selected_method = 'UPI';
    $payment_success = true;
    $order_confirmed = false;

    // Insert payment record into DB
    $payment_status = 'Success';
    $user_id_db = $user_id;
    $conn = new mysqli('localhost', 'root', '', 'mobilehub');
    if (!$conn->connect_error && $order_id) {
        $stmt = $conn->prepare('INSERT INTO payment (order_id, user_id, payment_method, payment_status) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('iiss', $order_id, $user_id_db, $selected_method, $payment_status);
        $stmt->execute();
        $stmt->close();
        
        // Update order status
        $new_status = 'Paid';
        $stmt = $conn->prepare('UPDATE `order` SET status = ? WHERE order_id = ?');
        $stmt->bind_param('si', $new_status, $order_id);
        $stmt->execute();
        $stmt->close();
        
        // Clear session order data after successful payment
        unset($_SESSION[$session_key]);
        
        $conn->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_method = $_POST['payment_method'];
    $payment_success = true;
    if ($selected_method === 'COD') {
        $order_confirmed = true;
    } else {
        $order_confirmed = false;
    }

    // Insert payment record into DB
    $payment_status = ($selected_method === 'COD') ? 'Pending' : 'Success';
    $user_id_db = $user_id;
    $conn = new mysqli('localhost', 'root', '', 'mobilehub');
    if (!$conn->connect_error && $order_id) {
        $stmt = $conn->prepare('INSERT INTO payment (order_id, user_id, payment_method, payment_status) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('iiss', $order_id, $user_id_db, $selected_method, $payment_status);
        $stmt->execute();
        $stmt->close();
        
        // Update order status
        $new_status = ($selected_method === 'COD') ? 'Confirmed' : 'Paid';
        $stmt = $conn->prepare('UPDATE `order` SET status = ? WHERE order_id = ?');
        $stmt->bind_param('si', $new_status, $order_id);
        $stmt->execute();
        $stmt->close();
        
        // Clear session order data after successful payment
        unset($_SESSION[$session_key]);
        
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MobileHub-Payment</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            font-family: 'Inter', Arial, sans-serif;
            background: #f4f6fb;
        }
        .payment-container {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
            padding: 32px 0;
        }
        .payment-cards {
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
            align-items: stretch;
        }
        .payment-card {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(33,150,243,0.07);
            padding: 28px 24px 20px 24px;
            min-width: 260px;
            max-width: 340px;
            flex: 1 1 300px;
            display: flex;
            flex-direction: column;
            margin-bottom: 0;
            height: 100%;
        }
        .payment-card h2 {
            font-size: 1.18rem;
            font-weight: 700;
            color: #1976d2;
            margin-bottom: 18px;
            letter-spacing: 0.5px;
        }
        .product-summary {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 14px;
        }
        .product-img {
            width: 70px;
            height: 90px;
            object-fit: contain;
            border-radius: 10px;
            background: #f5f7fa;
            box-shadow: 0 2px 8px rgba(33,150,243,0.06);
        }
        .product-title {
            font-size: 1.08rem;
            font-weight: 600;
            color: #222;
            margin-bottom: 4px;
        }
        .product-price {
            color: #1976d2;
            font-size: 1.05rem;
            font-weight: 600;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .summary-table td {
            padding: 5px 0;
        }
        .summary-table .label {
            color: #555;
            font-size: 0.98rem;
        }
        .summary-table .value {
            text-align: right;
            font-weight: 600;
            font-size: 0.98rem;
        }
        .summary-table .total-row td {
            font-size: 1.08rem;
            font-weight: 700;
            color: #1976d2;
            border-top: 1.5px solid #e3eaf3;
            padding-top: 8px;
        }
        .user-info-section {
            background:#f7fafd;
            border:1.5px solid #e3eaf3;
            border-radius:10px;
            padding:14px 14px 8px 14px;
            box-shadow:0 2px 8px rgba(33,150,243,0.04);
            margin-bottom:0;
        }
        .user-info-title {
            display:flex;align-items:center;gap:8px;margin-bottom:10px;
            font-size:1.08rem;font-weight:700;color:#1976d2;letter-spacing:0.5px;
        }
        .user-info-fields {
            display:flex;flex-wrap:wrap;gap:8px 18px;
        }
        .user-info-fields div {
            flex:1 1 120px;min-width:100px;margin-bottom:6px;
        }
        .user-info-label { color:#888;font-weight:600; }
        .user-info-value { color:#222;font-weight:500; }
        .user-info-date { margin-top:8px;color:#1976d2;font-weight:600;font-size:0.98rem; }
        .section-title {
            font-size:1.08rem;
            font-weight:700;
            color:#1976d2;
            margin-bottom:10px;
            letter-spacing:0.5px;
        }
        .pay-methods-bg {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .pay-methods-flex {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            justify-content: center;
            align-items: stretch;
        }
        
        .pay-method-card {
            flex: 1 1 120px;
            min-width: 120px;
            max-width: 150px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 16px 12px 12px 12px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            cursor: pointer;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            position: relative;
            margin-bottom: 8px;
            overflow: hidden;
        }
        

        
        .pay-method-card input[type="radio"] {
            position: absolute;
            top: 12px;
            left: 12px;
            width: 18px;
            height: 18px;
            opacity: 0;
            cursor: pointer;
            z-index: 2;
        }
        
        .pay-method-card .pay-icon {
            font-size: 2rem;
            margin-bottom: 8px;
        }
        
        .pay-method-card .pay-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #374151;
            margin-bottom: 4px;
        }
        
        .pay-method-card .pay-desc {
            font-size: 0.9rem;
            color: #6b7280;
            text-align: center;
        }
        

        
        .pay-method-card.selected {
            border-color: #1976d2;
            background: #f8fafc;
            z-index: 3;
        }
        
        .pay-method-card.selected::after {
            content: '✓';
            position: absolute;
            top: 8px;
            right: 8px;
            width: 18px;
            height: 18px;
            background: #1976d2;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: bold;
        }
        
        .payment-method-error {
            color: #dc2626;
            font-size: 0.875rem;
            margin-top: 8px;
            padding: 8px 12px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 8px;
            display: none;
        }
        .qr-box {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            padding: 24px;
            text-align: center;
            margin-bottom: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
        }
        
        .qr-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #10b981, #34d399, #10b981);
        }
        
        .qr-box img {
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 12px;
            transition: transform 0.3s ease;
        }
        
        .qr-box img:hover {
            transform: scale(1.05);
        }
        
        .qr-box .scan-text {
            font-size: 1.1rem;
            font-weight: 600;
            color: #374151;
            margin: 12px 0 8px 0;
        }
        
        .qr-box .upi-id {
            font-size: 1rem;
            color: #1976d2;
            font-weight: 600;
            background: rgba(25, 118, 210, 0.1);
            padding: 8px 16px;
            border-radius: 20px;
            display: inline-block;
            margin-top: 8px;
        }
        
        .card-fields {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
        }
        
        .card-fields::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #f59e0b, #fbbf24, #f59e0b);
        }
        
        .card-fields input {
            width: 100%;
            padding: 12px 16px;
            margin-bottom: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #fff;
        }
        
        .card-fields input:focus {
            outline: none;
            border-color: #1976d2;
            box-shadow: 0 0 0 3px rgba(25, 118, 210, 0.1);
        }
        
        .card-fields input::placeholder {
            color: #9ca3af;
        }
        
        .card-row {
            display: flex;
            gap: 12px;
        }
        
        .card-row .expiry-cvv {
            flex: 1;
        }
        
        .card-row .cvv-field {
            flex: 1;
        }
        
        .card-security {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        .card-security i {
            color: #10b981;
        }
        
        .cod-info {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            padding: 24px;
            text-align: center;
            margin-bottom: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
        }
        
        .cod-info::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #10b981, #34d399, #10b981);
        }
        
        .cod-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #10b981, #34d399);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }
        
        .cod-icon i {
            font-size: 1.8rem;
            color: #fff;
        }
        
        .cod-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #374151;
            margin-bottom: 8px;
        }
        
        .cod-description {
            font-size: 0.95rem;
            color: #64748b;
            margin-bottom: 20px;
            line-height: 1.5;
        }
        
        .cod-benefits {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .benefit-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.9rem;
            color: #374151;
        }
        
        .benefit-item i {
            color: #10b981;
            font-size: 1rem;
        }
        .submit-btn {
            background: #1976d2;
            color: #fff;
            border: none;
            padding: 16px 0;
            width: 100%;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: 16px;
        }
        
        .submit-btn:disabled {
            background: #9ca3af;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .submit-btn:disabled::before {
            display: none;
        }
        .success {
            color: #388e3c;
            font-size: 1.13rem;
            text-align: center;
            margin-top: 24px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        @media (max-width: 1100px) {
            .payment-cards { flex-direction: column; gap: 18px; align-items: center; }
            .payment-card { max-width: 98vw; min-width: 0; }
        }
    </style>
    <script>
        function showSection(method) {
            // Hide all sections first
            document.getElementById('cod-section').style.display = 'none';
            document.getElementById('upi-section').style.display = 'none';
            document.getElementById('card-section').style.display = 'none';
            
            // Show the selected section
            if (method === 'COD') {
                document.getElementById('cod-section').style.display = 'block';
            } else if (method === 'UPI') {
                document.getElementById('upi-section').style.display = 'block';
            } else if (method === 'Card') {
                document.getElementById('card-section').style.display = 'block';
            }
            
            // Hide error message when switching methods
            document.getElementById('payment-error').style.display = 'none';
            
            // Update button text and visibility based on method
            const payButton = document.getElementById('pay-button');
            if (method === 'COD') {
                payButton.style.display = 'block';
                payButton.innerHTML = '<i class="fas fa-check" style="margin-right: 8px;"></i>Confirm Order';
            } else if (method === 'UPI') {
                payButton.style.display = 'none';
            } else if (method === 'Card') {
                payButton.style.display = 'block';
                payButton.innerHTML = '<i class="fas fa-lock" style="margin-right: 8px;"></i>Pay';
            }
        }

        // Enhanced payment method card selection with animations
        document.addEventListener('DOMContentLoaded', function() {
            var cards = document.querySelectorAll('.pay-method-card');
            var payButton = document.getElementById('pay-button');
            
            cards.forEach(function(card) {
                var radio = card.querySelector('input[type="radio"]');
                
                // Add click handler for better UX
                card.addEventListener('click', function(e) {
                    if (e.target.type !== 'radio') {
                        radio.checked = true;
                        radio.dispatchEvent(new Event('change'));
                    }
                });
                
                radio.addEventListener('change', function() {
                    // Remove selected class from all cards
                    cards.forEach(function(c) { 
                        c.classList.remove('selected');
                    });
                    
                    // Add selected class to current card
                    if (radio.checked) {
                        card.classList.add('selected');
                        
                        // Show corresponding section
                        showSection(radio.value);
                    }
                });
                
                // On page load, set selected if checked
                if (radio.checked) {
                    card.classList.add('selected');
                }
            });
            
            // Card number formatting
            const cardNumberInput = document.querySelector('input[name="card_number"]');
            if (cardNumberInput) {
                cardNumberInput.addEventListener('input', function(e) {
                    let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
                    let formattedValue = value.replace(/\s/g, '').replace(/(\d{4})/g, '$1 ').trim();
                    e.target.value = formattedValue;
                });
            }
            
            // Expiry date formatting
            const expiryInput = document.querySelector('input[name="card_expiry"]');
            if (expiryInput) {
                expiryInput.addEventListener('input', function(e) {
                    let value = e.target.value.replace(/\D/g, '');
                    if (value.length >= 2) {
                        value = value.substring(0, 2) + '/' + value.substring(2, 4);
                    }
                    e.target.value = value;
                });
            }
            
            // CVV validation
            const cvvInput = document.querySelector('input[name="card_cvv"]');
            if (cvvInput) {
                cvvInput.addEventListener('input', function(e) {
                    e.target.value = e.target.value.replace(/\D/g, '');
                });
            }
            
            // Form validation
            const paymentForm = document.querySelector('.payment-form');
            paymentForm.addEventListener('submit', function(e) {
                const selectedMethod = document.querySelector('input[name="payment_method"]:checked');
                const errorDiv = document.getElementById('payment-error');
                
                if (!selectedMethod) {
                    e.preventDefault();
                    errorDiv.textContent = 'Please select a payment method';
                    errorDiv.style.display = 'block';
                    return false;
                }
                
                // Only validate card details if Card payment is selected
                if (selectedMethod.value === 'Card') {
                    const cardNumber = document.querySelector('input[name="card_number"]').value;
                    const cardName = document.querySelector('input[name="card_name"]').value;
                    const expiry = document.querySelector('input[name="card_expiry"]').value;
                    const cvv = document.querySelector('input[name="card_cvv"]').value;
                    
                    if (!cardNumber || !cardName || !expiry || !cvv) {
                        e.preventDefault();
                        errorDiv.textContent = 'Please fill in all card details';
                        errorDiv.style.display = 'block';
                        return false;
                    }
                    
                    if (cardNumber.replace(/\s/g, '').length < 13) {
                        e.preventDefault();
                        errorDiv.textContent = 'Please enter a valid card number';
                        errorDiv.style.display = 'block';
                        return false;
                    }
                }
                
                // For COD and UPI, allow form submission without additional validation
                // Show loading state
                payButton.disabled = true;
                payButton.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 8px;"></i>Processing...';
                
                // Allow form to submit for COD and UPI
                console.log('Form submitting for method:', selectedMethod.value);
                return true;
            });
        });
        
        // Debug function to test form submission
        function testFormSubmission() {
            const form = document.querySelector('.payment-form');
            const codRadio = document.getElementById('cod-radio');
            
            // Select COD if not already selected
            if (!codRadio.checked) {
                codRadio.checked = true;
                codRadio.dispatchEvent(new Event('change'));
            }
            
            console.log('Form elements:', form);
            console.log('COD radio checked:', codRadio.checked);
            console.log('Form action:', form.action);
            console.log('Form method:', form.method);
            
            // Try to submit the form
            form.submit();
        }

        // UPI Payment Processing Function
        function processUPIPayment() {
            // Show loading state
            const qrBox = document.querySelector('.qr-box');
            const originalContent = qrBox.innerHTML;
            
            qrBox.innerHTML = `
                <div style="text-align: center; padding: 20px;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 24px; color: #1976d2; margin-bottom: 10px;"></i>
                    <div style="color: #1976d2; font-weight: 500;">Processing UPI Payment...</div>
                </div>
            `;
            
            // Simulate payment processing delay
            setTimeout(() => {
                // Show success message
                qrBox.innerHTML = `
                    <div style="text-align: center; padding: 20px;">
                        <i class="fas fa-check-circle" style="font-size: 32px; color: #4caf50; margin-bottom: 10px;"></i>
                        <div style="color: #4caf50; font-weight: 600; font-size: 18px;">Payment Successful!</div>
                        <div style="color: #64748b; font-size: 14px; margin-top: 8px;">Redirecting to orders page...</div>
                    </div>
                `;
                
                // Redirect to same page with UPI payment success parameter
                setTimeout(() => {
                    const currentUrl = new URL(window.location.href);
                    currentUrl.searchParams.set('upi_payment', 'success');
                    window.location.href = currentUrl.toString();
                }, 2000);
            }, 1500);
        }
    </script>
</head>
<body>
<div class="payment-container">
    <div class="payment-cards">
        <!-- Product Info Card -->
        <div class="payment-card">
            <h2>Product Information</h2>
            <div class="product-summary">
                <?php if ($product_img): ?>
                    <img src="<?php echo htmlspecialchars($product_img); ?>" class="product-img" alt="<?php echo htmlspecialchars($product_name); ?>">
                <?php endif; ?>
                <div>
                    <div class="product-title"><?php echo htmlspecialchars($product_name); ?></div>
                    <div class="product-price">₹<?php echo number_format($price,2); ?></div>
                    <div style="font-size:0.98rem;color:#888;">Qty: <?php echo $quantity; ?></div>
                    <div class="product-specs">
                        <strong>Storage:</strong> <?php echo htmlspecialchars($storage); ?>GB
                        <?php
                        // Get product brand to determine if RAM should be shown
                        $conn = new mysqli('localhost', 'root', '', 'mobilehub');
                        if (!$conn->connect_error) {
                            $stmt = $conn->prepare("SELECT brand FROM products WHERE name = ? LIMIT 1");
                            $stmt->bind_param('s', $product_name);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            $product_brand_info = $result->fetch_assoc();
                            $stmt->close();
                            $conn->close();

                            if ($product_brand_info && strtolower($product_brand_info['brand']) !== 'apple'):
                        ?>
                            | <strong>RAM:</strong> <?php echo htmlspecialchars($ram); ?>
                        <?php endif; } ?>
                    </div>
                </div>
            </div>
            <table class="summary-table">
                <tr><td class="label">Subtotal</td><td class="value">₹<?php echo number_format($subtotal,2); ?></td></tr>
                <tr><td class="label">CGST (9%)</td><td class="value">₹<?php echo number_format($cgst,2); ?></td></tr>
                <tr><td class="label">SGST (9%)</td><td class="value">₹<?php echo number_format($sgst,2); ?></td></tr>
                <tr class="total-row"><td class="label">Total</td><td class="value">₹<?php echo number_format($total,2); ?></td></tr>
            </table>
        </div>
        <!-- User Info Card -->
        <div class="payment-card">
            <h2>User Information</h2>
            <?php
            $user_info = null;
            if ($user_id) {
                $conn = new mysqli('localhost', 'root', '', 'mobilehub');
                if (!$conn->connect_error) {
                    $stmt = $conn->prepare('SELECT full_name, email, mobile, address FROM users WHERE id = ? LIMIT 1');
                    $stmt->bind_param('i', $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $user_info = $result->fetch_assoc();
                    $stmt->close();
                    $payment_date = null;
                    $order_id_db = isset($_GET['order_id']) ? intval($_GET['order_id']) : 1;
                    $stmt2 = $conn->prepare('SELECT payment_date FROM payment WHERE user_id = ? AND order_id = ? ORDER BY payment_id DESC LIMIT 1');
                    $stmt2->bind_param('ii', $user_id, $order_id_db);
                    $stmt2->execute();
                    $result2 = $stmt2->get_result();
                    if ($row2 = $result2->fetch_assoc()) {
                        $payment_date = $row2['payment_date'];
                    }
                    $stmt2->close();
                    $conn->close();
                }
            }
            ?>
            <div class="user-info-section">
                <div class="user-info-title"><span style="font-size:1.3rem;">👤</span> User Information</div>
                <?php if ($user_info): ?>
                    <div class="user-info-fields">
                        <div><span class="user-info-label">Name:</span><br><span class="user-info-value"><?php echo htmlspecialchars($user_info['full_name']); ?></span></div>
                        <div><span class="user-info-label">Mobile:</span><br><span class="user-info-value"><?php echo htmlspecialchars($user_info['mobile']); ?></span></div>
                        <div><span class="user-info-label">Email:</span><br><span class="user-info-value"><?php echo htmlspecialchars($user_info['email']); ?></span></div>
                        <div style="flex-basis:100%;"><span class="user-info-label">Address:</span><br><span class="user-info-value"><?php echo htmlspecialchars($user_info['address']); ?></span></div>
                    </div>
                <?php else: ?>
                    <div style="color:#e53935;font-weight:600;">User info not available.</div>
                <?php endif; ?>
            </div>
        </div>
        <!-- Payment Method Card -->
        <div class="payment-card" style="max-width:400px;min-width:260px;">
            <h2>Select Payment Method</h2>
            <form class="payment-form" method="post">
                <div class="pay-methods-bg">
                    <div class="pay-methods-flex">
                        <label class="pay-method-card">
                            <input type="radio" name="payment_method" value="COD" onclick="showSection('COD')" id="cod-radio">
                            <span class="pay-icon">💵</span>
                            <span class="pay-title">COD</span>
                            <span class="pay-desc">Cash on Delivery</span>
                        </label>
                        <label class="pay-method-card">
                            <input type="radio" name="payment_method" value="UPI" onclick="showSection('UPI')" id="upi-radio">
                            <span class="pay-icon">📱</span>
                            <span class="pay-title">UPI</span>
                            <span class="pay-desc">UPI / QR Code</span>
                        </label>
                        <label class="pay-method-card">
                            <input type="radio" name="payment_method" value="Card" onclick="showSection('Card')" id="card-radio">
                            <span class="pay-icon">💳</span>
                            <span class="pay-title">Card</span>
                            <span class="pay-desc">Credit/Debit Card</span>
                        </label>
                    </div>
                </div>
                <div id="upi-section" style="display:none;">
                    <div class="qr-box">
                        <img src="img/QR.png" alt="UPI QR" width="140" height="140" style="cursor: pointer;" onclick="processUPIPayment()">
                        <div class="scan-text">Click QR Code to Pay</div>
                        <div class="upi-id">UPI ID: mobilehub@upi</div>
                        <div style="margin-top: 12px; font-size: 0.9rem; color: #6b7280;">
                            <i class="fas fa-info-circle"></i> Click the QR code to simulate payment
                        </div>
                    </div>
                </div>
                <div id="cod-section" style="display:none;">
                    <div class="cod-info">
                        <div class="cod-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="cod-title">Cash on Delivery</div>
                    </div>
                </div>
                <div id="card-section" class="card-fields" style="display:none;">
                    <input type="text" name="card_number" placeholder="Card Number" maxlength="19" pattern="[0-9\s]{13,19}">
                    <input type="text" name="card_name" placeholder="Name on Card">
                    <div class="card-row">
                        <div class="expiry-cvv">
                            <input type="text" name="card_expiry" placeholder="MM/YY" maxlength="5" pattern="[0-9]{2}/[0-9]{2}">
                        </div>
                        <div class="cvv-field">
                            <input type="text" name="card_cvv" placeholder="CVV" maxlength="4" pattern="[0-9]{3,4}">
                        </div>
                    </div>
                </div>
                <div class="payment-method-error" id="payment-error"></div>
                <button type="submit" class="submit-btn" id="pay-button">
                    <i class="fas fa-lock" style="margin-right: 8px;"></i>
                    Pay ₹<?php echo number_format($total,2); ?>
                </button>
            </form>
            <?php if ($payment_success): ?>
                <?php if (isset($order_confirmed) && $order_confirmed): ?>
                    <div class="success">Order Confirmed!</div>
                    <div style="text-align:center;margin-top:16px;color:#64748b;font-size:0.9rem;">
                        <i class="fas fa-clock" style="margin-right: 6px;"></i>
                        Redirecting to orders page in <span id="countdown">3</span> seconds...
                    </div>
                    <script>
                        // Auto redirect to orders.php after 3 seconds
                        let countdown = 3;
                        const countdownElement = document.getElementById('countdown');
                        
                        const timer = setInterval(function() {
                            countdown--;
                            countdownElement.textContent = countdown;
                            
                            if (countdown <= 0) {
                                clearInterval(timer);
                                window.location.href = 'orders.php';
                            }
                        }, 1000);
                    </script>
                <?php else: ?>
                    <div class="success">Payment Successfully</div>
                    <div style="text-align:center;margin-top:16px;color:#64748b;font-size:0.9rem;">
                        <i class="fas fa-clock" style="margin-right: 6px;"></i>
                        Redirecting to orders page in <span id="countdown-card">3</span> seconds...
                    </div>
                    <script>
                        // Auto redirect to orders.php after 3 seconds for card payments
                        let countdownCard = 3;
                        const countdownElementCard = document.getElementById('countdown-card');
                        
                        const timerCard = setInterval(function() {
                            countdownCard--;
                            countdownElementCard.textContent = countdownCard;
                            
                            if (countdownCard <= 0) {
                                clearInterval(timerCard);
                                window.location.href = 'orders.php';
                            }
                        }, 1000);
                    </script>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
    <?php if ($selected_method): ?>
        showSection('<?php echo $selected_method; ?>');
    <?php endif; ?>
</script>
</body>
</html> 