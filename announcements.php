<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

requireLogin();

if (isAdmin()) {
    header('Location: admin/announcements.php');
    exit();
}

$conn = getConnection();
$user_id = $_SESSION['user_id'];

// Fetch full user data for sidebar
$stmt = $conn->prepare("SELECT full_name, student_id FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_data = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $conn->query("SELECT a.*, u.full_name FROM announcements a 
                       JOIN users u ON a.created_by = u.id 
                       ORDER BY a.created_at DESC");
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - EdUCRequest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-university"></i> EdUCRequest</h2>
            <p>UC Student Assistance Hub</p>
            <p style="font-size: 0.9rem; color: #f9a826; font-weight: 500; margin-top: 10px;"><?php echo htmlspecialchars($user_data['full_name']); ?> (<?php echo htmlspecialchars($user_data['student_id']); ?>)</p>
        </div>

        <div class="nav-links">
            <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="announcements.php" class="active"><i class="fas fa-bullhorn"></i> Announcements</a>
            <a href="request-document.php"><i class="fas fa-file-alt"></i> Request Document</a>
            <a href="my-requests.php"><i class="fas fa-list-alt"></i> My Requests</a>
            <a href="apply-scholarship.php"><i class="fas fa-graduation-cap"></i> Apply Scholarship</a>
            <a href="my-applications.php"><i class="fas fa-clipboard-list"></i> My Applications</a>
            <a href="appointments.php"><i class="fas fa-calendar-check"></i> Book Appointment</a>
            <a href="my-appointments.php"><i class="fas fa-calendar-alt"></i> My Appointments</a>
            <a href="queue.php"><i class="fas fa-ticket-alt"></i> Queue Number</a>
        </div>

        <div class="logout-section">
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="container-fluid">
            <?php include 'includes/notifications.php'; ?>
            <h2 class="mb-4"><i class="fas fa-bullhorn"></i> Announcements</h2>

            <?php if(empty($announcements)): ?>
            <div class="card">
                <div class="card-body text-center py-5 text-muted">
                    <i class="fas fa-bullhorn fa-3x mb-3"></i>
                    <p>No announcements at this time.</p>
                </div>
            </div>
            <?php else: ?>
            <?php foreach($announcements as $ann): ?>
            <div class="card mb-3">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-bullhorn text-warning me-2"></i><?php echo htmlspecialchars($ann['title']); ?></h5>
                    <small class="text-muted">
                        <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($ann['full_name']); ?>
                        &nbsp;&bull;&nbsp;
                        <i class="fas fa-clock me-1"></i><?php echo date('M d, Y h:i A', strtotime($ann['created_at'])); ?>
                    </small>
                </div>
                <div class="card-body">
                    <p class="mb-0" style="white-space: pre-wrap;"><?php echo htmlspecialchars($ann['content']); ?></p>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php include 'includes/chat_widget.php'; ?>
</body>
</html>