<?php
require_once 'config/db.php';

// Check for session timeout
if (isset($_GET['error']) && $_GET['error'] == 'timeout') {
    $error = "Your session has expired due to inactivity. Please login again.";
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

// Initialize variables
$username = $password = '';
$error = '';
$success = '';
$show_register_form = false;

// Handle Login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    $user_type = $_POST['user_type'];
    
    // Validate inputs
    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password.";
    } else {
        // Query database
        $sql = "SELECT * FROM users WHERE (username = '$username' OR email = '$username') AND user_type = '$user_type' AND status = 'active'";
        $result = mysqli_query($conn, $sql);
        
        if ($result && mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);
            
            // Verify password (for demo, using simple password comparison)
            // In production, use: if (password_verify($password, $user['password']))
            if ($password == $user['password']) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_type'] = $user['user_type'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['department'] = $user['department'];
                
                // Redirect to dashboard
                header('Location: dashboard.php');
                exit();
            } else {
                $error = "Invalid password. Please try again.";
            }
        } else {
            $error = "No account found with these credentials.";
        }
    }
}

// Handle Register form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $username = mysqli_real_escape_string($conn, $_POST['reg_username']);
    $password = mysqli_real_escape_string($conn, $_POST['reg_password']);
    $confirm_password = mysqli_real_escape_string($conn, $_POST['confirm_password']);
    $user_type = mysqli_real_escape_string($conn, $_POST['reg_user_type']);
    $department = mysqli_real_escape_string($conn, $_POST['department']);
    $roll_number = isset($_POST['roll_number']) ? mysqli_real_escape_string($conn, $_POST['roll_number']) : '';
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    
    // Validation
    if (empty($full_name) || empty($email) || empty($username) || empty($password) || empty($confirm_password)) {
        $error = "Please fill in all required fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Check if username or email already exists
        $check_sql = "SELECT id FROM users WHERE username = '$username' OR email = '$email'";
        $check_result = mysqli_query($conn, $check_sql);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = "Username or email already exists. Please choose different credentials.";
        } else {
            // Insert new user (for demo, storing plain password - in production use password_hash())
            $insert_sql = "INSERT INTO users (username, email, password, user_type, full_name, department, roll_number, phone) 
                          VALUES ('$username', '$email', '$password', '$user_type', '$full_name', '$department', '$roll_number', '$phone')";
            
            if (mysqli_query($conn, $insert_sql)) {
                $success = "Registration successful! You can now login with your credentials.";
                $show_register_form = false;
                
                // Clear form fields
                $_POST = array();
            } else {
                $error = "Registration failed. Please try again. Error: " . mysqli_error($conn);
            }
        }
    }
}

