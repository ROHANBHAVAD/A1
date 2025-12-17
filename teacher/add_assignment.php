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
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $subject = mysqli_real_escape_string($conn, $_POST['subject']);
    $deadline = mysqli_real_escape_string($conn, $_POST['deadline']);
    $user_id = $_SESSION['user_id'];
    
    if (empty($title) || empty($description) || empty($subject) || empty($deadline)) {
        $error = "Please fill in all required fields";
    } else {
        $sql = "INSERT INTO assignments (title, description, subject, deadline, posted_by) 
                VALUES ('$title', '$description', '$subject', '$deadline', '$user_id')";
        
        if (mysqli_query($conn, $sql)) {
            $success = "Assignment created successfully!";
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
    <title>Add Assignment - Academic Portal</title>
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
            --danger: #e74c3c;
            --success: #2ecc71;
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
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .form-column {
            display: flex;
            flex-direction: column;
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
            min-height: 200px;
            resize: vertical;
        }

        .alert {
            grid-column: 1 / -1;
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

        .submit-btn {
            grid-column: 1 / -1;
            padding: 15px;
            background-color: var(--accent);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .submit-btn:hover {
            background-color: #16a085;
        }

        .recent-assignments {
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

        .assignment-list {
            list-style: none;
        }

        .assignment-item {
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 8px;
            background-color: #f8f9fa;
            border-left: 4px solid var(--accent);
        }

        .assignment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .assignment-title {
            color: var(--primary);
            font-weight: 600;
            font-size: 18px;
        }

        .assignment-deadline {
            background-color: var(--danger);
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 14px;
        }

        .assignment-subject {
            color: var(--secondary);
            font-weight: 500;
            margin-bottom: 10px;
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .form-container {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .form-column:first-child {
                order: 2;
            }
            
            .form-column:last-child {
                order: 1;
            }
        }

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
            
            .recent-assignments {
                padding: 20px;
            }
            
            .assignment-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }

        @media (max-width: 480px) {
            .btn {
                padding: 8px 15px;
                font-size: 14px;
            }
            
            .form-control {
                padding: 10px 12px;
                font-size: 14px;
            }
            
            .submit-btn {
                padding: 12px;
                font-size: 16px;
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
            <a href="add_notice.php"><i class="fas fa-bullhorn"></i> Add Notice</a>
            <a href="add_assignment.php" style="background-color: rgba(52, 152, 219, 0.1);"><i class="fas fa-tasks"></i> Add Assignment</a>
            <a href="add_event.php"><i class="fas fa-calendar-plus"></i> Add Event</a>
        </div>
    </nav>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-tasks"></i> Create New Assignment</h1>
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

        <!-- Assignment Form -->
        <form method="POST" action="">
            <div class="form-container">
                <div class="form-column">
                    <div class="form-group">
                        <label for="title">Assignment Title *</label>
                        <input type="text" id="title" name="title" class="form-control" 
                               placeholder="e.g., Web Development Project" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="subject">Subject *</label>
                        <input type="text" id="subject" name="subject" class="form-control" 
                               placeholder="e.g., Computer Science, Mathematics" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="deadline">Submission Deadline *</label>
                        <input type="date" id="deadline" name="deadline" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-column">
                    <div class="form-group">
                        <label for="description">Assignment Description *</label>
                        <textarea id="description" name="description" class="form-control" 
                                  placeholder="Provide detailed instructions for the assignment..." 
                                  required></textarea>
                    </div>
                </div>
                
                <button type="submit" class="submit-btn">
                    <i class="fas fa-plus-circle"></i> Create Assignment
                </button>
            </div>
        </form>

        <!-- Recent Assignments -->
        <div class="recent-assignments">
            <h2 class="section-title"><i class="fas fa-history"></i> Recent Assignments</h2>
            
            <?php
            $user_id = $_SESSION['user_id'];
            $sql = "SELECT * FROM assignments 
                    WHERE posted_by = '$user_id' 
                    ORDER BY created_at DESC 
                    LIMIT 5";
            $result = mysqli_query($conn, $sql);
            
            if (mysqli_num_rows($result) > 0): ?>
                <ul class="assignment-list">
                    <?php while ($assignment = mysqli_fetch_assoc($result)): 
                        $deadline = new DateTime($assignment['deadline']);
                        $today = new DateTime();
                        $days_left = $today->diff($deadline)->days;
                        $is_past_due = $deadline < $today;
                    ?>
                    <li class="assignment-item">
                        <div class="assignment-header">
                            <div class="assignment-title"><?php echo htmlspecialchars($assignment['title']); ?></div>
                            <div class="assignment-deadline" style="background-color: <?php echo $is_past_due ? 'var(--danger)' : 'var(--warning)'; ?>">
                                <i class="far fa-clock"></i> 
                                <?php echo date('M d, Y', strtotime($assignment['deadline'])); ?>
                                <?php if (!$is_past_due): ?>
                                    (<?php echo $days_left; ?> days left)
                                <?php else: ?>
                                    (Past Due)
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="assignment-subject">
                            <i class="fas fa-book"></i> <?php echo htmlspecialchars($assignment['subject']); ?>
                        </div>
                        <p><?php echo htmlspecialchars(substr($assignment['description'], 0, 200)); ?>...</p>
                    </li>
                    <?php endwhile; ?>
                </ul>
            <?php else: ?>
                <p style="text-align: center; color: #666; padding: 20px;">
                    <i class="fas fa-clipboard-list"></i> No assignments created yet.
                </p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Set minimum date to today
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('deadline').min = today;
            
            // Form validation
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                const title = document.getElementById('title').value.trim();
                const subject = document.getElementById('subject').value.trim();
                const description = document.getElementById('description').value.trim();
                const deadline = document.getElementById('deadline').value;
                
                if (!title || !subject || !description || !deadline) {
                    e.preventDefault();
                    alert('Please fill in all required fields');
                    return false;
                }
                
                // Show loading state
                const button = this.querySelector('button[type="submit"]');
                const originalText = button.innerHTML;
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
                button.disabled = true;
                
                setTimeout(() => {
                    button.innerHTML = originalText;
                    button.disabled = false;
                }, 3000);
            });
        });
    </script>
</body>
</html>
<?php
// Close connection
mysqli_close($conn);
?>