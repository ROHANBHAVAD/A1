<?php
require_once '../config/db.php';

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'student') {
    header('Location: ../index.php');
    exit();
}

// Get all notices for students
$sql = "SELECT n.*, u.full_name FROM notices n 
        LEFT JOIN users u ON n.posted_by = u.id 
        WHERE n.target_audience IN ('all', 'students') 
        ORDER BY n.created_at DESC";
$result = mysqli_query($conn, $sql);
$notices = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Notices - Academic Portal</title>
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
            --light: #ecf0f1;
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
            max-width: 1000px;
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

        .notices-container {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .notice-item {
            padding: 25px;
            border-bottom: 1px solid #eee;
            transition: background-color 0.3s;
        }

        .notice-item:hover {
            background-color: #f9f9f9;
        }

        .notice-item:last-child {
            border-bottom: none;
        }

        .notice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .notice-title {
            color: var(--primary);
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .notice-meta {
            color: #666;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .notice-meta i {
            margin-right: 5px;
        }

        .notice-content {
            color: #444;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .notice-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            margin-left: 10px;
        }

        .badge-all {
            background-color: #e3f2fd;
            color: #1976d2;
        }

        .badge-students {
            background-color: #f3e5f5;
            color: #7b1fa2;
        }

        .no-notices {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .no-notices i {
            font-size: 48px;
            margin-bottom: 20px;
            color: #ddd;
        }

        .filter-bar {
            background: white;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            margin-bottom: 20px;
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

        .search-box {
            position: relative;
        }

        .search-box input {
            padding: 8px 15px 8px 35px;
            border: 2px solid #ddd;
            border-radius: 5px;
            width: 250px;
        }

        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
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
            
            .filter-bar {
                flex-direction: column;
                gap: 15px;
                align-items: stretch;
            }
            
            .search-box input {
                width: 100%;
            }
            
            .notice-header {
                flex-direction: column;
                gap: 10px;
            }
            
            .notice-meta {
                flex-wrap: wrap;
                gap: 10px;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .notice-item {
                padding: 15px;
            }
            
            .filter-options {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-btn {
                width: 100%;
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
            <a href="view_notices.php" class="active">Notices</a>
            <a href="view_assignments.php">Assignments</a>
            <a href="view_events.php">Events</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>Notices & Announcements</h1>
            <a href="../dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <div class="filter-bar">
            <div class="filter-options">
                <button class="filter-btn active" data-filter="all">All Notices</button>
                <button class="filter-btn" data-filter="recent">Recent</button>
                <button class="filter-btn" data-filter="important">Important</button>
            </div>
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search notices...">
            </div>
        </div>

        <div class="notices-container">
            <?php if (empty($notices)): ?>
                <div class="no-notices">
                    <i class="fas fa-bullhorn"></i>
                    <h3>No Notices Available</h3>
                    <p>Check back later for announcements from your teachers.</p>
                </div>
            <?php else: ?>
                <?php foreach ($notices as $notice): ?>
                    <div class="notice-item" data-category="all">
                        <div class="notice-header">
                            <div>
                                <h3 class="notice-title">
                                    <?php echo htmlspecialchars($notice['title']); ?>
                                    <span class="notice-badge badge-<?php echo $notice['target_audience']; ?>">
                                        <?php echo ucfirst($notice['target_audience']); ?>
                                    </span>
                                </h3>
                                <div class="notice-meta">
                                    <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($notice['full_name'] ?? 'System'); ?></span>
                                    <span><i class="fas fa-calendar"></i> <?php echo date('F d, Y', strtotime($notice['created_at'])); ?></span>
                                    <span><i class="fas fa-clock"></i> <?php echo date('h:i A', strtotime($notice['created_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="notice-content">
                            <?php echo nl2br(htmlspecialchars($notice['content'])); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Filter and search functionality
        document.addEventListener('DOMContentLoaded', function() {
            const filterBtns = document.querySelectorAll('.filter-btn');
            const searchInput = document.getElementById('searchInput');
            const noticeItems = document.querySelectorAll('.notice-item');
            
            // Filter buttons
            filterBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    // Remove active class from all buttons
                    filterBtns.forEach(b => b.classList.remove('active'));
                    // Add active class to clicked button
                    this.classList.add('active');
                    
                    const filter = this.getAttribute('data-filter');
                    filterNotices(filter);
                });
            });
            
            // Search functionality
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                filterNotices('all', searchTerm);
            });
            
            function filterNotices(filter, searchTerm = '') {
                noticeItems.forEach(item => {
                    const title = item.querySelector('.notice-title').textContent.toLowerCase();
                    const content = item.querySelector('.notice-content').textContent.toLowerCase();
                    const matchesSearch = searchTerm === '' || 
                                        title.includes(searchTerm) || 
                                        content.includes(searchTerm);
                    
                    if (filter === 'all' && matchesSearch) {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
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