// Toggle between login and register forms
if (isset($_GET['action']) && $_GET['action'] == 'register') {
    $show_register_form = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Portal - <?php echo $show_register_form ? 'Register' : 'Login'; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --accent: #1abc9c;
            --light: #ecf0f1;
            --dark: #2c3e50;
            --danger: #e74c3c;
            --success: #2ecc71;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        body {
            background-color: #f8f9fa;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            background-image: linear-gradient(to right bottom, #e3f2fd, #f3e5f5);
            position: relative;
            overflow-x: hidden;
        }

        .container {
            display: flex;
            width: 100%;
            max-width: 1100px;
            min-height: 650px;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow);
            background-color: white;
            position: relative;
            z-index: 1;
        }

        /* Left side with info */
        .info-section {
            flex: 1;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .info-section::before {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            background-color: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
            top: -100px;
            right: -100px;
        }

        .info-section::after {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background-color: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
            bottom: -80px;
            left: -80px;
        }

        .logo {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
            z-index: 2;
            position: relative;
        }

        .logo i {
            font-size: 32px;
            margin-right: 15px;
            color: var(--accent);
        }

        .logo h1 {
            font-size: 24px;
            font-weight: 700;
        }

        .welcome-text h2 {
            font-size: 32px;
            margin-bottom: 20px;
            line-height: 1.3;
            z-index: 2;
            position: relative;
        }

        .welcome-text p {
            font-size: 16px;
            line-height: 1.6;
            opacity: 0.9;
            margin-bottom: 30px;
            z-index: 2;
            position: relative;
        }

        .features {
            margin-top: 30px;
            z-index: 2;
            position: relative;
        }

        .feature {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }

        .feature i {
            font-size: 20px;
            color: var(--accent);
            margin-right: 15px;
            background-color: rgba(255, 255, 255, 0.1);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Right side with forms - FIXED */
        .form-section {
            flex: 1;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            overflow-y: auto;
        }

        .form-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .form-header h2 {
            color: var(--primary);
            font-size: 28px;
            margin-bottom: 10px;
        }

        .form-header p {
            color: #666;
            font-size: 16px;
        }

        .form-container {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .form-scroll-area {
            flex: 1;
            overflow-y: auto;
            padding-right: 10px;
            margin-bottom: 20px;
        }

        /* Scrollbar styling */
        .form-scroll-area::-webkit-scrollbar {
            width: 6px;
        }

        .form-scroll-area::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .form-scroll-area::-webkit-scrollbar-thumb {
            background: #ccc;
            border-radius: 10px;
        }

        .form-scroll-area::-webkit-scrollbar-thumb:hover {
            background: #aaa;
        }

        /* User type selector */
        .user-type-selector {
            display: flex;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 25px;
            border: 2px solid #e0e0e0;
        }

        .user-type {
            flex: 1;
            text-align: center;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s;
            background-color: #f8f9fa;
            font-weight: 500;
            color: #666;
            user-select: none;
        }

        .user-type.active {
            background-color: var(--secondary);
            color: white;
        }

        .user-type:first-child {
            border-right: 1px solid #e0e0e0;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary);
            font-weight: 500;
        }

        .form-group label.required::after {
            content: ' *';
            color: var(--danger);
        }

        .input-with-icon {
            position: relative;
        }

        .input-with-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
            font-size: 18px;
        }

        .form-control {
            width: 100%;
            padding: 14px 15px 14px 50px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: var(--secondary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        select.form-control {
            padding-left: 50px;
            background-color: white;
            cursor: pointer;
        }

        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .checkbox-container {
            display: flex;
            align-items: center;
        }

        .checkbox-container input {
            margin-right: 8px;
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .checkbox-container label {
            margin-bottom: 0;
            cursor: pointer;
        }

        .forgot-password {
            color: var(--secondary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
            white-space: nowrap;
        }

        .forgot-password:hover {
            color: var(--primary);
            text-decoration: underline;
        }

        .form-btn {
            width: 100%;
            padding: 15px;
            background-color: var(--accent);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
        }

        .form-btn:hover {
            background-color: #16a085;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .form-btn:disabled {
            background-color: #cccccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .form-btn.secondary {
            background-color: var(--secondary);
        }

        .form-btn.secondary:hover {
            background-color: #2980b9;
        }

        .form-switch {
            text-align: center;
            color: #666;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .form-switch a {
            color: var(--secondary);
            text-decoration: none;
            font-weight: 500;
            margin-left: 5px;
        }

        .form-switch a:hover {
            text-decoration: underline;
        }

        .message {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
        }

        .message.error {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        .message.success {
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .demo-credentials {
            margin-top: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            font-size: 12px;
            color: #666;
            border-left: 4px solid var(--accent);
        }

        .demo-credentials strong {
            display: block;
            margin-bottom: 5px;
            color: var(--primary);
            font-size: 13px;
        }

        .demo-credentials p {
            margin-bottom: 3px;
            line-height: 1.4;
        }

        .demo-credentials p:last-child {
            margin-bottom: 0;
        }

        /* Decorative elements */
        .decorative-circle {
            position: absolute;
            border-radius: 50%;
            background-color: rgba(26, 188, 156, 0.1);
            z-index: 0;
        }

        .circle-1 {
            width: 150px;
            height: 150px;
            top: 10%;
            left: 5%;
        }

        .circle-2 {
            width: 100px;
            height: 100px;
            bottom: 15%;
            right: 8%;
        }

        /* Password strength indicator */
        #password-strength {
            margin-top: 5px;
            font-size: 12px;
            padding: 5px 10px;
            border-radius: 5px;
            display: inline-block;
        }

        /* Responsive adjustments */
        @media (max-width: 992px) {
            .container {
                max-width: 900px;
            }
            
            .welcome-text h2 {
                font-size: 28px;
            }
        }

        @media (max-width: 768px) {
            .container {
                flex-direction: column;
                max-width: 500px;
                min-height: auto;
            }

            .info-section, .form-section {
                padding: 30px;
            }

            .info-section {
                padding-bottom: 30px;
            }

            .welcome-text h2 {
                font-size: 24px;
            }
            
            .form-header h2 {
                font-size: 24px;
            }
            
            .form-scroll-area {
                max-height: 400px;
            }
        }

        @media (max-width: 576px) {
            body {
                padding: 15px;
            }
            
            .container {
                margin: 0;
                border-radius: 15px;
            }
            
            .info-section, .form-section {
                padding: 25px;
            }
            
            .welcome-text h2 {
                font-size: 22px;
            }
            
            .form-header h2 {
                font-size: 22px;
            }
            
            .form-control {
                padding: 12px 15px 12px 45px;
                font-size: 15px;
            }
            
            .input-with-icon i {
                left: 12px;
                font-size: 16px;
            }
            
            .form-btn {
                padding: 14px;
                font-size: 15px;
            }
        }

        @media (max-width: 480px) {
            .container {
                min-height: auto;
                margin: 10px;
            }

            .info-section, .form-section {
                padding: 20px;
            }

            .welcome-text h2 {
                font-size: 20px;
                margin-bottom: 15px;
            }
            
            .welcome-text p {
                font-size: 14px;
                margin-bottom: 20px;
            }
            
            .form-header h2 {
                font-size: 20px;
            }
            
            .form-header p {
                font-size: 14px;
            }

            .user-type-selector {
                flex-direction: column;
            }

            .user-type:first-child {
                border-right: none;
                border-bottom: 1px solid #e0e0e0;
            }
            
            .user-type {
                padding: 12px;
            }

            .remember-forgot {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .feature {
                margin-bottom: 15px;
            }
            
            .feature i {
                width: 35px;
                height: 35px;
                font-size: 18px;
                margin-right: 12px;
            }
            
            .feature h4 {
                font-size: 14px;
            }
            
            .feature p {
                font-size: 12px;
            }
            
            .demo-credentials {
                padding: 12px;
                font-size: 11px;
            }
            
            .demo-credentials strong {
                font-size: 12px;
            }
        }

        @media (max-width: 360px) {
            .info-section, .form-section {
                padding: 15px;
            }
            
            .form-control {
                padding: 10px 12px 10px 40px;
                font-size: 14px;
            }
            
            .input-with-icon i {
                left: 10px;
                font-size: 14px;
            }
            
            .form-btn {
                padding: 12px;
                font-size: 14px;
            }
            
            .form-group label {
                font-size: 14px;
            }
        }

        /* Animation for form switching */
        .form-content {
            animation: fadeIn 0.5s ease-in-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <!-- Decorative background circles -->
    <div class="decorative-circle circle-1"></div>
    <div class="decorative-circle circle-2"></div>

    <div class="container">
        <!-- Left side with information -->
        <div class="info-section">
            <div class="logo">
                <i class="fas fa-graduation-cap"></i>
                <h1>Academic Portal</h1>
            </div>
            
            <div class="welcome-text">
                <h2>Academic Communication Management System</h2>
                <p>Welcome to the centralized platform for seamless communication between students and faculty members. Access course materials, announcements, assignments, and academic discussions.</p>
            </div>
            
            <div class="features">
                <div class="feature">
                    <i class="fas fa-comments"></i>
                    <div>
                        <h4>Real-time Communication</h4>
                        <p>Instant messaging and announcements</p>
                    </div>
                </div>
                <div class="feature">
                    <i class="fas fa-file-upload"></i>
                    <div>
                        <h4>Assignment Management</h4>
                        <p>Submit and grade assignments online</p>
                    </div>
                </div>
                <div class="feature">
                    <i class="fas fa-calendar-alt"></i>
                    <div>
                        <h4>Academic Calendar</h4>
                        <p>Track important dates and deadlines</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right side with forms -->
        <div class="form-section">
            <div class="form-header">
                <h2><?php echo $show_register_form ? 'Create New Account' : 'Login to Your Account'; ?></h2>
                <p><?php echo $show_register_form ? 'Fill in your details to register' : 'Enter your credentials to access the portal'; ?></p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="message error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="message success">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <div class="form-container">
                <?php if (!$show_register_form): ?>
                    <!-- LOGIN FORM -->
                    <div class="user-type-selector">
                        <div class="user-type active" id="studentType">Student</div>
                        <div class="user-type" id="teacherType">Teacher</div>
                        <input type="hidden" name="user_type" id="userTypeInput" value="student">
                    </div>
                    
                    <form id="loginForm" method="POST" action="">
                        <input type="hidden" name="login" value="1">
                        <input type="hidden" name="user_type" id="user_type" value="student">
                        
                        <div class="form-group">
                            <label for="username" class="required">Username or Email</label>
                            <div class="input-with-icon">
                                <i class="fas fa-user"></i>
                                <input type="text" id="username" name="username" class="form-control" 
                                       placeholder="Enter your username or email" required
                                       value="<?php echo htmlspecialchars($username); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="password" class="required">Password</label>
                            <div class="input-with-icon">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="password" name="password" class="form-control" 
                                       placeholder="Enter your password" required>
                            </div>
                        </div>
                        
                        <div class="remember-forgot">
                            <div class="checkbox-container">
                                <input type="checkbox" id="rememberMe" name="remember_me">
                                <label for="rememberMe">Remember me</label>
                            </div>
                            <a href="#" class="forgot-password">Forgot Password?</a>
                        </div>
                        
                        <button type="submit" class="form-btn" id="loginButton">
                            <span id="buttonText">Login</span>
                            <i class="fas fa-spinner fa-spin" id="loadingIcon" style="display: none;"></i>
                        </button>
                    </form>
                    
                    <div class="form-switch">
                        Don't have an account? <a href="?action=register">Register here</a>
                    </div>
                    
                <?php else: ?>
                    <!-- REGISTER FORM -->
                    <form id="registerForm" method="POST" action="">
                        <input type="hidden" name="register" value="1">
                        
                        <div class="form-group">
                            <label for="full_name" class="required">Full Name</label>
                            <div class="input-with-icon">
                                <i class="fas fa-user"></i>
                                <input type="text" id="full_name" name="full_name" class="form-control" 
                                       placeholder="Enter your full name" required
                                       value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email" class="required">Email Address</label>
                            <div class="input-with-icon">
                                <i class="fas fa-envelope"></i>
                                <input type="email" id="email" name="email" class="form-control" 
                                       placeholder="Enter your email address" required
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="reg_username" class="required">Username</label>
                            <div class="input-with-icon">
                                <i class="fas fa-user-circle"></i>
                                <input type="text" id="reg_username" name="reg_username" class="form-control" 
                                       placeholder="Choose a username" required
                                       value="<?php echo isset($_POST['reg_username']) ? htmlspecialchars($_POST['reg_username']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="reg_user_type" class="required">Account Type</label>
                            <select id="reg_user_type" name="reg_user_type" class="form-control" required style="padding-left: 50px;">
                                <option value="student" <?php echo (isset($_POST['reg_user_type']) && $_POST['reg_user_type'] == 'student') ? 'selected' : ''; ?>>Student</option>
                                <option value="teacher" <?php echo (isset($_POST['reg_user_type']) && $_POST['reg_user_type'] == 'teacher') ? 'selected' : ''; ?>>Teacher</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="department" class="required">Department</label>
                            <div class="input-with-icon">
                                <i class="fas fa-building"></i>
                                <input type="text" id="department" name="department" class="form-control" 
                                       placeholder="e.g., Computer Science, Mathematics" required
                                       value="<?php echo isset($_POST['department']) ? htmlspecialchars($_POST['department']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="form-group" id="rollNumberGroup">
                            <label for="roll_number">Roll Number (Students only)</label>
                            <div class="input-with-icon">
                                <i class="fas fa-id-card"></i>
                                <input type="text" id="roll_number" name="roll_number" class="form-control" 
                                       placeholder="Enter roll number"
                                       value="<?php echo isset($_POST['roll_number']) ? htmlspecialchars($_POST['roll_number']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <div class="input-with-icon">
                                <i class="fas fa-phone"></i>
                                <input type="tel" id="phone" name="phone" class="form-control" 
                                       placeholder="Enter phone number"
                                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="reg_password" class="required">Password</label>
                            <div class="input-with-icon">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="reg_password" name="reg_password" class="form-control" 
                                       placeholder="Create a password" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password" class="required">Confirm Password</label>
                            <div class="input-with-icon">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                                       placeholder="Confirm your password" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="form-btn secondary" id="registerButton">
                            <span id="registerButtonText">Register</span>
                            <i class="fas fa-spinner fa-spin" id="registerLoadingIcon" style="display: none;"></i>
                        </button>
                    </form>
                    
                    <div class="form-switch">
                        Already have an account? <a href="index.php">Login here</a>
                    </div>
                <?php endif; ?>
                
                <?php if (!$show_register_form): ?>
                    <!-- <div class="demo-credentials">
                        <strong>Demo Credentials:</strong>
                        <p>Student: student001 / password123</p>
                        <p>Teacher: prof.smith / password123</p>
                        <p>Admin: admin / password123</p>
                    </div> -->
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // DOM Elements
        const loginForm = document.getElementById('loginForm');
        const registerForm = document.getElementById('registerForm');
        const usernameInput = document.getElementById('username');
        const passwordInput = document.getElementById('password');
        const loginButton = document.getElementById('loginButton');
        const buttonText = document.getElementById('buttonText');
        const loadingIcon = document.getElementById('loadingIcon');
        const studentType = document.getElementById('studentType');
        const teacherType = document.getElementById('teacherType');
        const userTypeInput = document.getElementById('user_type');
        const regUserType = document.getElementById('reg_user_type');
        const rollNumberGroup = document.getElementById('rollNumberGroup');
        const registerButton = document.getElementById('registerButton');
        const registerButtonText = document.getElementById('registerButtonText');
        const registerLoadingIcon = document.getElementById('registerLoadingIcon');
        
        // User type selection for login
        if (studentType && teacherType) {
            studentType.addEventListener('click', () => {
                studentType.classList.add('active');
                teacherType.classList.remove('active');
                userTypeInput.value = 'student';
            });
            
            teacherType.addEventListener('click', () => {
                teacherType.classList.add('active');
                studentType.classList.remove('active');
                userTypeInput.value = 'teacher';
            });
        }
        
        // Show/hide roll number field based on user type in registration
        if (regUserType && rollNumberGroup) {
            // Initial state
            if (regUserType.value === 'teacher') {
                rollNumberGroup.style.display = 'none';
            }
            
            regUserType.addEventListener('change', function() {
                if (this.value === 'teacher') {
                    rollNumberGroup.style.display = 'none';
                    document.getElementById('roll_number').value = '';
                } else {
                    rollNumberGroup.style.display = 'block';
                }
            });
        }
        
        // Login form submission
        if (loginForm) {
            loginForm.addEventListener('submit', (e) => {
                // Validate inputs
                if (!usernameInput.value.trim() || !passwordInput.value.trim()) {
                    e.preventDefault();
                    alert('Please fill in all fields');
                    return;
                }
                
                // Show loading state
                loginButton.disabled = true;
                buttonText.textContent = 'Authenticating...';
                loadingIcon.style.display = 'inline-block';
            });
        }
        
        // Register form submission
        if (registerForm) {
            registerForm.addEventListener('submit', function(e) {
                const fullName = document.getElementById('full_name').value.trim();
                const email = document.getElementById('email').value.trim();
                const username = document.getElementById('reg_username').value.trim();
                const password = document.getElementById('reg_password').value.trim();
                const confirmPassword = document.getElementById('confirm_password').value.trim();
                const department = document.getElementById('department').value.trim();
                
                // Basic validation
                if (!fullName || !email || !username || !password || !confirmPassword || !department) {
                    e.preventDefault();
                    alert('Please fill in all required fields.');
                    return;
                }
                
                if (password !== confirmPassword) {
                    e.preventDefault();
                    alert('Passwords do not match.');
                    return;
                }
                
                if (password.length < 6) {
                    e.preventDefault();
                    alert('Password must be at least 6 characters long.');
                    return;
                }
                
                // Show loading state
                registerButton.disabled = true;
                registerButtonText.textContent = 'Registering...';
                registerLoadingIcon.style.display = 'inline-block';
            });
        }
        
        // Forgot password link
        const forgotPassword = document.querySelector('.forgot-password');
        if (forgotPassword) {
            forgotPassword.addEventListener('click', (e) => {
                e.preventDefault();
                const userType = userTypeInput.value;
                const username = usernameInput.value;
                
                if (!username) {
                    alert('Please enter your username or email first.');
                    return;
                }
                
                alert(`Password reset request sent for ${username} (${userType}).\n\nIn a real system, this would send a password reset email.`);
            });
        }
        
        // Demo credentials auto-fill for testing
        document.addEventListener('keydown', (e) => {
            // Press Ctrl+1 for demo student
            if (e.ctrlKey && e.key === '1') {
                e.preventDefault();
                if (usernameInput) {
                    usernameInput.value = 'student001';
                    passwordInput.value = 'password123';
                    if (studentType) studentType.click();
                }
            }
            // Press Ctrl+2 for demo teacher
            if (e.ctrlKey && e.key === '2') {
                e.preventDefault();
                if (usernameInput) {
                    usernameInput.value = 'prof.smith';
                    passwordInput.value = 'password123';
                    if (teacherType) teacherType.click();
                }
            }
            // Press Ctrl+3 for demo admin
            if (e.ctrlKey && e.key === '3') {
                e.preventDefault();
                if (usernameInput) {
                    usernameInput.value = 'admin';
                    passwordInput.value = 'password123';
                    if (teacherType) teacherType.click();
                }
            }
        });
        
        // Password strength indicator for registration
        const passwordInputReg = document.getElementById('reg_password');
        if (passwordInputReg) {
            passwordInputReg.addEventListener('input', function() {
                const password = this.value;
                const strengthIndicator = document.getElementById('password-strength') || 
                    (() => {
                        const div = document.createElement('div');
                        div.id = 'password-strength';
                        div.style.marginTop = '5px';
                        div.style.fontSize = '12px';
                        this.parentNode.appendChild(div);
                        return div;
                    })();
                
                let strength = 0;
                let message = '';
                let color = '#666';
                
                if (password.length >= 8) strength++;
                if (/[A-Z]/.test(password)) strength++;
                if (/[0-9]/.test(password)) strength++;
                if (/[^A-Za-z0-9]/.test(password)) strength++;
                
                switch(strength) {
                    case 0:
                    case 1:
                        message = 'Very Weak';
                        color = '#e74c3c';
                        break;
                    case 2:
                        message = 'Weak';
                        color = '#e67e22';
                        break;
                    case 3:
                        message = 'Good';
                        color = '#f1c40f';
                        break;
                    case 4:
                        message = 'Strong';
                        color = '#2ecc71';
                        break;
                }
                
                strengthIndicator.innerHTML = `<span style="color: ${color}">Strength: ${message}</span>`;
            });
        }
    </script>
</body>
</html>
<?php
// Close connection
if (isset($conn)) {
    mysqli_close($conn);
}
?>