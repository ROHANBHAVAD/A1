<?php
require_once '../config/db.php';

// Check if user is logged in and is a teacher/admin
if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] != 'teacher' && $_SESSION['user_type'] != 'admin')) {
    header('Location: ../index.php');
    exit();
}

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    $target_audience = mysqli_real_escape_string($conn, $_POST['target_audience']);
    $user_id = $_SESSION['user_id'];
    $user_type = $_SESSION['user_type'];
    
    if (empty($title) || empty($content)) {
        $error = "Please fill in all required fields";
    } else {
        $sql = "INSERT INTO notices (title, content, posted_by, user_type, target_audience) 
                VALUES ('$title', '$content', '$user_id', '$user_type', '$target_audience')";
        
        if (mysqli_query($conn, $sql)) {
            $success = "Notice published successfully!";
        } else {
            $error = "Error: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Notice - Academic Portal</title>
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
            --warning: #f39c12;
            --shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        body {
            background-color: #f5f7fa;
            min-height: 100vh;
        }

        .navbar {
            background: white;
            padding: 15px 30px;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
        }

        .logo i {
            font-size: 28px;
            color: var(--accent);
            margin-right: 10px;
        }

        .logo h1 {
            font-size: 22px;
            color: var(--primary);
        }

        .nav-links {
            display: flex;
            gap: 20px;
        }

        .nav-links a {
            color: var(--primary);
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .nav-links a:hover {
            background-color: rgba(52, 152, 219, 0.1);
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-header h1 {
            color: var(--primary);
            font-size: 28px;
        }

        .btn {
            padding: 10px 20px;
            background-color: var(--secondary);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-weight: 500;
            transition: background-color 0.3s;
        }

        .btn:hover {
            background-color: #2980b9;
        }

        .btn-back {
            background-color: #95a5a6;
        }

        .btn-back:hover {
            background-color: #7f8c8d;
        }

        .form-container {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: var(--shadow);
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary);
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            border-color: var(--secondary);
            outline: none;
        }

        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }

        .select-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            background-color: white;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        .alert-success {
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .alert-error {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        .recent-notices {
            margin-top: 50px;
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: var(--shadow);
        }

        .section-title {
            color: var(--primary);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }

        .notice-list {
            list-style: none;
        }

        .notice-item {
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .notice-item:last-child {
            border-bottom: none;
        }

        .notice-title {
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 5px;
        }

        .notice-meta {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 15px;
                padding: 15px;
            }
            
            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .container {
                padding: 0 15px;
                margin: 20px auto;
            }
            
            .page-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .form-container {
                padding: 20px;
            }
            
            .recent-notices {
                padding: 20px;
            }
        }

        @media (max-width: 480px) {
            .btn {
                padding: 8px 15px;
                font-size: 14px;
            }
            
            .form-control, .select-control {
                padding: 10px 12px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="logo">
            <i class="fas fa-graduation-cap"></i>
            <h1>Academic Portal - Teacher Panel</h1>
        </div>
        <div class="nav-links">
            <a href="../dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="add_notice.php" style="background-color: rgba(52, 152, 219, 0.1);"><i class="fas fa-bullhorn"></i> Add Notice</a>
            <a href="add_assignment.php"><i class="fas fa-tasks"></i> Add Assignment</a>
            <a href="add_event.php"><i class="fas fa-calendar-plus"></i> Add Event</a>
        </div>
    </nav>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-bullhorn"></i> Publish New Notice</h1>
            <a href="../dashboard.php" class="btn btn-back"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Notice Form -->
        <div class="form-container">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="title">Notice Title *</label>
                    <input type="text" id="title" name="title" class="form-control" 
                           placeholder="Enter notice title" required>
                </div>
                
                <div class="form-group">
                    <label for="content">Notice Content *</label>
                    <textarea id="content" name="content" class="form-control" 
                              placeholder="Enter detailed notice content..." required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="target_audience">Target Audience</label>
                    <select id="target_audience" name="target_audience" class="select-control">
                        <option value="all">All Users</option>
                        <option value="students">Students Only</option>
                        <option value="teachers">Teachers Only</option>
                    </select>
                </div>
                
                <button type="submit" class="btn" style="width: 100%; padding: 15px;">
                    <i class="fas fa-paper-plane"></i> Publish Notice
                </button>
            </form>
        </div>

        <!-- Recent Notices -->
        <div class="recent-notices">
            <h2 class="section-title"><i class="fas fa-history"></i> Recently Published Notices</h2>
            
            <?php
            $user_id = $_SESSION['user_id'];
            $sql = "SELECT n.*, u.full_name 
                    FROM notices n 
                    LEFT JOIN users u ON n.posted_by = u.id 
                    WHERE n.posted_by = '$user_id' 
                    ORDER BY n.created_at DESC 
                    LIMIT 5";
            $result = mysqli_query($conn, $sql);
            
            if (mysqli_num_rows($result) > 0): ?>
                <ul class="notice-list">
                    <?php while ($notice = mysqli_fetch_assoc($result)): ?>
                    <li class="notice-item">
                        <div class="notice-title"><?php echo htmlspecialchars($notice['title']); ?></div>
                        <p><?php echo htmlspecialchars(substr($notice['content'], 0, 150)); ?>...</p>
                        <div class="notice-meta">
                            <i class="far fa-clock"></i> 
                            <?php echo date('M d, Y h:i A', strtotime($notice['created_at'])); ?> |
                            Target: <?php echo ucfirst($notice['target_audience']); ?>
                        </div>
                    </li>
                    <?php endwhile; ?>
                </ul>
            <?php else: ?>
                <p style="text-align: center; color: #666; padding: 20px;">
                    <i class="fas fa-inbox"></i> No notices published yet.
                </p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const title = document.getElementById('title').value.trim();
            const content = document.getElementById('content').value.trim();
            
            if (!title || !content) {
                e.preventDefault();
                alert('Please fill in all required fields');
                return false;
            }
            
            // Show loading state
            const button = this.querySelector('button[type="submit"]');
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Publishing...';
            button.disabled = true;
            
            setTimeout(() => {
                button.innerHTML = originalText;
                button.disabled = false;
            }, 3000);
        });
    </script>
</body>
</html>
<?php
// Close connection
mysqli_close($conn);
?>