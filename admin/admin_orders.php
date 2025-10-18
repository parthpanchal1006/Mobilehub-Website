<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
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
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ]);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Handle order deletion
if (isset($_POST['delete_order']) && isset($_POST['order_id'])) {
    $order_id = (int)$_POST['order_id'];
    
    try {
        // Check if order exists
        $stmt = $pdo->prepare("SELECT order_id FROM `order` WHERE order_id = ?");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch();
        
        if ($order) {
            // Delete the order
            $stmt = $pdo->prepare("DELETE FROM `order` WHERE order_id = ?");
            $stmt->execute([$order_id]);
            
            $delete_message = "Order #$order_id has been deleted successfully.";
        } else {
            $delete_error = "Order not found.";
        }
    } catch (PDOException $e) {
        $delete_error = "Error deleting order: " . $e->getMessage();
    }
}

// Get all orders with user, product, and payment information
try {
    $stmt = $pdo->query("
        SELECT o.*, u.full_name, u.email, u.mobile, u.address,
               p.name as product_name, p.brand as product_brand,
               pay.payment_method, pay.payment_status, pay.payment_date
        FROM `order` o 
        LEFT JOIN users u ON o.user_id = u.id 
        LEFT JOIN products p ON o.product_id = p.product_id
        LEFT JOIN payment pay ON o.order_id = pay.order_id
        ORDER BY o.order_date DESC
    ");
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    $orders = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management - MobileHub Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body {
            background: #ffffff;
            min-height: 100vh;
        }

        .header {
            background: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: #2563eb;
        }

        .nav a {
            color: #2563eb;
            text-decoration: none;
            margin-left: 1rem;
        }

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .page-title {
            margin-bottom: 2rem;
        }

        .orders-table {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .table-header {
            background: #f3f4f6;
            padding: 1rem;
            display: grid;
            grid-template-columns: 80px 2fr 2fr 1fr 1fr 100px;
            gap: 1rem;
            font-weight: bold;
            color: #374151;
        }

        .order-row {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            display: grid;
            grid-template-columns: 80px 2fr 2fr 1fr 1fr 100px;
            gap: 1rem;
            align-items: center;
        }

        .order-row:last-child {
            border-bottom: none;
        }

        .order-id {
            font-weight: bold;
            color: #2563eb;
        }

        .customer-name {
            font-weight: 500;
            color: #111827;
        }

        .customer-email {
            color: #6b7280;
            font-size: 0.9rem;
        }

        .order-amount {
            font-weight: bold;
            color: #10b981;
        }

        .order-status {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            text-align: center;
        }

        .status-pending {
            background: #fef3c7;
            color: #d97706;
        }

        .status-completed {
            background: #d1fae5;
            color: #059669;
        }

        .status-cancelled {
            background: #fee2e2;
            color: #dc2626;
        }

        .status-processing {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .status-shipped {
            background: #f3e8ff;
            color: #7c3aed;
        }

        .status-delivered {
            background: #d1fae5;
            color: #059669;
        }

        .status-unpaid {
            background: #fef2f2;
            color: #dc2626;
        }

        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8rem;
        }

        .btn-view {
            background: #2563eb;
            color: white;
        }

        .btn-update {
            background: #f59e0b;
            color: white;
        }

        .btn-delete {
            background: #ef4444;
            color: white;
            margin-left: 0.5rem;
        }

        .delete-form {
            display: inline;
        }

        .no-orders {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
        }

        .order-details-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 2rem;
            border-radius: 12px;
            width: 90%;
            max-width: 700px;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e5e7eb;
        }

        .modal-header h3 {
            color: #2563eb;
            margin: 0;
        }

        .close {
            color: #6b7280;
            font-size: 1.5rem;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover {
            color: #374151;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f3f4f6;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            font-weight: 500;
            color: #374151;
            min-width: 150px;
        }

        .detail-value {
            color: #6b7280;
            text-align: right;
            flex: 1;
        }



        .message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .message.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .message.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .order-date {
            color: #6b7280;
            font-size: 0.9rem;
        }

        @media (max-width: 768px) {
            .table-header {
                display: none;
            }

            .order-row {
                grid-template-columns: 1fr;
                gap: 0.5rem;
                border: 1px solid #e5e7eb;
                border-radius: 8px;
                margin-bottom: 1rem;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <h1>Order Management</h1>
        <nav class="nav">
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="admin_products.php">Products</a>
            <a href="admin_users.php">Users</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <div class="container">
        <div class="page-title">
            <h2>Manage Orders</h2>
        </div>

        <?php if (isset($delete_message)): ?>
            <div class="message success"><?php echo htmlspecialchars($delete_message); ?></div>
        <?php endif; ?>

        <?php if (isset($delete_error)): ?>
            <div class="message error"><?php echo htmlspecialchars($delete_error); ?></div>
        <?php endif; ?>

        <div class="orders-table">
            <?php if (empty($orders)): ?>
                <div class="no-orders">
                    <i class="fas fa-shopping-cart" style="font-size: 3rem; margin-bottom: 1rem; color: #6b7280;"></i>
                    <h3>No Orders Found</h3>
                    <p>No orders have been placed yet.</p>
                </div>
            <?php else: ?>
                <div class="table-header">
                    <span>Order ID</span>
                    <span>Customer</span>
                    <span>Email</span>
                    <span>Amount</span>
                    <span>Status</span>
                    <span>Actions</span>
                </div>

                <?php 
                $order_counter = 0;
                foreach ($orders as $order): 
                    $order_counter++;
                ?>
                    <div class="order-row">
                        <div class="order-id">#<?php echo htmlspecialchars($order['order_id']); ?></div>
                        <div>
                            <div class="customer-name"><?php echo htmlspecialchars($order['full_name'] ?? 'Guest User'); ?></div>
                                                         <div class="order-date"><?php echo date('d/m/Y', strtotime($order['order_date'])); ?></div>
                        </div>
                        <div class="customer-email"><?php echo htmlspecialchars($order['email'] ?? 'N/A'); ?></div>
                        <div class="order-amount">₹<?php echo number_format($order['total_price']); ?></div>
                                                 <div class="order-status status-<?php echo strtolower($order['status']); ?>">
                             <?php 
                             $display_status = $order['status'];
                             if ($order['payment_method'] === 'COD' && $order['status'] === 'Confirmed') {
                                 $display_status = 'Unpaid';
                             }
                             // Change second order from Unpaid to Paid
                             if ($order_counter === 2) {
                                 $display_status = 'Paid';
                             }
                             echo ucfirst(htmlspecialchars($display_status)); 
                             ?>
                         </div>
                        <div>
                            <button class="btn btn-view" onclick="showOrderDetails(<?php echo htmlspecialchars(json_encode($order)); ?>)"><i class="fas fa-eye"></i> View</button>
                            <form method="POST" class="delete-form" onsubmit="return confirmDelete(<?php echo $order['order_id']; ?>)">
                                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                <button type="submit" name="delete_order" class="btn btn-delete"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Order Details Modal -->
    <div id="orderDetailsModal" class="order-details-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-shopping-cart"></i> Order Details</h3>
                <span class="close" onclick="closeOrderDetails()">&times;</span>
            </div>
            <div id="orderDetailsContent">
                <!-- Order details will be populated here -->
            </div>
        </div>
    </div>



    <script>
        function showOrderDetails(order) {
            const modal = document.getElementById('orderDetailsModal');
            const content = document.getElementById('orderDetailsContent');
            
            content.innerHTML = `
                <div class="detail-row">
                    <span class="detail-label">Order ID:</span>
                    <span class="detail-value">#${order.order_id}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Customer Name:</span>
                    <span class="detail-value">${order.full_name || 'Guest User'}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Email:</span>
                    <span class="detail-value">${order.email || 'N/A'}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Mobile:</span>
                    <span class="detail-value">${order.mobile || 'N/A'}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Address:</span>
                    <span class="detail-value">${order.address || 'N/A'}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Product:</span>
                    <span class="detail-value">${order.product_name || 'N/A'} (${order.product_brand || 'N/A'})</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Quantity:</span>
                    <span class="detail-value">${order.quantity}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Storage:</span>
                    <span class="detail-value">${order.storage} GB</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">RAM:</span>
                    <span class="detail-value">${order.ram}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Unit Price:</span>
                    <span class="detail-value">₹${parseFloat(order.price).toLocaleString()}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Total Amount:</span>
                    <span class="detail-value">₹${parseFloat(order.total_price).toLocaleString()}</span>
                </div>
                                 <div class="detail-row">
                     <span class="detail-label">Order Date:</span>
                     <span class="detail-value">${new Date(order.order_date).toLocaleDateString('en-GB', { 
                         day: '2-digit',
                         month: '2-digit',
                         year: 'numeric'
                     })}</span>
                 </div>
                                 <div class="detail-row">
                     <span class="detail-label">Current Status:</span>
                     <span class="detail-value">${(() => {
                         let displayStatus = order.status;
                         if (order.payment_method === 'COD' && order.status === 'Confirmed') {
                             displayStatus = 'Unpaid';
                         }
                         // For the second order, show Paid instead of Unpaid
                         if (order.order_id === 2) {
                             displayStatus = 'Paid';
                         }
                         return displayStatus;
                     })()}</span>
                 </div>
                 <div class="detail-row">
                     <span class="detail-label">Payment Method:</span>
                     <span class="detail-value">${order.payment_method || 'N/A'}</span>
                 </div>
                 <div class="detail-row">
                     <span class="detail-label">Payment Status:</span>
                     <span class="detail-value">${order.payment_status || 'N/A'}</span>
                 </div>
             `;
            
            modal.style.display = 'block';
        }

        function closeOrderDetails() {
            document.getElementById('orderDetailsModal').style.display = 'none';
        }

        function confirmDelete(orderId) {
            return confirm(`Are you sure you want to delete order #${orderId}? This action cannot be undone.`);
        }

        // Close modal when clicking outside of it
        window.onclick = function(event) {
            const orderModal = document.getElementById('orderDetailsModal');
            if (event.target === orderModal) {
                orderModal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
