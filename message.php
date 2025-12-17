<?php
require_once 'config/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];
$full_name = $_SESSION['full_name'];

// Sample messages data (static for now)
$conversations = [
    [
        'id' => 1,
        'name' => 'Dr. Sarah Jones',
        'type' => 'teacher',
        'last_message' => 'Assignment deadline has been extended to Friday.',
        'time' => '10:30 AM',
        'unread' => 2,
        'avatar' => 'SJ'
    ],
    [
        'id' => 2,
        'name' => 'Professor John Smith',
        'type' => 'teacher',
        'last_message' => 'Great work on the last project!',
        'time' => 'Yesterday',
        'unread' => 0,
        'avatar' => 'JS'
    ],
    [
        'id' => 3,
        'name' => 'Alice Johnson',
        'type' => 'student',
        'last_message' => 'Can you share the notes from yesterday\'s class?',
        'time' => '2 days ago',
        'unread' => 1,
        'avatar' => 'AJ'
    ],
    [
        'id' => 4,
        'name' => 'Bob Williams',
        'type' => 'student',
        'last_message' => 'Group meeting tomorrow at 3 PM in library.',
        'time' => '3 days ago',
        'unread' => 0,
        'avatar' => 'BW'
    ],
    [
        'id' => 5,
        'name' => 'Academic Office',
        'type' => 'admin',
        'last_message' => 'Fee submission reminder for semester 2.',
        'time' => '1 week ago',
        'unread' => 0,
        'avatar' => 'AO'
    ]
];

// Sample messages for selected conversation
$messages = [
    [
        'id' => 1,
        'sender_id' => 2,
        'sender_name' => 'Dr. Sarah Jones',
        'message' => 'Hello, how can I help you today?',
        'time' => '10:15 AM',
        'is_me' => false,
        'avatar' => 'SJ'
    ],
    [
        'id' => 2,
        'sender_id' => $user_id,
        'sender_name' => $full_name,
        'message' => 'Hi Dr. Jones, I have a question about the calculus assignment.',
        'time' => '10:20 AM',
        'is_me' => true,
        'avatar' => substr($full_name, 0, 2)
    ],
    [
        'id' => 3,
        'sender_id' => 2,
        'sender_name' => 'Dr. Sarah Jones',
        'message' => 'Sure, what would you like to know? The deadline is this Friday.',
        'time' => '10:22 AM',
        'is_me' => false,
        'avatar' => 'SJ'
    ],
    [
        'id' => 4,
        'sender_id' => $user_id,
        'sender_name' => $full_name,
        'message' => 'Can we submit it online or do we need to submit a hard copy?',
        'time' => '10:25 AM',
        'is_me' => true,
        'avatar' => substr($full_name, 0, 2)
    ],
    [
        'id' => 5,
        'sender_id' => 2,
        'sender_name' => 'Dr. Sarah Jones',
        'message' => 'You can submit it online through the portal. No need for hard copy.',
        'time' => '10:30 AM',
        'is_me' => false,
        'avatar' => 'SJ'
    ]
];

