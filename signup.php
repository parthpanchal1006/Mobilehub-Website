<?php
session_start();

// Database connection with optimized settings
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

$error_message = '';
$success_message = '';

// Handle signup form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $mobile = trim($_POST['mobile']);
    $gender = $_POST['gender'];
    $address = trim($_POST['address']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Quick validation
    $errors = [];
    
    if (empty($full_name)) $errors[] = "Full name is required.";
    if (empty($email)) $errors[] = "Email is required.";
    if (empty($mobile)) $errors[] = "Mobile number is required.";
    if (empty($gender)) $errors[] = "Please select your gender.";
    if (empty($address)) $errors[] = "Address is required.";
    if (empty($password)) $errors[] = "Password is required.";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters long.";
    if ($password !== $confirm_password) $errors[] = "Passwords do not match.";
    
    // Email validation - must be Gmail
    if (!empty($email)) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        } elseif (!preg_match('/@gmail\.com$/i', $email)) {
            $errors[] = "Only Gmail addresses (@gmail.com) are allowed.";
        }
    }
    
    // Mobile validation
    if (!empty($mobile) && !preg_match("/^[0-9]{10}$/", $mobile)) {
        $errors[] = "Please enter a valid 10-digit mobile number.";
    }
    
    if (empty($errors)) {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            $error_message = "Email address is already registered.";
        } else {
            // Hash password and insert user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            try {
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, mobile, gender, address, password) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$full_name, $email, $mobile, $gender, $address, $hashed_password]);
                
                $success_message = "Account created successfully! You can now login.";
                header("refresh:2;url=login.php"); // Faster redirect
            } catch(PDOException $e) {
                $error_message = "Registration failed. Please try again.";
            }
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - MobileHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
    
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary: #7c3aed;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --dark: #1f2937;
            --gray: #6b7280;
            --gray-light: #f3f4f6;
            --white: #ffffff;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            min-height: 100vh;
            margin: 0;
            padding: 0;
            background: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .signup-container {
            background: #fff;
            box-shadow: 0 8px 32px rgba(60,60,60,0.12);
            border-radius: 20px;
            padding: 40px 32px;
            width: 100%;
            max-width: 800px;
            position: relative;
            z-index: 1;
            border-top: 4px solid #fff;
        }

        .logo-section {
            text-align: center;
            margin-bottom: 20px;
        }

        .logo-section img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            margin-bottom: 15px;
        }

        .logo-section h1 {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .logo-section p {
            color: var(--gray);
            font-size: 0.9rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 24px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group.half-width {
            grid-column: span 2;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #222;
            font-size: 0.95rem;
        }

        .input-group {
            position: relative;
            margin-bottom: 8px;
        }

        .input-group input,
        .input-group select,
        .input-group textarea {
            width: 100%;
            padding: 8px 12px;
            border: 1.5px solid #e0e0e0;
            border-radius: 6px;
            font-size: 0.9rem;
            background: #fff;
            color: #222;
            transition: border 0.2s;
            box-sizing: border-box;
        }

        .input-group input:focus,
        .input-group select:focus,
        .input-group textarea:focus {
            outline: none;
            border-color: #2196f3;
            box-shadow: 0 0 0 2px rgba(33,150,243,0.08);
        }

        .input-group input[type="password"] {
            min-width: 220px;
            padding-right: 44px;
        }

        .input-group i {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #bdbdbd;
            cursor: pointer;
        }

        .input-group i.password-toggle {
            right: 14px;
            pointer-events: auto;
        }

        .password-toggle {
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .password-toggle:hover {
            color: var(--primary);
        }

        .signup-btn {
            width: 100%;
            background: #2196f3;
            color: #fff;
            border: none;
            padding: 10px;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 12px;
            box-shadow: 0 2px 8px rgba(33,150,243,0.08);
        }

        .signup-btn:hover {
            background: #1769aa;
            color: #fff;
        }

        .signup-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        .divider {
            text-align: center;
            margin: 20px 0;
            position: relative;
        }

        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: var(--gray-light);
        }

        .divider span {
            background: var(--white);
            padding: 0 15px;
            color: var(--gray);
            font-size: 0.9rem;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
        }

        .login-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .login-link a:hover {
            color: var(--primary-dark);
        }

        .back-home {
            text-align: center;
            margin-top: 10px;
        }

        .back-home a {
            color: var(--gray);
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.3s ease;
        }

        .back-home a:hover {
            color: var(--dark);
        }

        @media (max-width: 480px) {
            .signup-container {
                padding: 25px 15px;
                max-width: 100%;
                margin: 10px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .input-group input,
            .input-group select,
            .input-group textarea {
                font-size: 16px; /* Prevents zoom on iOS */
            }
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .alert-error {
            background: #fef2f2;
            color: var(--danger);
            border: 1px solid #fecaca;
        }

        .alert-success {
            background: #f0fdf4;
            color: var(--success);
            border: 1px solid #bbf7d0;
        }

        .password-strength {
            margin-top: 5px;
            font-size: 0.8rem;
        }

        .strength-weak {
            color: var(--danger);
        }

        .strength-medium {
            color: var(--warning);
        }

        .strength-strong {
            color: var(--success);
        }

        textarea {
            resize: vertical;
            min-height: 60px;
            max-height: 180px;
        }

        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .signup-container {
                padding: 30px 10px;
            }
        }

        #password,
        #confirm_password {
            min-width: 250px;
        }
        

    </style>
</head>
<body>
    <div class="signup-container">
        <div class="logo-section">
            <img src="img/img_logo.png" alt="MobileHub">
            <h1>Create Account</h1>
            <p>Join MobileHub and discover smartphones</p>
        </div>

        <?php if ($error_message): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="signupForm">
            <div class="form-row">
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <div class="input-group">
                        <input type="text" id="full_name" name="full_name" required 
                               placeholder="Enter your full name"
                               value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <div class="input-group">
                        <input type="email" id="email" name="email" required 
                               placeholder="Enter your Gmail address"
                               pattern="[a-z0-9._%+-]+@gmail\.com$"
                               title="Please enter a valid Gmail address ending with @gmail.com"
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        <i class="fas fa-envelope"></i>
                    </div>

                </div>
                <div class="form-group">
                    <label for="mobile">Mobile Number *</label>
                    <div class="input-group">
                        <input type="tel" id="mobile" name="mobile" required 
                               placeholder="Enter 10-digit number"
                               pattern="[0-9]{10}"
                               value="<?php echo isset($_POST['mobile']) ? htmlspecialchars($_POST['mobile']) : ''; ?>">
                        <i class="fas fa-phone"></i>
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="gender">Gender *</label>
                    <div class="input-group">
                        <select id="gender" name="gender" required>
                            <option value="">Select Gender</option>
                            <option value="Male" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                        <i class="fas fa-venus-mars"></i>
                    </div>
                </div>
                <div class="form-group half-width">
                    <label for="address">Address *</label>
                    <div class="input-group">
                        <textarea id="address" name="address" required 
                                  placeholder="Enter your complete address" rows="2"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password *</label>
                    <div class="input-group">
                        <input type="password" id="password" name="password" required 
                               placeholder="Enter password (6+ chars)">
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('password')"></i>
                    </div>
                    <div class="password-strength" id="passwordStrength"></div>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <div class="input-group">
                        <input type="password" id="confirm_password" name="confirm_password" required 
                               placeholder="Confirm your password">
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('confirm_password')"></i>
                    </div>
                </div>
            </div>

            <button type="submit" class="signup-btn" id="signupBtn">
                <i class="fas fa-user-plus"></i>
                Create Account
            </button>
        </form>

        <div class="back-home">
            <a href="index.php">
                <i class="fas fa-arrow-left"></i>
                Back to Home
            </a>
        </div>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword(inputId) {
            const passwordInput = document.getElementById(inputId);
            const toggleIcon = passwordInput.parentElement.querySelector('.password-toggle');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }

        // Password strength checker
        function checkPasswordStrength(password) {
            const strengthDiv = document.getElementById('passwordStrength');
            let strength = 0;
            let message = '';

            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;

            switch (strength) {
                case 0:
                case 1:
                    message = '<i class="fas fa-times"></i> Very Weak';
                    strengthDiv.className = 'password-strength strength-weak';
                    break;
                case 2:
                    message = '<i class="fas fa-exclamation-triangle"></i> Weak';
                    strengthDiv.className = 'password-strength strength-weak';
                    break;
                case 3:
                    message = '<i class="fas fa-minus"></i> Medium';
                    strengthDiv.className = 'password-strength strength-medium';
                    break;
                case 4:
                    message = '<i class="fas fa-check"></i> Strong';
                    strengthDiv.className = 'password-strength strength-strong';
                    break;
                case 5:
                    message = '<i class="fas fa-shield-alt"></i> Very Strong';
                    strengthDiv.className = 'password-strength strength-strong';
                    break;
            }

            strengthDiv.innerHTML = message;
        }

        // Simple form validation and submission
        document.getElementById('signupForm').addEventListener('submit', function(e) {
            const fullName = document.getElementById('full_name').value.trim();
            const email = document.getElementById('email').value.trim();
            const mobile = document.getElementById('mobile').value.trim();
            const gender = document.getElementById('gender').value;
            const address = document.getElementById('address').value.trim();
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const signupBtn = document.getElementById('signupBtn');
            
            // Quick validation
            if (!fullName || !email || !mobile || !gender || !address || !password || !confirmPassword) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return;
            }
            
            // Gmail email validation
            if (!email.includes('@gmail.com')) {
                e.preventDefault();
                alert('Only Gmail addresses (@gmail.com) are allowed.');
                return;
            }
            
            // Quick mobile validation
            if (mobile.length !== 10 || !/^\d+$/.test(mobile)) {
                e.preventDefault();
                alert('Please enter a valid 10-digit mobile number.');
                return;
            }
            
            // Quick password validation
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long.');
                return;
            }
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match.');
                return;
            }
            
            // Show loading state and allow form to submit
            signupBtn.disabled = true;
            signupBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account...';
        });

        // Password strength checker
        document.getElementById('password').addEventListener('input', function() {
            checkPasswordStrength(this.value);
        });

        // Real-time email validation
        document.getElementById('email').addEventListener('input', function() {
            const email = this.value.trim();
            const emailInput = this;
            
            if (email === '') {
                emailInput.style.borderColor = '#e0e0e0';
                emailInput.style.backgroundColor = '#fff';
            } else if (email.endsWith('@gmail.com')) {
                emailInput.style.borderColor = '#10b981';
                emailInput.style.backgroundColor = '#f0fdf4';
            } else {
                emailInput.style.borderColor = '#ef4444';
                emailInput.style.backgroundColor = '#fef2f2';
            }
        });
        
        // Auto-focus on first field
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('full_name').focus();
        });

        // Smooth scroll to top function
        function scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }
    </script>
</body>
</html> 