<?php
require_once '../config/db.php';

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'student') {
    header('Location: ../index.php');
    exit();
}

$student_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$error = '';
$success = '';

// Get assignment ID from URL
$assignment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch assignment details
$assignment = null;
if ($assignment_id > 0) {
    $sql = "SELECT a.*, u.full_name as teacher_name 
            FROM assignments a 
            LEFT JOIN users u ON a.posted_by = u.id 
            WHERE a.id = '$assignment_id'";
    $result = mysqli_query($conn, $sql);
    $assignment = mysqli_fetch_assoc($result);
    
    if (!$assignment) {
        $error = "Assignment not found!";
    }
    
    // Check if already submitted
    $check_sql = "SELECT * FROM assignment_submissions 
                  WHERE assignment_id = '$assignment_id' 
                  AND student_id = '$student_id'";
    $check_result = mysqli_query($conn, $check_sql);
    $existing_submission = mysqli_fetch_assoc($check_result);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_assignment'])) {
    $submission_text = mysqli_real_escape_string($conn, $_POST['submission_text']);
    $assignment_id = intval($_POST['assignment_id']);
    
    // File upload handling
    $file_path = '';
    $file_name = '';
    $file_size = 0;
    $file_type = '';
    
    if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] == 0) {
        $file = $_FILES['submission_file'];
        
        // File validation
        $allowed_types = [
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'text/plain' => 'txt',
            'application/zip' => 'zip',
            'application/x-zip-compressed' => 'zip',
            'application/x-rar-compressed' => 'rar'
        ];
        
        $max_size = 10 * 1024 * 1024; // 10MB
        
        $file_type = $file['type'];
        $file_size = $file['size'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        // Check file type
        if (!array_key_exists($file_type, $allowed_types) && !in_array($file_ext, ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'txt', 'zip', 'rar'])) {
            $error = "Invalid file type. Allowed: PDF, DOC, DOCX, JPG, PNG, TXT, ZIP, RAR";
        }
        // Check file size
        elseif ($file_size > $max_size) {
            $error = "File too large. Maximum size: 10MB";
        }
        else {
            // Generate unique filename
            $file_name = preg_replace("/[^a-zA-Z0-9.]/", "_", $file['name']);
            $unique_name = time() . '_' . $student_id . '_' . $file_name;
            $upload_dir = '../submissions/assignments/';
            
            // Create directory if not exists
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_path = $upload_dir . $unique_name;
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $file_path)) {
                $file_path = 'assignments/' . $unique_name; // Store relative path
            } else {
                $error = "Failed to upload file. Please try again.";
            }
        }
    }
    
    // Check if both text and file are empty
    if (empty($submission_text) && empty($file_path)) {
        $error = "Please provide either submission text or upload a file.";
    }
    
    // Insert submission into database
    if (empty($error)) {
        // Check if already submitted (update if exists)
        if ($existing_submission) {
            // Delete old file if exists
            if (!empty($existing_submission['file_path']) && file_exists('../submissions/' . $existing_submission['file_path'])) {
                unlink('../submissions/' . $existing_submission['file_path']);
            }
            
            $sql = "UPDATE assignment_submissions 
                    SET submission_text = '$submission_text',
                        file_path = " . (!empty($file_path) ? "'$file_path'" : "file_path") . ",
                        file_name = " . (!empty($file_name) ? "'$file_name'" : "file_name") . ",
                        file_size = " . ($file_size > 0 ? "'$file_size'" : "file_size") . ",
                        file_type = " . (!empty($file_type) ? "'$file_type'" : "file_type") . ",
                        submitted_at = NOW(),
                        status = 'submitted'
                    WHERE assignment_id = '$assignment_id' 
                    AND student_id = '$student_id'";
        } else {
            $sql = "INSERT INTO assignment_submissions 
                    (assignment_id, student_id, submission_text, file_path, file_name, file_size, file_type, status) 
                    VALUES ('$assignment_id', '$student_id', '$submission_text', 
                            " . (!empty($file_path) ? "'$file_path'" : "NULL") . ", 
                            " . (!empty($file_name) ? "'$file_name'" : "NULL") . ", 
                            " . ($file_size > 0 ? "'$file_size'" : "NULL") . ", 
                            " . (!empty($file_type) ? "'$file_type'" : "NULL") . ", 
                            'submitted')";
        }
        
        if (mysqli_query($conn, $sql)) {
            $success = "Assignment submitted successfully!";
            // Refresh existing submission data
            $check_result = mysqli_query($conn, $check_sql);
            $existing_submission = mysqli_fetch_assoc($check_result);
        } else {
            $error = "Submission failed: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Assignment - Academic Portal</title>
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
            --shadow-hover: 0 10px 25px rgba(0, 0, 0, 0.12);
            --radius: 12px;
            --transition: all 0.3s ease;
        }

        body {
            background-color: #f5f7fa;
            min-height: 100vh;
        }

        /* Navigation Bar */
        .navbar {
            background: white;
            padding: 15px 30px;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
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

        .nav-links {
            display: flex;
            gap: 20px;
        }

        .nav-links a {
            color: var(--primary);
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 6px;
            transition: var(--transition);
            font-weight: 500;
        }

        .nav-links a:hover {
            background-color: rgba(52, 152, 219, 0.1);
            color: var(--secondary);
        }

        .nav-links a.active {
            background-color: rgba(52, 152, 219, 0.15);
            color: var(--secondary);
        }

        /* Main Container */
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .page-header h1 {
            color: var(--primary);
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            background-color: var(--secondary);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: var(--transition);
            font-size: 14px;
        }

        .btn:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .btn-back {
            background-color: #95a5a6;
        }

        .btn-back:hover {
            background-color: #7f8c8d;
        }

        .btn-success {
            background-color: var(--success);
        }

        .btn-success:hover {
            background-color: #27ae60;
        }

        /* Assignment Details Card */
        .assignment-card {
            background: white;
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
            border-left: 6px solid var(--secondary);
        }

        .assignment-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .assignment-title {
            font-size: 24px;
            color: var(--primary);
            font-weight: 700;
        }

        .deadline-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .deadline-badge.active {
            background-color: rgba(243, 156, 18, 0.1);
            color: var(--warning);
        }

        .deadline-badge.expired {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--danger);
        }

        .assignment-meta {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #666;
        }

        .meta-item i {
            color: var(--secondary);
            font-size: 18px;
        }

        .assignment-description {
            color: #444;
            line-height: 1.7;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-top: 20px;
        }

        /* Submission Form */
        .submission-container {
            background: white;
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
        }

        .form-section {
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 20px;
            color: var(--primary);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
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

        .form-group label.required::after {
            content: ' *';
            color: var(--danger);
        }

        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: var(--transition);
            resize: vertical;
            min-height: 120px;
        }

        .form-control:focus {
            border-color: var(--secondary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        /* File Upload */
        .file-upload-area {
            border: 3px dashed #ddd;
            border-radius: 12px;
            padding: 40px 20px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background: #fafafa;
            position: relative;
            overflow: hidden;
        }

        .file-upload-area:hover {
            border-color: var(--secondary);
            background: #f0f7ff;
        }

        .file-upload-area.dragover {
            border-color: var(--success);
            background: rgba(46, 204, 113, 0.05);
        }

        .upload-icon {
            font-size: 48px;
            color: #ccc;
            margin-bottom: 15px;
            transition: var(--transition);
        }

        .file-upload-area:hover .upload-icon {
            color: var(--secondary);
        }

        .file-upload-text h4 {
            color: var(--primary);
            margin-bottom: 8px;
            font-size: 18px;
        }

        .file-upload-text p {
            color: #666;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .file-input {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            opacity: 0;
            cursor: pointer;
        }

        .file-list {
            margin-top: 20px;
            display: none;
        }

        .file-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 10px;
            border: 1px solid #e0e0e0;
        }

        .file-icon {
            width: 40px;
            height: 40px;
            background: var(--secondary);
            color: white;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .file-info {
            flex: 1;
        }

        .file-name {
            font-weight: 500;
            color: var(--primary);
            margin-bottom: 5px;
            word-break: break-all;
        }

        .file-size {
            color: #666;
            font-size: 12px;
        }

        .file-remove {
            color: var(--danger);
            background: none;
            border: none;
            font-size: 18px;
            cursor: pointer;
            padding: 5px;
            border-radius: 4px;
            transition: var(--transition);
        }

        .file-remove:hover {
            background: rgba(231, 76, 60, 0.1);
        }

        /* Previous Submission */
        .previous-submission {
            background: #e8f4fd;
            border-radius: var(--radius);
            padding: 25px;
            margin-top: 30px;
            border-left: 6px solid var(--secondary);
        }

        .submission-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .submission-header h3 {
            color: var(--primary);
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .submission-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-submitted {
            background: rgba(52, 152, 219, 0.1);
            color: var(--secondary);
        }

        .status-graded {
            background: rgba(46, 204, 113, 0.1);
            color: var(--success);
        }

        .submission-content {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .submission-file {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: white;
            border-radius: 8px;
            text-decoration: none;
            color: var(--primary);
            border: 1px solid #e0e0e0;
            transition: var(--transition);
        }

        .submission-file:hover {
            border-color: var(--secondary);
            background: #f8f9fa;
            transform: translateY(-2px);
        }

        /* Messages */
        .message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 500;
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
                gap: 10px;
            }
            
            .container {
                padding: 0 15px;
                margin: 20px auto;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .assignment-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .assignment-card, .submission-container {
                padding: 20px;
            }
            
            .assignment-title {
                font-size: 22px;
            }
            
            .section-title {
                font-size: 18px;
            }
        }

        @media (max-width: 576px) {
            .assignment-meta {
                flex-direction: column;
                gap: 15px;
            }
            
            .meta-item {
                font-size: 14px;
            }
            
            .form-control {
                padding: 12px 14px;
                font-size: 14px;
            }
            
            .btn {
                padding: 8px 16px;
                font-size: 13px;
            }
            
            .file-upload-area {
                padding: 30px 15px;
            }
            
            .upload-icon {
                font-size: 36px;
            }
            
            .file-upload-text h4 {
                font-size: 16px;
            }
            
            .file-upload-text p {
                font-size: 13px;
            }
        }

        @media (max-width: 480px) {
            .logo h1 {
                font-size: 18px;
            }
            
            .page-header h1 {
                font-size: 24px;
            }
            
            .assignment-title {
                font-size: 20px;
            }
            
            .deadline-badge {
                padding: 6px 12px;
                font-size: 12px;
            }
            
            .file-item {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="logo">
            <i class="fas fa-graduation-cap"></i>
            <h1>Academic Portal - Submit Assignment</h1>
        </div>
        <div class="nav-links">
            <a href="../dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="view_assignments.php"><i class="fas fa-tasks"></i> Assignments</a>
            <a href="view_notices.php"><i class="fas fa-bullhorn"></i> Notices</a>
            <a href="submit_assignment.php?id=<?php echo $assignment_id; ?>" class="active"><i class="fas fa-paper-plane"></i> Submit</a>
        </div>
    </nav>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-paper-plane"></i> Submit Assignment</h1>
            <div>
                <a href="view_assignments.php" class="btn btn-back">
                    <i class="fas fa-arrow-left"></i> Back to Assignments
                </a>
            </div>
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

        <?php if ($assignment): ?>
            <!-- Assignment Details -->
            <div class="assignment-card">
                <div class="assignment-header">
                    <div>
                        <div class="assignment-title"><?php echo htmlspecialchars($assignment['title']); ?></div>
                        <div class="assignment-meta">
                            <div class="meta-item">
                                <i class="fas fa-book"></i>
                                <span>Subject: <?php echo htmlspecialchars($assignment['subject']); ?></span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-user-tie"></i>
                                <span>Teacher: <?php echo htmlspecialchars($assignment['teacher_name']); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <?php
                    $deadline = new DateTime($assignment['deadline']);
                    $today = new DateTime();
                    $days_left = $today->diff($deadline)->days;
                    $is_past_due = $deadline < $today;
                    ?>
                    <div class="deadline-badge <?php echo $is_past_due ? 'expired' : 'active'; ?>">
                        <i class="fas fa-clock"></i>
                        <span>
                            Deadline: <?php echo date('M d, Y', strtotime($assignment['deadline'])); ?>
                            <?php if (!$is_past_due): ?>
                                (<?php echo $days_left; ?> days left)
                            <?php else: ?>
                                (Past Due)
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
                
                <div class="assignment-description">
                    <?php echo nl2br(htmlspecialchars($assignment['description'])); ?>
                </div>
            </div>

            <!-- Submission Form -->
            <div class="submission-container">
                <form method="POST" action="" enctype="multipart/form-data" id="submissionForm">
                    <input type="hidden" name="assignment_id" value="<?php echo $assignment_id; ?>">
                    
                    <!-- Text Submission -->
                    <div class="form-section">
                        <h2 class="section-title"><i class="fas fa-edit"></i> Written Submission</h2>
                        <div class="form-group">
                            <label for="submission_text">Your Submission (Optional)</label>
                            <textarea id="submission_text" name="submission_text" class="form-control" 
                                      placeholder="Write your submission here... You can paste code, write answers, or provide explanations."><?php echo isset($_POST['submission_text']) ? htmlspecialchars($_POST['submission_text']) : (isset($existing_submission['submission_text']) ? htmlspecialchars($existing_submission['submission_text']) : ''); ?></textarea>
                        </div>
                    </div>

                    <!-- File Upload -->
                    <div class="form-section">
                        <h2 class="section-title"><i class="fas fa-file-upload"></i> File Upload</h2>
                        <div class="form-group">
                            <label>Upload Assignment File (Optional)</label>
                            <div class="file-upload-area" id="fileUploadArea">
                                <div class="upload-icon">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <div class="file-upload-text">
                                    <h4>Click to upload or drag and drop</h4>
                                    <p>PDF, DOC, DOCX, JPG, PNG, TXT, ZIP, RAR (Max: 10MB)</p>
                                    <button type="button" class="btn">
                                        <i class="fas fa-folder-open"></i> Browse Files
                                    </button>
                                </div>
                                <input type="file" name="submission_file" id="submission_file" class="file-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.txt,.zip,.rar">
                            </div>
                            <div class="file-list" id="fileList"></div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" name="submit_assignment" class="btn btn-success" style="width: 100%; padding: 16px; font-size: 16px;">
                        <i class="fas fa-paper-plane"></i> 
                        <?php echo $existing_submission ? 'Update Submission' : 'Submit Assignment'; ?>
                    </button>
                </form>

                <!-- Previous Submission (if exists) -->
                <?php if ($existing_submission): ?>
                <div class="previous-submission">
                    <div class="submission-header">
                        <h3><i class="fas fa-history"></i> Previous Submission</h3>
                        <div class="submission-status status-submitted">
                            Submitted on <?php echo date('M d, Y h:i A', strtotime($existing_submission['submitted_at'])); ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($existing_submission['submission_text'])): ?>
                    <div class="submission-content">
                        <p><strong>Your Text Submission:</strong></p>
                        <p><?php echo nl2br(htmlspecialchars($existing_submission['submission_text'])); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($existing_submission['file_path'])): 
                        $file_ext = pathinfo($existing_submission['file_name'], PATHINFO_EXTENSION);
                        $file_icon = getFileIcon($file_ext);
                    ?>
                    <a href="../download_submission.php?id=<?php echo $existing_submission['id']; ?>" class="submission-file" target="_blank">
                        <div class="file-icon">
                            <i class="<?php echo $file_icon; ?>"></i>
                        </div>
                        <div class="file-info">
                            <div class="file-name"><?php echo htmlspecialchars($existing_submission['file_name']); ?></div>
                            <div class="file-size"><?php echo formatFileSize($existing_submission['file_size']); ?> • <?php echo strtoupper($file_ext); ?></div>
                        </div>
                        <div>
                            <i class="fas fa-download"></i>
                        </div>
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($existing_submission['grade']): ?>
                    <div class="submission-content" style="background: #e8f6ef; margin-top: 15px;">
                        <p><strong>Grade: <?php echo $existing_submission['grade']; ?>/100</strong></p>
                        <?php if (!empty($existing_submission['feedback'])): ?>
                        <p><strong>Teacher Feedback:</strong></p>
                        <p><?php echo nl2br(htmlspecialchars($existing_submission['feedback'])); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- No Assignment Selected -->
            <div style="text-align: center; padding: 50px 20px; background: white; border-radius: var(--radius); box-shadow: var(--shadow);">
                <i class="fas fa-exclamation-circle" style="font-size: 60px; color: #ddd; margin-bottom: 20px;"></i>
                <h2 style="color: var(--primary); margin-bottom: 10px;">No Assignment Selected</h2>
                <p style="color: #666; margin-bottom: 30px;">Please select an assignment to submit from the assignments page.</p>
                <a href="view_assignments.php" class="btn">
                    <i class="fas fa-tasks"></i> View Assignments
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // File upload drag and drop
            const fileUploadArea = document.getElementById('fileUploadArea');
            const fileInput = document.getElementById('submission_file');
            const fileList = document.getElementById('fileList');
            
            fileUploadArea.addEventListener('click', () => fileInput.click());
            
            fileInput.addEventListener('change', handleFileSelect);
            
            // Drag and drop events
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, preventDefaults, false);
            });
            
            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            ['dragenter', 'dragover'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, highlight, false);
            });
            
            ['dragleave', 'drop'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, unhighlight, false);
            });
            
            function highlight() {
                fileUploadArea.classList.add('dragover');
            }
            
            function unhighlight() {
                fileUploadArea.classList.remove('dragover');
            }
            
            fileUploadArea.addEventListener('drop', handleDrop, false);
            
            function handleDrop(e) {
                const dt = e.dataTransfer;
                const files = dt.files;
                fileInput.files = files;
                handleFileSelect();
            }
            
            function handleFileSelect() {
                const files = fileInput.files;
                if (files.length > 0) {
                    const file = files[0];
                    displayFile(file);
                    
                    // Validate file size
                    const maxSize = 10 * 1024 * 1024; // 10MB
                    if (file.size > maxSize) {
                        alert('File too large! Maximum size is 10MB.');
                        clearFile();
                        return;
                    }
                    
                    // Validate file type
                    const allowedExtensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'txt', 'zip', 'rar'];
                    const fileExt = file.name.split('.').pop().toLowerCase();
                    if (!allowedExtensions.includes(fileExt)) {
                        alert('Invalid file type! Allowed: PDF, DOC, DOCX, JPG, PNG, TXT, ZIP, RAR');
                        clearFile();
                        return;
                    }
                }
            }
            
            function displayFile(file) {
                const fileSize = formatFileSizeJS(file.size);
                const fileExt = file.name.split('.').pop().toLowerCase();
                const fileIcon = getFileIconJS(fileExt);
                
                fileList.innerHTML = `
                    <div class="file-item">
                        <div class="file-icon">
                            <i class="${fileIcon}"></i>
                        </div>
                        <div class="file-info">
                            <div class="file-name">${file.name}</div>
                            <div class="file-size">${fileSize} • ${fileExt.toUpperCase()}</div>
                        </div>
                        <button type="button" class="file-remove" onclick="clearFile()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
                fileList.style.display = 'block';
            }
            
            window.clearFile = function() {
                fileInput.value = '';
                fileList.innerHTML = '';
                fileList.style.display = 'none';
            };
            
            // Form validation
            const form = document.getElementById('submissionForm');
            form.addEventListener('submit', function(e) {
                const textArea = document.getElementById('submission_text');
                const file = fileInput.files[0];
                
                // Check if both text and file are empty
                if (!textArea.value.trim() && !file) {
                    e.preventDefault();
                    alert('Please provide either submission text or upload a file.');
                    return false;
                }
                
                // Show loading
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
                submitBtn.disabled = true;
                
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 5000);
            });
            
            // Character counter for textarea
            const textArea = document.getElementById('submission_text');
            const charCounter = document.createElement('div');
            charCounter.className = 'char-counter';
            charCounter.style.cssText = 'text-align: right; font-size: 12px; color: #666; margin-top: 5px;';
            textArea.parentNode.appendChild(charCounter);
            
            textArea.addEventListener('input', function() {
                const length = this.value.length;
                charCounter.textContent = `${length} characters`;
                
                if (length > 5000) {
                    charCounter.style.color = 'var(--danger)';
                } else if (length > 4000) {
                    charCounter.style.color = 'var(--warning)';
                } else {
                    charCounter.style.color = '#666';
                }
            });
            
            // Trigger initial count
            textArea.dispatchEvent(new Event('input'));
        });
        
        function formatFileSizeJS(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }
        
        function getFileIconJS(ext) {
            const icons = {
                'pdf': 'fas fa-file-pdf',
                'doc': 'fas fa-file-word',
                'docx': 'fas fa-file-word',
                'jpg': 'fas fa-file-image',
                'jpeg': 'fas fa-file-image',
                'png': 'fas fa-file-image',
                'txt': 'fas fa-file-alt',
                'zip': 'fas fa-file-archive',
                'rar': 'fas fa-file-archive'
            };
            return icons[ext] || 'fas fa-file';
        }
    </script>
</body>
</html>

<?php
// Helper functions
function getFileIcon($extension) {
    $icons = [
        'pdf' => 'fas fa-file-pdf',
        'doc' => 'fas fa-file-word',
        'docx' => 'fas fa-file-word',
        'jpg' => 'fas fa-file-image',
        'jpeg' => 'fas fa-file-image',
        'png' => 'fas fa-file-image',
        'txt' => 'fas fa-file-alt',
        'zip' => 'fas fa-file-archive',
        'rar' => 'fas fa-file-archive'
    ];
    return isset($icons[strtolower($extension)]) ? $icons[strtolower($extension)] : 'fas fa-file';
}

function formatFileSize($bytes) {
    if ($bytes == 0) return '0 Bytes';
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes) / log($k));
    return number_format($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
}
?>