// Get selected conversation
$selected_conversation = isset($_GET['chat']) ? intval($_GET['chat']) : 1;
$current_chat = array_filter($conversations, function($conv) use ($selected_conversation) {
    return $conv['id'] == $selected_conversation;
});
$current_chat = $current_chat ? array_values($current_chat)[0] : $conversations[0];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Academic Portal</title>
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
            --shadow-hover: 0 8px 25px rgba(0, 0, 0, 0.12);
            --radius: 12px;
            --transition: all 0.3s ease;
        }

        body {
            background-color: #f5f7fa;
            min-height: 100vh;
            color: #333;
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

        .logout-btn {
            padding: 8px 20px;
            background-color: var(--secondary);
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
            background-color: #2980b9;
            transform: translateY(-2px);
        }

        /* Messages Container */
        .messages-container {
            display: flex;
            height: calc(100vh - 130px);
            margin: 20px;
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        /* Sidebar - Conversations List */
        .conversations-sidebar {
            width: 350px;
            border-right: 1px solid #eee;
            display: flex;
            flex-direction: column;
            background: #f8f9fa;
        }

        .sidebar-header {
            padding: 25px;
            border-bottom: 1px solid #eee;
            background: white;
        }

        .sidebar-header h2 {
            color: var(--primary);
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            color: #666;
            font-size: 14px;
        }

        .search-box {
            margin: 20px;
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid #e0e0e0;
            border-radius: 25px;
            font-size: 14px;
            transition: var(--transition);
            background: white;
        }

        .search-box input:focus {
            border-color: var(--secondary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
        }

        .conversations-list {
            flex: 1;
            overflow-y: auto;
            padding: 0 10px;
        }

        .conversation-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 18px 15px;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            margin-bottom: 8px;
            background: white;
            border: 2px solid transparent;
        }

        .conversation-item:hover {
            background: #f0f7ff;
            transform: translateX(5px);
        }

        .conversation-item.active {
            background: #e3f2fd;
            border-color: var(--secondary);
        }

        .conversation-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 16px;
            flex-shrink: 0;
        }

        .conversation-avatar.teacher {
            background: linear-gradient(135deg, #3498db, #2980b9);
        }

        .conversation-avatar.student {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
        }

        .conversation-avatar.admin {
            background: linear-gradient(135deg, #9b59b6, #8e44ad);
        }

        .conversation-info {
            flex: 1;
            min-width: 0;
        }

        .conversation-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 5px;
        }

        .conversation-name {
            font-weight: 600;
            color: var(--primary);
            font-size: 15px;
        }

        .conversation-time {
            color: #999;
            font-size: 12px;
        }

        .conversation-preview {
            color: #666;
            font-size: 13px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .conversation-badge {
            background: var(--danger);
            color: white;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 10px;
            min-width: 20px;
            text-align: center;
        }

        /* Chat Area */
        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: white;
        }

        .chat-header {
            padding: 20px 30px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: white;
        }

        .chat-user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .chat-user-info h3 {
            color: var(--primary);
            font-size: 18px;
            font-weight: 600;
        }

        .chat-user-status {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #666;
            font-size: 13px;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            background: var(--success);
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }

        .chat-actions {
            display: flex;
            gap: 15px;
        }

        .chat-action-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            background: #f8f9fa;
            color: #666;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .chat-action-btn:hover {
            background: var(--secondary);
            color: white;
            transform: scale(1.1);
        }

        /* Messages Area */
        .messages-area {
            flex: 1;
            padding: 25px 30px;
            overflow-y: auto;
            background: #f8f9fa;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .message-date {
            text-align: center;
            margin: 10px 0;
        }

        .date-label {
            background: #e0e0e0;
            color: #666;
            padding: 5px 15px;
            border-radius: 15px;
            font-size: 12px;
            display: inline-block;
        }

        .message {
            display: flex;
            gap: 12px;
            max-width: 70%;
        }

        .message.received {
            align-self: flex-start;
        }

        .message.sent {
            align-self: flex-end;
            flex-direction: row-reverse;
        }

        .message-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
            flex-shrink: 0;
            align-self: flex-end;
            margin-bottom: 5px;
        }

        .message.received .message-avatar {
            background: linear-gradient(135deg, #3498db, #2980b9);
        }

        .message.sent .message-avatar {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
        }

        .message-content {
            background: white;
            padding: 15px;
            border-radius: 18px;
            box-shadow: var(--shadow);
            position: relative;
        }

        .message.received .message-content {
            border-bottom-left-radius: 5px;
            background: white;
        }

        .message.sent .message-content {
            border-bottom-right-radius: 5px;
            background: var(--secondary);
            color: white;
        }

        .message-text {
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 5px;
        }

        .message-time {
            font-size: 11px;
            color: #999;
            text-align: right;
        }

        .message.sent .message-time {
            color: rgba(255, 255, 255, 0.8);
        }

        /* Message Input */
        .message-input-area {
            padding: 20px 30px;
            border-top: 1px solid #eee;
            background: white;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .input-actions {
            display: flex;
            gap: 10px;
        }

        .input-action-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            background: #f8f9fa;
            color: #666;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .input-action-btn:hover {
            background: var(--secondary);
            color: white;
        }

        .message-input {
            flex: 1;
            padding: 12px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 25px;
            font-size: 14px;
            transition: var(--transition);
            resize: none;
            max-height: 120px;
            min-height: 45px;
        }

        .message-input:focus {
            border-color: var(--secondary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .send-btn {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            border: none;
            background: var(--secondary);
            color: white;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .send-btn:hover {
            background: #2980b9;
            transform: scale(1.1);
        }

        .send-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        /* No Conversation Selected */
        .no-conversation {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px;
            text-align: center;
            background: white;
        }

        .no-conversation i {
            font-size: 80px;
            color: #ddd;
            margin-bottom: 20px;
        }

        .no-conversation h3 {
            color: var(--primary);
            font-size: 24px;
            margin-bottom: 10px;
        }

        .no-conversation p {
            color: #666;
            max-width: 400px;
            margin-bottom: 30px;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .messages-container {
                height: calc(100vh - 140px);
            }
            
            .conversations-sidebar {
                width: 320px;
            }
        }

        @media (max-width: 992px) {
            .messages-container {
                flex-direction: column;
                height: calc(100vh - 120px);
                margin: 15px;
            }
            
            .conversations-sidebar {
                width: 100%;
                height: 300px;
                border-right: none;
                border-bottom: 1px solid #eee;
            }
            
            .chat-area {
                height: calc(100% - 300px);
            }
            
            .conversations-list {
                height: 200px;
            }
        }

        @media (max-width: 768px) {
            .navbar {
                padding: 0 15px;
                height: 60px;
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
            
            .messages-container {
                margin: 10px;
                height: calc(100vh - 100px);
            }
            
            .sidebar-header {
                padding: 20px;
            }
            
            .sidebar-header h2 {
                font-size: 20px;
            }
            
            .chat-header {
                padding: 15px 20px;
            }
            
            .chat-user-info h3 {
                font-size: 16px;
            }
            
            .messages-area {
                padding: 20px;
            }
            
            .message {
                max-width: 85%;
            }
            
            .message-input-area {
                padding: 15px 20px;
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
            
            .messages-container {
                height: calc(100vh - 160px);
                margin: 8px;
            }
            
            .conversations-sidebar {
                height: 250px;
            }
            
            .conversation-item {
                padding: 15px;
            }
            
            .conversation-avatar {
                width: 42px;
                height: 42px;
            }
            
            .conversation-name {
                font-size: 14px;
            }
            
            .conversation-preview {
                font-size: 12px;
            }
            
            .chat-header {
                padding: 12px 15px;
            }
            
            .chat-user-info h3 {
                font-size: 15px;
            }
            
            .chat-action-btn {
                width: 35px;
                height: 35px;
            }
            
            .messages-area {
                padding: 15px;
                gap: 15px;
            }
            
            .message {
                max-width: 90%;
            }
            
            .message-avatar {
                width: 32px;
                height: 32px;
                font-size: 12px;
            }
            
            .message-content {
                padding: 12px;
            }
            
            .message-text {
                font-size: 13px;
            }
            
            .input-action-btn, .send-btn {
                width: 40px;
                height: 40px;
            }
            
            .message-input {
                padding: 10px 15px;
                font-size: 13px;
            }
        }

        @media (max-width: 480px) {
            .conversations-sidebar {
                height: 220px;
            }
            
            .sidebar-header {
                padding: 15px;
            }
            
            .sidebar-header h2 {
                font-size: 18px;
            }
            
            .search-box {
                margin: 15px;
            }
            
            .conversations-list {
                padding: 0 8px;
            }
            
            .conversation-item {
                gap: 10px;
                padding: 12px;
            }
            
            .message {
                max-width: 95%;
            }
            
            .message-input-area {
                padding: 12px 15px;
                gap: 10px;
            }
            
            .input-actions {
                display: none;
            }
            
            .logout-btn {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 360px) {
            .user-profile {
                flex-direction: column;
                text-align: center;
                gap: 8px;
                padding: 10px;
            }
            
            .conversations-sidebar {
                height: 200px;
            }
            
            .conversation-info {
                min-width: 150px;
            }
            
            .message.received, .message.sent {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
            
            .message.sent {
                align-items: flex-end;
            }
            
            .message-avatar {
                align-self: flex-start;
            }
            
            .message.sent .message-avatar {
                align-self: flex-end;
            }
        }

        /* Scrollbar Styling */
        .conversations-list::-webkit-scrollbar,
        .messages-area::-webkit-scrollbar {
            width: 6px;
        }

        .conversations-list::-webkit-scrollbar-track,
        .messages-area::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .conversations-list::-webkit-scrollbar-thumb,
        .messages-area::-webkit-scrollbar-thumb {
            background: #ccc;
            border-radius: 10px;
        }

        .conversations-list::-webkit-scrollbar-thumb:hover,
        .messages-area::-webkit-scrollbar-thumb:hover {
            background: #aaa;
        }

        /* Animation for new messages */
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message {
            animation: slideIn 0.3s ease;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="logo">
            <i class="fas fa-graduation-cap"></i>
            <h1>Academic Portal - Messages</h1>
        </div>
        
        <div class="user-info">
            <div class="user-profile">
                <div class="avatar">
                    <?php echo strtoupper(substr($full_name, 0, 1)); ?>
                </div>
                <div class="user-details">
                    <h3><?php echo htmlspecialchars($full_name); ?></h3>
                    <p><?php echo ucfirst($user_type); ?></p>
                </div>
            </div>
            <a href="dashboard.php" class="logout-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </nav>

    <!-- Messages Container -->
    <div class="messages-container">
        <!-- Conversations Sidebar -->
        <div class="conversations-sidebar">
            <div class="sidebar-header">
                <h2>Messages</h2>
                <p>Chat with teachers and students</p>
            </div>
            
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchConversations" placeholder="Search conversations...">
            </div>
            
            <div class="conversations-list" id="conversationsList">
                <?php foreach ($conversations as $conversation): ?>
                <div class="conversation-item <?php echo $conversation['id'] == $selected_conversation ? 'active' : ''; ?>" 
                     data-id="<?php echo $conversation['id']; ?>">
                    <div class="conversation-avatar <?php echo $conversation['type']; ?>">
                        <?php echo $conversation['avatar']; ?>
                    </div>
                    <div class="conversation-info">
                        <div class="conversation-header">
                            <div class="conversation-name"><?php echo htmlspecialchars($conversation['name']); ?></div>
                            <div class="conversation-time"><?php echo $conversation['time']; ?></div>
                        </div>
                        <div class="conversation-preview"><?php echo htmlspecialchars($conversation['last_message']); ?></div>
                    </div>
                    <?php if ($conversation['unread'] > 0): ?>
                    <div class="conversation-badge"><?php echo $conversation['unread']; ?></div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Chat Area -->
        <div class="chat-area">
            <div class="chat-header">
                <div class="chat-user-info">
                    <div class="conversation-avatar <?php echo $current_chat['type']; ?>">
                        <?php echo $current_chat['avatar']; ?>
                    </div>
                    <div>
                        <h3><?php echo htmlspecialchars($current_chat['name']); ?></h3>
                        <div class="chat-user-status">
                            <span class="status-dot"></span>
                            <span>Online</span>
                        </div>
                    </div>
                </div>
                <div class="chat-actions">
                    <button class="chat-action-btn" title="Voice Call">
                        <i class="fas fa-phone"></i>
                    </button>
                    <button class="chat-action-btn" title="Video Call">
                        <i class="fas fa-video"></i>
                    </button>
                    <button class="chat-action-btn" title="More Options">
                        <i class="fas fa-ellipsis-v"></i>
                    </button>
                </div>
            </div>

            <div class="messages-area" id="messagesArea">
                <div class="message-date">
                    <span class="date-label">Today</span>
                </div>
                
                <?php foreach ($messages as $message): ?>
                <div class="message <?php echo $message['is_me'] ? 'sent' : 'received'; ?>">
                    <?php if (!$message['is_me']): ?>
                    <div class="message-avatar">
                        <?php echo $message['avatar']; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="message-content">
                        <?php if (!$message['is_me']): ?>
                        <div style="font-size: 12px; color: #666; margin-bottom: 5px; font-weight: 600;">
                            <?php echo htmlspecialchars($message['sender_name']); ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="message-text">
                            <?php echo htmlspecialchars($message['message']); ?>
                        </div>
                        <div class="message-time">
                            <?php echo $message['time']; ?>
                        </div>
                    </div>
                    
                    <?php if ($message['is_me']): ?>
                    <div class="message-avatar">
                        <?php echo $message['avatar']; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="message-input-area">
                <div class="input-actions">
                    <button class="input-action-btn" title="Attach File">
                        <i class="fas fa-paperclip"></i>
                    </button>
                    <button class="input-action-btn" title="Add Emoji">
                        <i class="far fa-smile"></i>
                    </button>
                    <button class="input-action-btn" title="Record Audio">
                        <i class="fas fa-microphone"></i>
                    </button>
                </div>
                
                <textarea class="message-input" id="messageInput" placeholder="Type your message here..." rows="1"></textarea>
                
                <button class="send-btn" id="sendBtn" title="Send Message">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Select conversation
            const conversationItems = document.querySelectorAll('.conversation-item');
            conversationItems.forEach(item => {
                item.addEventListener('click', function() {
                    const conversationId = this.getAttribute('data-id');
                    window.location.href = `messages.php?chat=${conversationId}`;
                });
            });

            // Search conversations
            const searchInput = document.getElementById('searchConversations');
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                conversationItems.forEach(item => {
                    const name = item.querySelector('.conversation-name').textContent.toLowerCase();
                    const preview = item.querySelector('.conversation-preview').textContent.toLowerCase();
                    
                    if (name.includes(searchTerm) || preview.includes(searchTerm)) {
                        item.style.display = 'flex';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });

            // Auto-resize textarea
            const messageInput = document.getElementById('messageInput');
            messageInput.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = Math.min(this.scrollHeight, 120) + 'px';
            });

            // Send message
            const sendBtn = document.getElementById('sendBtn');
            const messagesArea = document.getElementById('messagesArea');
            
            sendBtn.addEventListener('click', sendMessage);
            messageInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendMessage();
                }
            });

            function sendMessage() {
                const message = messageInput.value.trim();
                if (!message) return;

                // Create message element
                const messageDiv = document.createElement('div');
                messageDiv.className = 'message sent';
                messageDiv.innerHTML = `
                    <div class="message-content">
                        <div class="message-text">${escapeHtml(message)}</div>
                        <div class="message-time">Just now</div>
                    </div>
                    <div class="message-avatar"><?php echo strtoupper(substr($full_name, 0, 2)); ?></div>
                `;

                // Add to messages area
                messagesArea.appendChild(messageDiv);
                messagesArea.scrollTop = messagesArea.scrollHeight;

                // Clear input
                messageInput.value = '';
                messageInput.style.height = 'auto';
                sendBtn.disabled = true;

                // Simulate reply after 1 second
                setTimeout(() => {
                    const replyDiv = document.createElement('div');
                    replyDiv.className = 'message received';
                    const avatar = '<?php echo $current_chat["avatar"]; ?>';
                    const name = '<?php echo addslashes($current_chat["name"]); ?>';
                    
                    replyDiv.innerHTML = `
                        <div class="message-avatar">${avatar}</div>
                        <div class="message-content">
                            <div style="font-size: 12px; color: #666; margin-bottom: 5px; font-weight: 600;">
                                ${name}
                            </div>
                            <div class="message-text">Thanks for your message! I'll get back to you soon.</div>
                            <div class="message-time">Just now</div>
                        </div>
                    `;
                    
                    messagesArea.appendChild(replyDiv);
                    messagesArea.scrollTop = messagesArea.scrollHeight;
                }, 1000);
            }

            // Enable/disable send button based on input
            messageInput.addEventListener('input', function() {
                sendBtn.disabled = this.value.trim() === '';
            });

            // Auto-scroll to bottom
            messagesArea.scrollTop = messagesArea.scrollHeight;

            // Escape HTML to prevent XSS
            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            // Mark conversation as read when viewed
            const activeConversation = document.querySelector('.conversation-item.active');
            if (activeConversation) {
                const badge = activeConversation.querySelector('.conversation-badge');
                if (badge) {
                    setTimeout(() => {
                        badge.style.opacity = '0';
                        setTimeout(() => badge.remove(), 300);
                    }, 1000);
                }
            }

            // Simulate typing indicator
            let isTyping = false;
            messageInput.addEventListener('focus', function() {
                if (!isTyping && this.value === '') {
                    isTyping = true;
                    // In a real app, you would send a typing indicator to the server
                }
            });

            messageInput.addEventListener('blur', function() {
                if (isTyping) {
                    isTyping = false;
                    // In a real app, you would send a stopped typing indicator
                }
            });
        });
    </script>
</body>
</html>