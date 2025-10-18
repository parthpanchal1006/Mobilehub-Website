<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$host = 'localhost';
$dbname = 'mobilehub';
$username = 'root';
$password = '';

try {
    $conn = new mysqli($host, $username, $password, $dbname);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
} catch(Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

$user_id = $_SESSION['user_id'];

// Fetch user's orders with payment and product details
$orders = [];
$stmt = $conn->prepare("
    SELECT 
        o.order_id,
        o.total_price,
        o.order_date,
        o.status as order_status,
        o.quantity,
        o.price as item_price,
        o.product_id,
        p.payment_method,
        p.payment_status,
        p.payment_date,
        pr.name as product_name,
        pr.image as product_image,
        pr.brand,
        o.storage,
        o.ram
    FROM `order` o
    LEFT JOIN payment p ON o.order_id = p.order_id
    JOIN products pr ON o.product_id = pr.product_id
    WHERE o.user_id = ?
    ORDER BY o.order_date DESC
");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();

while ($order = $result->fetch_assoc()) {
    // Create items array with single item (since we now have one product per order)
    $order['items'] = [[
        'quantity' => $order['quantity'],
        'item_price' => $order['item_price'],
        'product_name' => $order['product_name'],
        'product_image' => $order['product_image'],
        'brand' => $order['brand'],
        'storage' => $order['storage'],
        'ram' => $order['ram']
    ]];
    
    // Calculate timeline dates
    $order_date = new DateTime($order['order_date']);
    $order['timeline'] = [
        'ordered' => $order_date->format('Y-m-d H:i:s'),
        'processing' => $order_date->modify('+1 day')->format('Y-m-d H:i:s'),
        'shipped' => $order_date->modify('+1 day')->format('Y-m-d H:i:s'),
        'delivered' => $order_date->modify('+1 day')->format('Y-m-d H:i:s')
    ];
    
    $orders[] = $order;
}
$stmt->close();
$conn->close();

// Function to get timeline status
function getTimelineStatus($order_status, $order_date) {
    $now = new DateTime();
    $order_date_obj = new DateTime($order_date);
    $days_diff = $now->diff($order_date_obj)->days;
    
    if ($order_status === 'Cancelled') {
        return ['cancelled' => true, 'current_step' => 'cancelled'];
    }
    
    if ($days_diff >= 1) {
        return ['cancelled' => false, 'current_step' => 'delivered'];
    } else {
        return ['cancelled' => false, 'current_step' => 'ordered'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - MobileHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', Arial, sans-serif;
            background: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .header h1 {
            font-size: 2rem;
            color: #1976d2;
            margin-bottom: 10px;
        }

        .header p {
            color: #666;
            margin-bottom: 20px;
        }

        .back-btn {
            display: inline-block;
            padding: 10px 20px;
            background: #1976d2;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 500;
        }

        .back-btn:hover {
            background: #1565c0;
        }

        .order-card {
            background: white;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        /* 1. Product Information */
        .product-section {
            padding: 20px;
            border-bottom: 1px solid #eee;
        }

        .product-item {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .product-image {
            width: 80px;
            height: 80px;
            object-fit: contain;
            border-radius: 8px;
            background: white;
            padding: 5px;
            border: 1px solid #eee;
        }

        .product-details {
            flex: 1;
        }

        .product-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
            font-size: 1.1rem;
        }

        .product-brand {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .product-specs {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .product-price {
            font-weight: 600;
            color: #1976d2;
            font-size: 1.1rem;
        }

        .product-quantity {
            color: #666;
            font-size: 0.9rem;
        }

        /* 2. Order ID and Date */
        .order-info {
            padding: 15px 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #eee;
        }

        .order-id {
            font-size: 1.1rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }

        .order-date {
            color: #666;
            font-size: 0.9rem;
        }

        /* 3. Total Amount */
        .total-section {
            padding: 15px 20px;
            background: #e3f2fd;
            border-bottom: 1px solid #eee;
        }

        .amount-breakdown {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .amount-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            color: #666;
        }

        .amount-row.subtotal {
            font-weight: 500;
            color: #333;
        }

        .amount-row.total {
            font-size: 1.2rem;
            font-weight: 700;
            color: #1976d2;
            border-top: 1px solid #ccc;
            padding-top: 8px;
            margin-top: 8px;
        }

        /* 4. Payment Status */
        .payment-section {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
        }

        .payment-status {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .payment-success {
            background: #e3f2fd;
            color: #1976d2;
        }

        .payment-pending {
            background: #fff3e0;
            color: #f57c00;
        }

        .payment-failed {
            background: #ffebee;
            color: #d32f2f;
        }

        /* 5. Timeline */
        .timeline-section {
            padding: 20px;
        }

        .timeline {
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
        }

        .timeline::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 2px;
            background: #e0e0e0;
            transform: translateY(-50%);
        }

        .timeline-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            position: relative;
            z-index: 1;
            background: white;
            padding: 0 10px;
        }

        .timeline-icon {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .timeline-step.completed .timeline-icon {
            background: #4caf50;
            color: white;
        }

        .timeline-step.current .timeline-icon {
            background: #1976d2;
            color: white;
        }

        .timeline-step.pending .timeline-icon {
            background: #e0e0e0;
            color: #666;
        }

        .timeline-label {
            font-size: 0.8rem;
            font-weight: 500;
            color: #333;
            text-align: center;
        }

        .timeline-step.completed .timeline-label {
            color: #4caf50;
        }

        .timeline-step.current .timeline-label {
            color: #1976d2;
        }

        .timeline-step.pending .timeline-label {
            color: #666;
        }

        .delivery-date {
            text-align: center;
            margin-top: 15px;
            font-size: 0.9rem;
            color: #666;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .empty-state i {
            font-size: 2rem;
            color: #ddd;
            margin-bottom: 15px;
        }

        .empty-state h3 {
            font-size: 1.2rem;
            color: #666;
            margin-bottom: 8px;
        }

        .empty-state p {
            color: #999;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }

        .shop-btn {
            display: inline-block;
            padding: 8px 16px;
            background: #1976d2;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .shop-btn:hover {
            background: #1565c0;
        }

        @media (max-width: 600px) {
            .container {
                padding: 15px;
            }

            .product-item {
                flex-direction: column;
                text-align: center;
            }

            .product-image {
                width: 100px;
                height: 100px;
            }

            .timeline {
                flex-direction: column;
                gap: 15px;
            }

            .timeline::before {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-shopping-bag"></i> My Orders</h1>
            <p>View your order history and track your purchases</p>
            <a href="index.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
        </div>

        <div class="orders-container">
            <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-bag"></i>
                    <h3>No Orders Yet</h3>
                    <p>Start shopping to see your orders here</p>
                    <a href="products.php" class="shop-btn">Start Shopping</a>
                </div>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <!-- 1. Product Information -->
                        <div class="product-section">
                                <?php foreach ($order['items'] as $item): ?>
                                    <div class="product-item">
                                        <img src="<?php echo htmlspecialchars($item['product_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                             class="product-image">
                                        <div class="product-details">
                                            <div class="product-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                            <div class="product-brand"><?php echo htmlspecialchars($item['brand']); ?></div>
                                        <div class="product-specs">
                                            Storage: <?= htmlspecialchars($item['storage']) ?>GB
                                            <?php if (strtolower($item['brand']) !== 'apple'): ?>
                                                | RAM: <?= htmlspecialchars($item['ram']) ?>
                                            <?php endif; ?>
                                        </div>
                                            <div class="product-price">₹<?php echo number_format($item['item_price'], 2); ?></div>
                                            <div class="product-quantity">Quantity: <?php echo $item['quantity']; ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                        <!-- 2. Order ID and Date -->
                        <div class="order-info">
                            <div class="order-id">Order #<?php echo $order['order_id']; ?></div>
                            <div class="order-date">
                                <i class="fas fa-calendar"></i>
                                <?php echo date('d/m/Y', strtotime($order['order_date'])); ?>
                            </div>
                        </div>

                        <!-- 3. Total Amount -->
                        <div class="total-section">
                            <?php
                            // Calculate amount breakdown
                            $subtotal = $order['total_price'] / 1.18; // Remove 18% GST
                            $cgst = $subtotal * 0.09; // 9% CGST
                            $sgst = $subtotal * 0.09; // 9% SGST
                            ?>
                            <div class="amount-breakdown">
                                <div class="amount-row subtotal">
                                    <span>Subtotal:</span>
                                    <span>₹<?php echo number_format($subtotal, 2); ?></span>
                                </div>
                                <div class="amount-row">
                                    <span>CGST (9%):</span>
                                    <span>₹<?php echo number_format($cgst, 2); ?></span>
                                </div>
                                <div class="amount-row">
                                    <span>SGST (9%):</span>
                                    <span>₹<?php echo number_format($sgst, 2); ?></span>
                                </div>
                                <div class="amount-row total">
                                    <span>Total Amount:</span>
                                    <span>₹<?php echo number_format($order['total_price'], 2); ?></span>
                                </div>
                            </div>
                                </div>
                                
                        <!-- 4. Payment Status -->
                        <div class="payment-section">
                                <?php if ($order['payment_method']): ?>
                                <div style="margin-bottom: 10px; font-weight: 500;">
                                            <i class="fas fa-credit-card"></i>
                                    <?php echo $order['payment_method']; ?>
                                        </div>
                            <?php endif; ?>
                                        <?php
                                        // Calculate timeline based on order date and current time
                                        $order_date = new DateTime($order['order_date']);
                                        $current_date = new DateTime();
                                        $time_diff = $current_date->diff($order_date);
                                        $hours_diff = $time_diff->days * 24 + $time_diff->h;
                                        
                                        // Timeline logic: 1 day for delivery (12 hours ordered + 12 hours delivered)
                                        $ordered_completed = false;
                                        $delivered_completed = false;
                                        $delivered_current = false;
                                        
                                        if ($hours_diff >= 24) {
                                            // After 24 hours (1 day) - Delivery complete
                                            $ordered_completed = true;
                                            $delivered_completed = true;
                                            $delivered_current = false;
                                        } elseif ($hours_diff >= 12) {
                                            // After 12 hours - Delivery in progress
                                            $ordered_completed = true;
                                            $delivered_current = true;
                                        } else {
                                            // Within 12 hours - Order in progress
                                            $ordered_completed = false;
                                            $delivered_current = false;
                                        }
                                        
                                        // For COD orders, show Success when delivery is completed
                                        $display_payment_status = $order['payment_status'];
                                        $payment_status_class = 'payment-' . strtolower($order['payment_status']);
                                        
                                        if ($order['payment_method'] === 'COD' && $delivered_completed) {
                                            $display_payment_status = 'Success';
                                            $payment_status_class = 'payment-success';
                                        }
                                        ?>
                                        <div class="payment-status <?php echo $payment_status_class; ?>">
                                            <?php echo ucfirst($display_payment_status); ?>
                                        </div>
                        </div>

                                                <!-- 5. Timeline -->
                        <div class="timeline-section">
                            <?php
                            // Timeline variables are already calculated above
                            ?>
                            <div class="timeline">
                                <div class="timeline-step <?php echo $ordered_completed ? 'completed' : 'current'; ?>">
                                    <div class="timeline-icon">
                                        <i class="fas fa-shopping-cart"></i>
                                    </div>
                                    <div class="timeline-label">Ordered</div>
                                </div>
                                <div class="timeline-step <?php echo $delivered_completed ? 'completed' : ($delivered_current ? 'current' : 'pending'); ?>">
                                    <div class="timeline-icon">
                                        <i class="fas fa-home"></i>
                                    </div>
                                    <div class="timeline-label">Delivered</div>
                                </div>
                            </div>
                            <div class="delivery-date">
                                <?php if ($delivered_completed): ?>
                                    <i class="fas fa-check-circle"></i>
                                    <span style="color: #4caf50; font-weight: 600;">Delivery Success</span>
                                <?php else: ?>
                                    <i class="fas fa-clock"></i>
                                    Expected Delivery: <?php echo date('d/m/Y', strtotime($order['order_date'] . ' +1 day')); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html> 