<?php
require_once '../config/db.php';

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'student') {
    header('Location: ../index.php');
    exit();
}

$student_id = $_SESSION['user_id'];

// Get all assignments
$sql = "SELECT a.*, u.full_name as teacher_name, 
               (SELECT grade FROM assignment_submissions WHERE assignment_id = a.id AND student_id = $student_id) as grade,
               (SELECT submitted_at FROM assignment_submissions WHERE assignment_id = a.id AND student_id = $student_id) as submitted_at
        FROM assignments a 
        LEFT JOIN users u ON a.posted_by = u.id 
        ORDER BY a.deadline ASC";
$result = mysqli_query($conn, $sql);
$assignments = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Assignments - Academic Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --accent: #1abc9c;
            --danger: #e74c3c;
            --success: #2ecc71;
            --warning: #f39c12;
        }

        body {
            background-color: #f5f7fa;
            min-height: 100vh;
        }

        .navbar {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: var(--primary);
        }

        .logo i {
            font-size: 24px;
            color: var(--accent);
            margin-right: 10px;
        }

        .logo h1 {
            font-size: 20px;
        }

        .nav-links {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .nav-links a {
            color: var(--primary);
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .nav-links a:hover {
            background-color: #f0f0f0;
        }

        .nav-links a.active {
            background-color: var(--secondary);
            color: white;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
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

        .back-btn {
            padding: 10px 20px;
            background-color: #f0f0f0;
            color: var(--primary);
            text-decoration: none;
            border-radius: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.3s;
        }

        .back-btn:hover {
            background-color: #e0e0e0;
        }

        .assignments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }

        .assignment-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }

        .assignment-card:hover {
            transform: translateY(-5px);
        }

        .assignment-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
        }

        .assignment-title {
            color: var(--primary);
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .assignment-meta {
            display: flex;
            justify-content: space-between;
            color: #666;
            font-size: 14px;
        }

        .assignment-subject {
            background-color: #e3f2fd;
            color: #1976d2;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .assignment-body {
            padding: 20px;
        }

        .assignment-description {
            color: #444;
            line-height: 1.5;
            margin-bottom: 20px;
            display: -webkit-box;
            /* -webkit-line-clamp: 3; */
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .deadline-info {
            background-color: #fff8e1;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .deadline-info i {
            color: var(--warning);
        }

        .deadline-text {
            color: #666;
            font-size: 14px;
        }

        .deadline-date {
            font-weight: 600;
            color: var(--warning);
        }

        .submission-status {
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .status-submitted {
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success);
        }

        .status-pending {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--danger);
        }

        .grade-info {
            font-weight: 600;
        }

        .assignment-footer {
            padding: 15px 20px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .teacher-info {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
            font-size: 14px;
        }

        .action-btn {
            padding: 8px 16px;
            background-color: var(--secondary);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 500;
            transition: background-color 0.3s;
        }

        .action-btn:hover {
            background-color: #2980b9;
        }

        .no-assignments {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .no-assignments i {
            font-size: 48px;
            margin-bottom: 20px;
            color: #ddd;
        }

        .filter-bar {
            background: white;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .filter-options {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .filter-btn {
            padding: 8px 16px;
            background-color: #f0f0f0;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            color: var(--primary);
            transition: all 0.3s;
        }

        .filter-btn.active {
            background-color: var(--secondary);
            color: white;
        }

        @media (max-width: 768px) {
            .container {
                margin: 20px auto;
            }
            
            .navbar {
                flex-direction: column;
                gap: 15px;
                padding: 15px;
            }
            
            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .page-header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .assignments-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-bar {
                flex-direction: column;
                gap: 15px;
                align-items: stretch;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .assignment-meta {
                flex-direction: column;
                gap: 5px;
            }
            
            .assignment-footer {
                flex-direction: column;
                gap: 10px;
                align-items: stretch;
            }
            
            .action-btn {
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <a href="../dashboard.php" class="logo">
            <i class="fas fa-graduation-cap"></i>
            <h1>Academic Portal</h1>
        </a>
        
        <div class="nav-links">
            <a href="../dashboard.php">Dashboard</a>
            <a href="view_notices.php">Notices</a>
            <a href="view_assignments.php" class="active">Assignments</a>
            <a href="view_events.php">Events</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>Assignments</h1>
            <a href="../dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <div class="filter-bar">
            <div class="filter-options">
                <button class="filter-btn active" data-filter="all">All Assignments</button>
                <button class="filter-btn" data-filter="pending">Pending</button>
                <button class="filter-btn" data-filter="submitted">Submitted</button>
                <button class="filter-btn" data-filter="graded">Graded</button>
            </div>
        </div>

        <div class="assignments-grid">
            <?php if (empty($assignments)): ?>
                <div class="no-assignments">
                    <i class="fas fa-tasks"></i>
                    <h3>No Assignments Available</h3>
                    <p>Your teachers haven't posted any assignments yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($assignments as $assignment): 
                    $deadline_passed = strtotime($assignment['deadline']) < time();
                    $is_submitted = !empty($assignment['submitted_at']);
                    $is_graded = !is_null($assignment['grade']);
                ?>
                    <div class="assignment-card" 
                         data-status="<?php echo $is_submitted ? 'submitted' : 'pending'; ?>"
                         data-graded="<?php echo $is_graded ? 'yes' : 'no'; ?>">
                        <div class="assignment-header">
                            <h3 class="assignment-title"><?php echo htmlspecialchars($assignment['title']); ?></h3>
                            <div class="assignment-meta">
                                <span class="assignment-subject"><?php echo htmlspecialchars($assignment['subject']); ?></span>
                                <span><?php echo htmlspecialchars($assignment['teacher_name']); ?></span>
                            </div>
                        </div>
                        
                        <div class="assignment-body">
                            <p class="assignment-description">
                                <?php echo htmlspecialchars($assignment['description']); ?>
                            </p>
                            
                            <div class="deadline-info">
                                <i class="fas fa-calendar-times"></i>
                                <div class="deadline-text">
                                    Deadline: <span class="deadline-date"><?php echo date('F d, Y', strtotime($assignment['deadline'])); ?></span>
                                </div>
                            </div>
                            
                            <div class="submission-status <?php echo $is_submitted ? 'status-submitted' : 'status-pending'; ?>">
                                <span>
                                    <?php if ($is_submitted): ?>
                                        <i class="fas fa-check-circle"></i> Submitted on <?php echo date('M d, Y', strtotime($assignment['submitted_at'])); ?>
                                    <?php else: ?>
                                        <i class="fas fa-exclamation-circle"></i> Not Submitted
                                    <?php endif; ?>
                                </span>
                                <?php if ($is_graded): ?>
                                    <span class="grade-info">Grade: <?php echo $assignment['grade']; ?>/100</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="assignment-footer">
                            <div class="teacher-info">
                                <i class="fas fa-chalkboard-teacher"></i>
                                <?php echo htmlspecialchars($assignment['teacher_name']); ?>
                            </div>
                            <?php if ($is_submitted): ?>
                                <a href="#" class="action-btn">View Submission</a>
                            <?php elseif ($deadline_passed): ?>
                                <button class="action-btn" disabled style="background-color: #ccc;">Deadline Passed</button>
                            <?php else: ?>
                                <a href="submit_assignment.php" class="action-btn">Submit Assignment</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Filter functionality
        document.addEventListener('DOMContentLoaded', function() {
            const filterBtns = document.querySelectorAll('.filter-btn');
            const assignmentCards = document.querySelectorAll('.assignment-card');
            
            filterBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    // Remove active class from all buttons
                    filterBtns.forEach(b => b.classList.remove('active'));
                    // Add active class to clicked button
                    this.classList.add('active');
                    
                    const filter = this.getAttribute('data-filter');
                    filterAssignments(filter);
                });
            });
            
            function filterAssignments(filter) {
                assignmentCards.forEach(card => {
                    const status = card.getAttribute('data-status');
                    const graded = card.getAttribute('data-graded');
                    
                    if (filter === 'all') {
                        card.style.display = 'block';
                    } else if (filter === 'pending' && status === 'pending') {
                        card.style.display = 'block';
                    } else if (filter === 'submitted' && status === 'submitted') {
                        card.style.display = 'block';
                    } else if (filter === 'graded' && graded === 'yes') {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                });
            }
        });
    </script>
</body>
</html>
<?php
// Free result
mysqli_free_result($result);
?>