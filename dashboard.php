<?php
require_once 'config/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Get user data
$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];
$full_name = $_SESSION['full_name'];
$department = $_SESSION['department'] ?? 'General';

// Get counts for dashboard
$notices_count = 0;
$assignments_count = 0;
$events_count = 0;

if ($user_type == 'teacher' || $user_type == 'admin') {
    // For teachers/admins, get counts of items they posted
    $notices_sql = "SELECT COUNT(*) as count FROM notices WHERE posted_by = $user_id";
    $assignments_sql = "SELECT COUNT(*) as count FROM assignments WHERE posted_by = $user_id";
    $events_sql = "SELECT COUNT(*) as count FROM events WHERE organizer = $user_id";
} else {
    // For students, get counts of all items
    $notices_sql = "SELECT COUNT(*) as count FROM notices WHERE target_audience IN ('all', 'students')";
    $assignments_sql = "SELECT COUNT(*) as count FROM assignments";
    $events_sql = "SELECT COUNT(*) as count FROM events";
}

$result = mysqli_query($conn, $notices_sql);
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $notices_count = $row['count'];
}

$result = mysqli_query($conn, $assignments_sql);
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $assignments_count = $row['count'];
}

$result = mysqli_query($conn, $events_sql);
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $events_count = $row['count'];
}

// Get recent notices
if ($user_type == 'student') {
    $recent_notices_sql = "SELECT n.*, u.full_name FROM notices n 
                          LEFT JOIN users u ON n.posted_by = u.id 
                          WHERE n.target_audience IN ('all', 'students') 
                          ORDER BY n.created_at DESC LIMIT 5";
} else {
    $recent_notices_sql = "SELECT n.*, u.full_name FROM notices n 
                          LEFT JOIN users u ON n.posted_by = u.id 
                          ORDER BY n.created_at DESC LIMIT 5";
}
$recent_notices = mysqli_query($conn, $recent_notices_sql);

// Get upcoming events
$upcoming_events_sql = "SELECT * FROM events 
                       WHERE event_date >= CURDATE() 
                       ORDER BY event_date ASC 
                       LIMIT 3";
