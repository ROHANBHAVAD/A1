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
    $event_date = mysqli_real_escape_string($conn, $_POST['event_date']);
    $event_time = mysqli_real_escape_string($conn, $_POST['event_time']);
    $venue = mysqli_real_escape_string($conn, $_POST['venue']);
    $user_id = $_SESSION['user_id'];
    
    if (empty($title) || empty($description) || empty($event_date)) {
        $error = "Please fill in all required fields";
    } else {
        $sql = "INSERT INTO events (title, description, event_date, event_time, venue, organizer) 
                VALUES ('$title', '$description', '$event_date', '$event_time', '$venue', '$user_id')";
        
        if (mysqli_query($conn, $sql)) {
            $success = "Event scheduled successfully!";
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
    <title>Add Event - Academic Portal</title>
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
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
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
            background-color: var(--warning);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .submit-btn:hover {
            background-color: #d68910;
        }

        .upcoming-events {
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

        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .event-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            transition: transform 0.3s;
        }

        .event-card:hover {
            transform: translateY(-5px);
        }

        .event-card.past {
            background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);
        }

        .event-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .event-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .event-date {
            background-color: rgba(255, 255, 255, 0.2);
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 14px;
            text-align: center;
        }

        .event-venue {
            font-size: 14px;
            opacity: 0.9;
            margin-top: 10px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .form-container {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .form-group.full-width {
                grid-column: 1;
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
            
            .container {
                padding: 0 15px;
                margin: 20px auto;
            }
            
            .page-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .form-container, .upcoming-events {
                padding: 20px;
            }
            
            .events-grid {
                grid-template-columns: 1fr;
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
            
            .event-card {
                padding: 15px;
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
            <a href="add_assignment.php"><i class="fas fa-tasks"></i> Add Assignment</a>
            <a href="add_event.php" style="background-color: rgba(52, 152, 219, 0.1);"><i class="fas fa-calendar-plus"></i> Add Event</a>
        </div>
    </nav>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-calendar-plus"></i> Schedule New Event</h1>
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

        <!-- Event Form -->
        <form method="POST" action="">
            <div class="form-container">
                <div class="form-group">
                    <label for="title">Event Title *</label>
                    <input type="text" id="title" name="title" class="form-control" 
                           placeholder="e.g., Annual Tech Fest, Guest Lecture" required>
                </div>
                
                <div class="form-group">
                    <label for="event_date">Event Date *</label>
                    <input type="date" id="event_date" name="event_date" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="event_time">Event Time</label>
                    <input type="time" id="event_time" name="event_time" class="form-control">
                </div>
                
                <div class="form-group">
                    <label for="venue">Venue</label>
                    <input type="text" id="venue" name="venue" class="form-control" 
                           placeholder="e.g., Main Auditorium, Room 301">
                </div>
                
                <div class="form-group full-width">
                    <label for="description">Event Description *</label>
                    <textarea id="description" name="description" class="form-control" 
                              placeholder="Provide details about the event, agenda, speakers, etc." 
                              required></textarea>
                </div>
                
                <button type="submit" class="submit-btn">
                    <i class="fas fa-calendar-check"></i> Schedule Event
                </button>
            </div>
        </form>

        <!-- Upcoming Events -->
        <div class="upcoming-events">
            <h2 class="section-title"><i class="fas fa-calendar-alt"></i> Upcoming Events</h2>
            
            <?php
            $user_id = $_SESSION['user_id'];
            $today = date('Y-m-d');
            
            $sql = "SELECT * FROM events 
                    WHERE organizer = '$user_id' 
                    ORDER BY event_date ASC 
                    LIMIT 6";
            $result = mysqli_query($conn, $sql);
            
            if (mysqli_num_rows($result) > 0): ?>
                <div class="events-grid">
                    <?php while ($event = mysqli_fetch_assoc($result)): 
                        $is_past = strtotime($event['event_date']) < strtotime($today);
                    ?>
                    <div class="event-card <?php echo $is_past ? 'past' : ''; ?>">
                        <div class="event-header">
                            <div>
                                <div class="event-title"><?php echo htmlspecialchars($event['title']); ?></div>
                                <?php if ($event['event_time']): ?>
                                    <div><i class="far fa-clock"></i> <?php echo date('h:i A', strtotime($event['event_time'])); ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="event-date">
                                <?php echo date('M d', strtotime($event['event_date'])); ?>
                            </div>
                        </div>
                        <p><?php echo htmlspecialchars(substr($event['description'], 0, 100)); ?>...</p>
                        <?php if ($event['venue']): ?>
                            <div class="event-venue">
                                <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['venue']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #666; padding: 20px;">
                    <i class="fas fa-calendar-times"></i> No events scheduled yet.
                </p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Set minimum date to today
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('event_date').min = today;
            
            // Form validation
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                const title = document.getElementById('title').value.trim();
                const description = document.getElementById('description').value.trim();
                const eventDate = document.getElementById('event_date').value;
                
                if (!title || !description || !eventDate) {
                    e.preventDefault();
                    alert('Please fill in all required fields');
                    return false;
                }
                
                // Show loading state
                const button = this.querySelector('button[type="submit"]');
                const originalText = button.innerHTML;
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Scheduling...';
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