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

// Handle user deletion
if (isset($_POST['delete_user']) && isset($_POST['user_id'])) {
    $user_id = (int)$_POST['user_id'];
    
    try {
        // Check if user exists
        $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Delete the user
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            
            $delete_message = "User '{$user['full_name']}' has been deleted successfully.";
        } else {
            $delete_error = "User not found.";
        }
    } catch (PDOException $e) {
        $delete_error = "Error deleting user: " . $e->getMessage();
    }
}

// Get all users
try {
    $stmt = $pdo->query("SELECT * FROM users ORDER BY id DESC");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $users = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - MobileHub Admin</title>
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

        .users-table {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .table-header {
            background: #f3f4f6;
            padding: 1rem;
            display: grid;
            grid-template-columns: 50px 2fr 2fr 1fr 1fr 1fr 100px;
            gap: 1rem;
            font-weight: bold;
            color: #374151;
        }

        .user-row {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            display: grid;
            grid-template-columns: 50px 2fr 2fr 1fr 1fr 1fr 100px;
            gap: 1rem;
            align-items: center;
        }

        .user-row:last-child {
            border-bottom: none;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: #2563eb;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        .user-name {
            font-weight: 500;
            color: #111827;
        }

        .user-email {
            color: #6b7280;
            font-size: 0.9rem;
        }

        .user-phone {
            color: #6b7280;
        }

        .user-gender {
            color: #6b7280;
            font-size: 0.9rem;
        }

        .user-date {
            color: #6b7280;
            font-size: 0.9rem;
        }

        .user-details-modal {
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
            max-width: 600px;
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
            min-width: 120px;
        }

        .detail-value {
            color: #6b7280;
            text-align: right;
            flex: 1;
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

        .btn-delete {
            background: #ef4444;
            color: white;
        }

        .delete-form {
            display: inline;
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

        .no-users {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
        }

        @media (max-width: 768px) {
            .table-header {
                display: none;
            }

            .user-row {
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
        <h1>User Management</h1>
        <nav class="nav">
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="admin_products.php">Products</a>
            <a href="admin_orders.php">Orders</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <div class="container">
        <div class="page-title">
            <h2>Manage Users</h2>
        </div>

        <?php if (isset($delete_message)): ?>
            <div class="message success"><?php echo htmlspecialchars($delete_message); ?></div>
        <?php endif; ?>

        <?php if (isset($delete_error)): ?>
            <div class="message error"><?php echo htmlspecialchars($delete_error); ?></div>
        <?php endif; ?>

        <div class="users-table">
            <?php if (empty($users)): ?>
                <div class="no-users">
                    <i class="fas fa-users" style="font-size: 3rem; margin-bottom: 1rem; color: #6b7280;"></i>
                    <h3>No Users Found</h3>
                    <p>No registered users in the system.</p>
                </div>
            <?php else: ?>
                <div class="table-header">
                    <span>ID</span>
                    <span>Name</span>
                    <span>Email</span>
                    <span>Phone</span>
                    <span>Gender</span>
                    <span>Joined</span>
                    <span>Actions</span>
                </div>

                <?php foreach ($users as $user): ?>
                    <div class="user-row">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                        </div>
                        <div>
                            <div class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                            <div class="user-email">ID: <?php echo htmlspecialchars($user['id']); ?></div>
                        </div>
                        <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                        <div class="user-phone"><?php echo htmlspecialchars($user['mobile'] ?? 'N/A'); ?></div>
                        <div class="user-gender"><?php echo htmlspecialchars($user['gender'] ?? 'N/A'); ?></div>
                        <div class="user-date"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></div>
                        <div>
                            <button class="btn btn-view" onclick="showUserDetails(<?php echo htmlspecialchars(json_encode($user)); ?>)"><i class="fas fa-eye"></i> View</button>
                            <form method="POST" class="delete-form" onsubmit="return confirmDelete('<?php echo htmlspecialchars($user['full_name']); ?>')">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" name="delete_user" class="btn btn-delete"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- User Details Modal -->
    <div id="userDetailsModal" class="user-details-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user"></i> User Details</h3>
                <span class="close" onclick="closeUserDetails()">&times;</span>
            </div>
            <div id="userDetailsContent">
                <!-- User details will be populated here -->
            </div>
        </div>
    </div>

    <script>
        function showUserDetails(user) {
            const modal = document.getElementById('userDetailsModal');
            const content = document.getElementById('userDetailsContent');
            
            content.innerHTML = `
                <div class="detail-row">
                    <span class="detail-label">User ID:</span>
                    <span class="detail-value">${user.id}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Full Name:</span>
                    <span class="detail-value">${user.full_name}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Email:</span>
                    <span class="detail-value">${user.email}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Gender:</span>
                    <span class="detail-value">${user.gender || 'N/A'}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Mobile:</span>
                    <span class="detail-value">${user.mobile || 'N/A'}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Address:</span>
                    <span class="detail-value">${user.address || 'N/A'}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Registration Date:</span>
                    <span class="detail-value">${new Date(user.created_at).toLocaleDateString('en-US', { 
                        year: 'numeric', 
                        month: 'long', 
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    })}</span>
                </div>
            `;
            
            modal.style.display = 'block';
        }

        function closeUserDetails() {
            document.getElementById('userDetailsModal').style.display = 'none';
        }

        function confirmDelete(userName) {
            return confirm(`Are you sure you want to delete user "${userName}"? This action cannot be undone.`);
        }

        // Close modal when clicking outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('userDetailsModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
