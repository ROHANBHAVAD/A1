<?php
require_once '../config/db.php';

// Check if user is teacher/admin
if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] != 'teacher' && $_SESSION['user_type'] != 'admin')) {
    header('Location: ../index.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get assignment submissions
$sql = "SELECT s.*, a.title as assignment_title, a.subject, a.deadline,
               u.full_name as student_name, u.roll_number,
               s.submitted_at, s.grade, s.feedback, s.status
        FROM assignment_submissions s
        JOIN assignments a ON s.assignment_id = a.id
        JOIN users u ON s.student_id = u.id
        WHERE a.posted_by = '$teacher_id'
        ORDER BY s.submitted_at DESC";
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>View Submissions</title>
    <style>
        /* Add your CSS here */
        .submission-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .submission-table th, .submission-table td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }
        .submission-table th {
            background-color: #2c3e50;
            color: white;
        }
        .file-link {
            color: #3498db;
            text-decoration: none;
        }
        .file-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <h1>Assignment Submissions</h1>
    <table class="submission-table">
        <tr>
            <th>Student</th>
            <th>Assignment</th>
            <th>Submitted On</th>
            <th>File</th>
            <th>Grade</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
        <?php while($row = mysqli_fetch_assoc($result)): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['student_name']); ?><br>
                <small><?php echo htmlspecialchars($row['roll_number']); ?></small>
            </td>
            <td><?php echo htmlspecialchars($row['assignment_title']); ?><br>
                <small><?php echo htmlspecialchars($row['subject']); ?></small>
            </td>
            <td><?php echo date('M d, Y h:i A', strtotime($row['submitted_at'])); ?></td>
            <td>
                <?php if (!empty($row['file_path'])): ?>
                <a href="../download_submission.php?id=<?php echo $row['id']; ?>" class="file-link">
                    <i class="fas fa-download"></i> Download
                </a>
                <?php else: ?>
                <em>No file</em>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($row['grade']): ?>
                <strong><?php echo $row['grade']; ?>/100</strong>
                <?php else: ?>
                <em>Not graded</em>
                <?php endif; ?>
            </td>
            <td>
                <span class="status-badge status-<?php echo $row['status']; ?>">
                    <?php echo ucfirst($row['status']); ?>
                </span>
            </td>
            <td>
                <a href="grade_submission.php?id=<?php echo $row['id']; ?>" class="btn">
                    <i class="fas fa-check-circle"></i> Grade
                </a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</body>
</html>