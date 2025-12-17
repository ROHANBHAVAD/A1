<?php
require_once '../config/db.php';

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'student') {
    header('Location: ../index.php');
    exit();
}

// Get all events
$sql = "SELECT e.*, u.full_name as organizer_name 
        FROM events e 
        LEFT JOIN users u ON e.organizer = u.id 
        ORDER BY e.event_date ASC, e.event_time ASC";
$result = mysqli_query($conn, $sql);
$events = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Group events by month
$events_by_month = [];
foreach ($events as $event) {
    $month = date('F Y', strtotime($event['event_date']));
    if (!isset($events_by_month[$month])) {
        $events_by_month[$month] = [];
    }
    $events_by_month[$month][] = $event;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Events - Academic Portal</title>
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

        .calendar-view {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }

        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .calendar-header h2 {
            color: var(--primary);
            font-size: 22px;
        }

        .calendar-nav {
            display: flex;
            gap: 10px;
        }

        .calendar-nav-btn {
            padding: 8px 12px;
            background-color: #f0f0f0;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            color: var(--primary);
            transition: background-color 0.3s;
        }

        .calendar-nav-btn:hover {
            background-color: #e0e0e0;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
        }

        .calendar-day {
            text-align: center;
            padding: 10px;
            font-weight: 600;
            color: var(--primary);
            background-color: #f8f9fa;
            border-radius: 5px;
        }

        .calendar-cell {
            height: 100px;
            border: 1px solid #eee;
            padding: 8px;
            overflow-y: auto;
            position: relative;
        }

        .calendar-cell.today {
            background-color: #e3f2fd;
            border-color: var(--secondary);
        }

        .calendar-cell.has-event {
            background-color: #f3e5f5;
            cursor: pointer;
        }

        .event-indicator {
            width: 8px;
            height: 8px;
            background-color: var(--accent);
            border-radius: 50%;
            position: absolute;
            top: 5px;
            right: 5px;
        }

        .event-list {
            margin-top: 40px;
        }

        .month-section {
            margin-bottom: 30px;
        }

        .month-header {
            background-color: var(--primary);
            color: white;
            padding: 15px 20px;
            border-radius: 10px 10px 0 0;
            font-size: 20px;
            font-weight: 600;
        }

        .events-container {
            background: white;
            border-radius: 0 0 10px 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .event-item {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: flex-start;
            gap: 20px;
        }

        .event-item:last-child {
            border-bottom: none;
        }

        .event-date {
            text-align: center;
            min-width: 70px;
        }

        .event-day {
            font-size: 28px;
            font-weight: 700;
            color: var(--secondary);
            line-height: 1;
        }

        .event-month {
            font-size: 14px;
            color: #666;
            text-transform: uppercase;
            margin-top: 5px;
        }

        .event-details {
            flex: 1;
        }

        .event-title {
            color: var(--primary);
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .event-description {
            color: #666;
            line-height: 1.5;
            margin-bottom: 10px;
        }

        .event-meta {
            display: flex;
            gap: 20px;
            color: #666;
            font-size: 14px;
        }

        .event-meta i {
            margin-right: 5px;
            color: var(--accent);
        }

        .no-events {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .no-events i {
            font-size: 48px;
            margin-bottom: 20px;
            color: #ddd;
        }

        .view-toggle {
            display: flex;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .view-btn {
            flex: 1;
            padding: 12px;
            text-align: center;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 500;
            color: var(--primary);
            transition: all 0.3s;
        }

        .view-btn.active {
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
            
            .calendar-grid {
                display: none; /* Hide calendar on small screens */
            }
            
            .event-item {
                flex-direction: column;
                gap: 15px;
            }
            
            .event-date {
                display: flex;
                align-items: center;
                gap: 10px;
            }
            
            .event-day {
                font-size: 24px;
            }
            
            .event-month {
                margin-top: 0;
            }
            
            .event-meta {
                flex-direction: column;
                gap: 5px;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .calendar-view {
                padding: 15px;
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
            <a href="view_assignments.php">Assignments</a>
            <a href="view_events.php" class="active">Events</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>Academic Events</h1>
            <a href="../dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <div class="view-toggle">
            <button class="view-btn active" data-view="list">List View</button>
            <button class="view-btn" data-view="calendar">Calendar View</button>
        </div>

        <!-- Calendar View (Hidden by default on mobile) -->
        <div class="calendar-view" id="calendarView" style="display: none;">
            <div class="calendar-header">
                <h2 id="currentMonth"><?php echo date('F Y'); ?></h2>
                <div class="calendar-nav">
                    <button class="calendar-nav-btn" id="prevMonth"><i class="fas fa-chevron-left"></i></button>
                    <button class="calendar-nav-btn" id="todayBtn">Today</button>
                    <button class="calendar-nav-btn" id="nextMonth"><i class="fas fa-chevron-right"></i></button>
                </div>
            </div>
            <div class="calendar-grid">
                <div class="calendar-day">Sun</div>
                <div class="calendar-day">Mon</div>
                <div class="calendar-day">Tue</div>
                <div class="calendar-day">Wed</div>
                <div class="calendar-day">Thu</div>
                <div class="calendar-day">Fri</div>
                <div class="calendar-day">Sat</div>
                <!-- Calendar cells will be populated by JavaScript -->
            </div>
        </div>

        <!-- List View -->
        <div class="event-list" id="listView">
            <?php if (empty($events_by_month)): ?>
                <div class="no-events">
                    <i class="fas fa-calendar-times"></i>
                    <h3>No Events Scheduled</h3>
                    <p>Check back later for upcoming academic events.</p>
                </div>
            <?php else: ?>
                <?php foreach ($events_by_month as $month => $month_events): ?>
                    <div class="month-section">
                        <div class="month-header"><?php echo $month; ?></div>
                        <div class="events-container">
                            <?php foreach ($month_events as $event): 
                                $event_date = strtotime($event['event_date']);
                                $is_past = $event_date < time();
                            ?>
                                <div class="event-item <?php echo $is_past ? 'past-event' : ''; ?>">
                                    <div class="event-date">
                                        <div class="event-day"><?php echo date('d', $event_date); ?></div>
                                        <div class="event-month"><?php echo date('M', $event_date); ?></div>
                                    </div>
                                    <div class="event-details">
                                        <h3 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                                        <p class="event-description"><?php echo htmlspecialchars($event['description']); ?></p>
                                        <div class="event-meta">
                                            <?php if (!empty($event['event_time'])): ?>
                                                <span><i class="fas fa-clock"></i> <?php echo date('h:i A', strtotime($event['event_time'])); ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($event['venue'])): ?>
                                                <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['venue']); ?></span>
                                            <?php endif; ?>
                                            <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($event['organizer_name'] ?? 'System'); ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // View toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const viewBtns = document.querySelectorAll('.view-btn');
            const calendarView = document.getElementById('calendarView');
            const listView = document.getElementById('listView');
            
            viewBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    // Remove active class from all buttons
                    viewBtns.forEach(b => b.classList.remove('active'));
                    // Add active class to clicked button
                    this.classList.add('active');
                    
                    const view = this.getAttribute('data-view');
                    
                    if (view === 'calendar') {
                        calendarView.style.display = 'block';
                        listView.style.display = 'none';
                        generateCalendar();
                    } else {
                        calendarView.style.display = 'none';
                        listView.style.display = 'block';
                    }
                });
            });
            
            // Calendar generation
            let currentDate = new Date();
            
            function generateCalendar() {
                const calendarGrid = document.querySelector('.calendar-grid');
                // Clear existing cells except day headers
                while (calendarGrid.children.length > 7) {
                    calendarGrid.removeChild(calendarGrid.lastChild);
                }
                
                const year = currentDate.getFullYear();
                const month = currentDate.getMonth();
                const today = new Date();
                
                // Update month header
                document.getElementById('currentMonth').textContent = 
                    currentDate.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
                
                // Get first day of month and total days
                const firstDay = new Date(year, month, 1).getDay();
                const lastDay = new Date(year, month + 1, 0).getDate();
                
                // Add empty cells for days before first day of month
                for (let i = 0; i < firstDay; i++) {
                    const emptyCell = document.createElement('div');
                    emptyCell.className = 'calendar-cell';
                    calendarGrid.appendChild(emptyCell);
                }
                
                // Add cells for each day of month
                for (let day = 1; day <= lastDay; day++) {
                    const cell = document.createElement('div');
                    cell.className = 'calendar-cell';
                    cell.textContent = day;
                    
                    // Check if today
                    if (year === today.getFullYear() && month === today.getMonth() && day === today.getDate()) {
                        cell.classList.add('today');
                    }
                    
                    // Check if has event (simple mock - in real app, check against events data)
                    if (Math.random() > 0.7) { // Mock: 30% chance of having event
                        cell.classList.add('has-event');
                        const indicator = document.createElement('div');
                        indicator.className = 'event-indicator';
                        cell.appendChild(indicator);
                    }
                    
                    calendarGrid.appendChild(cell);
                }
            }
            
            // Calendar navigation
            document.getElementById('prevMonth').addEventListener('click', function() {
                currentDate.setMonth(currentDate.getMonth() - 1);
                generateCalendar();
            });
            
            document.getElementById('nextMonth').addEventListener('click', function() {
                currentDate.setMonth(currentDate.getMonth() + 1);
                generateCalendar();
            });
            
            document.getElementById('todayBtn').addEventListener('click', function() {
                currentDate = new Date();
                generateCalendar();
            });
            
            // Generate calendar on page load if needed
            if (window.innerWidth > 768) {
                generateCalendar();
            }
        });
        
        // Show calendar on larger screens by default
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                const calendarView = document.getElementById('calendarView');
                const listView = document.getElementById('listView');
                const calendarBtn = document.querySelector('[data-view="calendar"]');
                
                if (calendarBtn && !calendarBtn.classList.contains('active')) {
                    calendarBtn.click();
                }
            }
        });
    </script>
</body>
</html>
<?php
// Free result
mysqli_free_result($result);
?>