$upcoming_events = mysqli_query($conn, $upcoming_events_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Academic Portal</title>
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
            --info: #17a2b8;
            --shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            --shadow-hover: 0 10px 25px rgba(0, 0, 0, 0.12);
            --radius: 12px;
            --transition: all 0.3s ease;
        }

        body {
            background-color: #f5f7fa;
            min-height: 100vh;
            color: #333;
            line-height: 1.6;
        }

        /* Navigation Bar */
        .navbar {
            background: white;
            padding: 0 25px;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
            height: 70px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo i {
            font-size: 28px;
            color: var(--accent);
        }

        .logo h1 {
            font-size: 22px;
            color: var(--primary);
            font-weight: 700;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 15px;
            background: #f8f9fa;
            border-radius: 25px;
            transition: var(--transition);
        }

        .user-profile:hover {
            background: #e9ecef;
        }

        .avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
            flex-shrink: 0;
        }

        .user-details h3 {
            font-size: 15px;
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 2px;
        }

        .user-details p {
            font-size: 13px;
            color: #666;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .user-details p .badge {
            background: var(--secondary);
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 500;
        }

        .logout-btn {
            padding: 8px 20px;
            background-color: var(--danger);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }

        .logout-btn:hover {
            background-color: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
        }

        /* Main Container */
        .container {
            display: flex;
            min-height: calc(100vh - 70px);
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: white;
            padding: 25px 0;
            box-shadow: var(--shadow);
            position: relative;
            z-index: 100;
        }

        .sidebar-menu {
            list-style: none;
        }

        .menu-item {
            padding: 16px 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            color: var(--primary);
            text-decoration: none;
            transition: var(--transition);
            border-left: 4px solid transparent;
            margin: 5px 0;
            font-weight: 500;
        }

        .menu-item:hover {
            background-color: rgba(52, 152, 219, 0.08);
            border-left-color: var(--secondary);
            color: var(--secondary);
        }

        .menu-item.active {
            background-color: rgba(52, 152, 219, 0.1);
            border-left-color: var(--secondary);
            color: var(--secondary);
            font-weight: 600;
        }

        .menu-item i {
            font-size: 18px;
            width: 24px;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
            background: #f8f9fa;
        }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 35px;
            border-radius: var(--radius);
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }

        .welcome-banner::before {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            top: -100px;
            right: -50px;
        }

        .welcome-banner h1 {
            font-size: 28px;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .welcome-banner p {
            opacity: 0.9;
            font-size: 16px;
            max-width: 600px;
        }

        /* Statistics Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: var(--transition);
            cursor: pointer;
            border: 1px solid transparent;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
            border-color: var(--accent);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            flex-shrink: 0;
        }

        .stat-icon.notices {
            background: linear-gradient(135deg, #3498db, #2980b9);
        }

        .stat-icon.assignments {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
        }

        .stat-icon.events {
            background: linear-gradient(135deg, #9b59b6, #8e44ad);
        }

        .stat-icon.users {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        .stat-info h3 {
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-info .count {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary);
            line-height: 1;
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        /* Activity Cards */
        .activity-card, .events-card {
            background: white;
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
            height: 100%;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .section-header h2 {
            color: var(--primary);
            font-size: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .view-all {
            color: var(--secondary);
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: var(--transition);
        }

        .view-all:hover {
            color: var(--primary);
            transform: translateX(5px);
        }

        .activity-list {
            list-style: none;
        }

        .activity-item {
            padding: 18px 0;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 15px;
            transition: var(--transition);
        }

        .activity-item:hover {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 18px 10px;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background-color: rgba(52, 152, 219, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--secondary);
            flex-shrink: 0;
            font-size: 18px;
        }

        .activity-content {
            flex: 1;
            min-width: 0; /* For text truncation */
        }

        .activity-content h4 {
            color: var(--primary);
            margin-bottom: 5px;
            font-size: 16px;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .activity-content p {
            color: #666;
            font-size: 14px;
        }

        .activity-time {
            color: #999;
            font-size: 12px;
            margin-left: auto;
            flex-shrink: 0;
            background: #f8f9fa;
            padding: 5px 10px;
            border-radius: 12px;
        }

        /* Events Section */
        .event-item {
            padding: 18px 0;
            border-bottom: 1px solid #f0f0f0;
            transition: var(--transition);
        }

        .event-item:hover {
            transform: translateX(5px);
        }

        .event-item:last-child {
            border-bottom: none;
        }

        .event-date {
            background: var(--accent);
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 12px;
        }

        .event-title {
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 16px;
        }

        .event-details {
            color: #666;
            font-size: 14px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .action-btn {
            background: white;
            padding: 25px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            text-align: center;
            text-decoration: none;
            color: var(--primary);
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
            border: 2px solid transparent;
        }

        .action-btn:hover {
            background: var(--secondary);
            color: white;
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
            border-color: var(--secondary);
        }

        .action-btn i {
            font-size: 36px;
            transition: var(--transition);
        }

        .action-btn:hover i {
            transform: scale(1.1);
        }

        .action-btn span {
            font-weight: 600;
            font-size: 16px;
        }

        /* No Data States */
        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        .no-data i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .no-data h4 {
            font-size: 18px;
            margin-bottom: 10px;
            color: #666;
        }

        /* Mobile Menu Toggle */
        .menu-toggle {
            display: none;
            background: var(--secondary);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            font-size: 20px;
            cursor: pointer;
            align-items: center;
            justify-content: center;
        }

        /* Session Warning */
        #session-warning {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--warning);
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            z-index: 9999;
            box-shadow: var(--shadow-hover);
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.5s ease;
            max-width: 400px;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .sidebar {
                width: 220px;
            }
            
            .welcome-banner h1 {
                font-size: 24px;
            }
        }

        @media (max-width: 992px) {
            .container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                padding: 0;
                height: auto;
                box-shadow: none;
                border-bottom: 1px solid #eee;
            }
            
            .sidebar-menu {
                display: flex;
                overflow-x: auto;
                padding: 10px;
                gap: 5px;
            }
            
            .menu-item {
                white-space: nowrap;
                border-left: none;
                border-bottom: 3px solid transparent;
                padding: 12px 20px;
                border-radius: 8px;
                margin: 0;
            }
            
            .menu-item:hover, .menu-item.active {
                border-left: none;
                border-bottom-color: var(--secondary);
                background: rgba(52, 152, 219, 0.1);
            }
            
            .menu-toggle {
                display: flex;
            }
            
            .main-content {
                padding: 20px;
            }
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .quick-actions {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .navbar {
                padding: 0 15px;
                height: 60px;
                flex-wrap: wrap;
                gap: 15px;
            }
            
            .logo h1 {
                font-size: 18px;
            }
            
            .user-info {
                gap: 10px;
            }
            
            .user-profile {
                padding: 6px 12px;
            }
            
            .avatar {
                width: 36px;
                height: 36px;
                font-size: 16px;
            }
            
            .user-details h3 {
                font-size: 14px;
            }
            
            .user-details p {
                font-size: 12px;
            }
            
            .logout-btn {
                padding: 6px 15px;
                font-size: 13px;
            }
            
            .welcome-banner {
                padding: 25px;
                margin-bottom: 20px;
            }
            
            .welcome-banner h1 {
                font-size: 22px;
            }
            
            .welcome-banner p {
                font-size: 14px;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .stat-card {
                padding: 20px;
            }
            
            .stat-icon {
                width: 50px;
                height: 50px;
                font-size: 20px;
            }
            
            .stat-info .count {
                font-size: 28px;
            }
            
            .activity-card, .events-card {
                padding: 20px;
            }
            
            .section-header h2 {
                font-size: 18px;
            }
            
            .activity-item {
                padding: 15px 0;
            }
            
            .activity-icon {
                width: 40px;
                height: 40px;
                font-size: 16px;
            }
            
            .activity-content h4 {
                font-size: 15px;
            }
            
            .activity-content p {
                font-size: 13px;
            }
            
            .action-btn {
                padding: 20px;
            }
            
            .action-btn i {
                font-size: 32px;
            }
            
            .action-btn span {
                font-size: 15px;
            }
        }

        @media (max-width: 576px) {
            body {
                font-size: 14px;
            }
            
            .navbar {
                flex-direction: column;
                height: auto;
                padding: 15px;
                gap: 15px;
            }
            
            .logo {
                width: 100%;
                justify-content: center;
            }
            
            .user-info {
                width: 100%;
                justify-content: space-between;
            }
            
            .main-content {
                padding: 15px;
            }
            
            .welcome-banner {
                padding: 20px;
                text-align: center;
            }
            
            .welcome-banner::before {
                display: none;
            }
            
            .sidebar-menu {
                flex-direction: column;
                gap: 5px;
            }
            
            .menu-item {
                width: 100%;
                text-align: center;
                justify-content: center;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
            
            .activity-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
                text-align: center;
            }
            
            .activity-icon {
                align-self: center;
            }
            
            .activity-content {
                text-align: center;
                width: 100%;
            }
            
            .activity-time {
                margin-left: 0;
                align-self: center;
            }
            
            .dashboard-grid {
                gap: 15px;
            }
            
            #session-warning {
                left: 15px;
                right: 15px;
                top: 15px;
                max-width: none;
                flex-direction: column;
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .container {
                min-height: calc(100vh - 140px);
            }
            
            .stat-card {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .view-all {
                align-self: flex-end;
            }
            
            .event-item {
                text-align: center;
            }
            
            .action-btn {
                padding: 15px;
            }
            
            .action-btn i {
                font-size: 28px;
            }
            
            .action-btn span {
                font-size: 14px;
            }
            
            .menu-item {
                padding: 10px 15px;
                font-size: 14px;
            }
            
            .menu-item i {
                font-size: 16px;
            }
        }

        @media (max-width: 360px) {
            .user-profile {
                flex-direction: column;
                text-align: center;
                gap: 8px;
                padding: 10px;
            }
            
            .logout-btn {
                width: 100%;
                justify-content: center;
            }
            
            .stat-info .count {
                font-size: 24px;
            }
            
            .activity-content h4 {
                font-size: 14px;
            }
            
            .event-title {
                font-size: 15px;
            }
            
            .welcome-banner h1 {
                font-size: 20px;
            }
        }

        /* Print Styles */
        @media print {
            .navbar, .sidebar, .logout-btn, .view-all, .action-btn:hover {
                display: none !important;
            }
            
            .container {
                display: block;
            }
            
            .main-content {
                padding: 0;
            }
            
            .stat-card, .activity-card, .events-card {
                box-shadow: none;
                border: 1px solid #ddd;
                break-inside: avoid;
            }
        }

        /* Dark Mode Support (Optional) */
        @media (prefers-color-scheme: dark) {
            :root {
                --primary: #ecf0f1;
                --secondary: #3498db;
                --light: #2c3e50;
                --dark: #ecf0f1;
            }
            
            body {
                background-color: #1a1a2e;
                color: #e0e0e0;
            }
            
            .navbar, .sidebar, .stat-card, .activity-card, .events-card, .action-btn {
                background: #16213e;
                color: #e0e0e0;
            }
            
            .user-profile {
                background: #1a1a2e;
            }
            
            .activity-time {
                background: #1a1a2e;
                color: #aaa;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="logo">
            <i class="fas fa-graduation-cap"></i>
            <h1>Academic Portal</h1>
        </div>
        
        <div class="user-info">
            <div class="user-profile">
                <div class="avatar">
                    <?php echo strtoupper(substr($full_name, 0, 1)); ?>
                </div>
                <div class="user-details">
                    <h3><?php echo htmlspecialchars($full_name); ?></h3>
                    <p><?php echo ucfirst($user_type); ?> | <?php echo htmlspecialchars($department); ?></p>
                </div>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </nav>

    <div class="container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="menu-item active">
                    <i class="fas fa-home"></i> Dashboard
                </a></li>
                
                <?php if ($user_type == 'teacher' || $user_type == 'admin'): ?>
                    <li><a href="teacher/add_notice.php" class="menu-item">
                        <i class="fas fa-bullhorn"></i> Add Notice
                    </a></li>
                    <li><a href="teacher/add_assignment.php" class="menu-item">
                        <i class="fas fa-tasks"></i> Add Assignment
                    </a></li>
                    <li><a href="teacher/add_event.php" class="menu-item">
                        <i class="fas fa-calendar-plus"></i> Add Event
                    </a></li>
                <?php endif; ?>
                
                <?php if ($user_type == 'student'): ?>
                    <li><a href="student/view_notices.php" class="menu-item">
                        <i class="fas fa-bullhorn"></i> View Notices
                    </a></li>
                    <li><a href="student/view_assignments.php" class="menu-item">
                        <i class="fas fa-tasks"></i> View Assignments
                    </a></li>
                    <li><a href="student/view_events.php" class="menu-item">
                        <i class="fas fa-calendar-alt"></i> View Events
                    </a></li>
                <?php endif; ?>
                
                <li><a href="message.php" class="menu-item">
                    <i class="fas fa-comments"></i> Messages
                </a></li>
                <li><a href="#" class="menu-item">
                    <i class="fas fa-cog"></i> Settings
                </a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <h1>Welcome, <?php echo htmlspecialchars($full_name); ?>!</h1>
                <p>Here's what's happening in your academic portal today.</p>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-icon notices">
                        <i class="fas fa-bullhorn"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Total Notices</h3>
                        <div class="count"><?php echo $notices_count; ?></div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon assignments">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Assignments</h3>
                        <div class="count"><?php echo $assignments_count; ?></div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon events">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Upcoming Events</h3>
                        <div class="count"><?php echo $events_count; ?></div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon users">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Account Type</h3>
                        <div class="count"><?php echo ucfirst($user_type); ?></div>
                    </div>
                </div>
            </div>

            <!-- Dashboard Grid -->
            <div class="dashboard-grid">
                <!-- Recent Activity -->
                <div class="recent-activity">
                    <div class="section-header">
                        <h2>Recent Notices</h2>
                        <a href="<?php echo ($user_type == 'student') ? 'student/view_notices.php' : '#'; ?>" class="view-all">View All</a>
                    </div>
                    
                    <ul class="activity-list">
                        <?php if (mysqli_num_rows($recent_notices) > 0): ?>
                            <?php while ($notice = mysqli_fetch_assoc($recent_notices)): ?>
                            <li class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-bullhorn"></i>
                                </div>
                                <div class="activity-content">
                                    <h4><?php echo htmlspecialchars($notice['title']); ?></h4>
                                    <p>Posted by <?php echo htmlspecialchars($notice['full_name'] ?? 'System'); ?></p>
                                </div>
                                <span class="activity-time">
                                    <?php echo date('M d, Y', strtotime($notice['created_at'])); ?>
                                </span>
                            </li>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <li class="activity-item">
                                <div class="activity-content">
                                    <h4>No notices available</h4>
                                    <p>Check back later for updates</p>
                                </div>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Upcoming Events -->
                <div class="upcoming-events">
                    <div class="section-header">
                        <h2>Upcoming Events</h2>
                        <a href="<?php echo ($user_type == 'student') ? 'student/view_events.php' : '#'; ?>" class="view-all">View All</a>
                    </div>
                    
                    <?php if (mysqli_num_rows($upcoming_events) > 0): ?>
                        <?php while ($event = mysqli_fetch_assoc($upcoming_events)): ?>
                        <div class="event-item">
                            <div class="event-date">
                                <?php echo date('M d', strtotime($event['event_date'])); ?>
                            </div>
                            <div class="event-title"><?php echo htmlspecialchars($event['title']); ?></div>
                            <div class="event-details">
                                <?php echo htmlspecialchars(substr($event['description'], 0, 80)); ?>...
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="event-item">
                            <div class="event-title">No upcoming events</div>
                            <div class="event-details">
                                Check back later for scheduled events
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <?php if ($user_type == 'teacher' || $user_type == 'admin'): ?>
                    <a href="teacher/add_notice.php" class="action-btn">
                        <i class="fas fa-bullhorn"></i>
                        <span>Add New Notice</span>
                    </a>
                    <a href="teacher/add_assignment.php" class="action-btn">
                        <i class="fas fa-tasks"></i>
                        <span>Create Assignment</span>
                    </a>
                    <a href="teacher/add_event.php" class="action-btn">
                        <i class="fas fa-calendar-plus"></i>
                        <span>Schedule Event</span>
                    </a>
                    <a href="#" class="action-btn">
                        <i class="fas fa-chart-bar"></i>
                        <span>View Analytics</span>
                    </a>
                <?php else: ?>
                    <a href="student/view_notices.php" class="action-btn">
                        <i class="fas fa-bullhorn"></i>
                        <span>View Notices</span>
                    </a>
                    <a href="student/view_assignments.php" class="action-btn">
                        <i class="fas fa-tasks"></i>
                        <span>Assignments</span>
                    </a>
                    <a href="student/view_events.php" class="action-btn">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Events Calendar</span>
                    </a>
                    <a href="#" class="action-btn">
                        <i class="fas fa-book"></i>
                        <span>Study Materials</span>
                    </a>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // Set active menu item based on current page
        document.addEventListener('DOMContentLoaded', function() {
            const currentPage = window.location.pathname.split('/').pop();
            const menuItems = document.querySelectorAll('.menu-item');
            
            menuItems.forEach(item => {
                const href = item.getAttribute('href');
                if (href && (href.includes(currentPage) || (currentPage === '' && href.includes('dashboard.php')))) {
                    item.classList.add('active');
                }
            });
            
            // Add click animation to stat cards
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach(card => {
                card.addEventListener('click', function() {
                    this.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        this.style.transform = 'translateY(-5px)';
                    }, 150);
                });
            });
        });
    </script>
</body>
</html>
<?php
// Free result and close connection if needed
if (isset($recent_notices)) {
    mysqli_free_result($recent_notices);
}
if (isset($upcoming_events)) {
    mysqli_free_result($upcoming_events);
}
mysqli_close($conn);
?>