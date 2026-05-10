<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

requireLogin();

$conn = getConnection();
$user_id = $_SESSION['user_id'];

// Fetch full user data for sidebar
$stmt = $conn->prepare("SELECT full_name, student_id FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_data = $stmt->fetch(PDO::FETCH_ASSOC);

if (isAdmin()) {
    $stmt = $conn->query("SELECT a.*, u.full_name, u.student_id, u.course 
                          FROM scholarship_applications a 
                          JOIN users u ON a.user_id = u.id 
                          ORDER BY a.application_date DESC");
    $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $conn->prepare("SELECT * FROM scholarship_applications WHERE user_id = ? ORDER BY application_date DESC");
    $stmt->execute([$user['id']]);
    $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Update status for admin
if (isAdmin() && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $app_id = $_POST['app_id'];
    $status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE scholarship_applications SET status = ? WHERE id = ?");
    $stmt->execute([$status, $app_id]);
    
    header('Location: my-applications.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications - EdUCRequest</title>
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
                <?php if(!isAdmin()): ?>
                <a href="announcements.php"><i class="fas fa-bullhorn"></i> Announcements</a>
                <?php endif; ?>
            <a href="request-document.php"><i class="fas fa-file-alt"></i> Request Document</a>
            <a href="my-requests.php"><i class="fas fa-list-alt"></i> <?php echo isAdmin() ? 'Students Requests' : 'My Requests'; ?></a>
            <a href="apply-scholarship.php"><i class="fas fa-graduation-cap"></i> Apply Scholarship</a>
            <a href="my-applications.php" class="active"><i class="fas fa-clipboard-list"></i> <?php echo isAdmin() ? 'Students Application' : 'My Applications'; ?></a>
            <?php if(!isAdmin()): ?>
            <a href="appointments.php"><i class="fas fa-calendar-check"></i> Book Appointment</a>
            <a href="my-appointments.php"><i class="fas fa-calendar-alt"></i> My Appointments</a>
            <a href="queue.php"><i class="fas fa-ticket-alt"></i> Queue Number</a>
            <?php endif; ?>
            <?php if(!isAdmin()): ?>
            <a href="profile.php"><i class="fas fa-user-circle"></i> My Profile</a>
            <?php endif; ?>
            <?php if(isAdmin()): ?>
            <hr style="border-color: rgba(255,255,255,0.1); margin: 15px 0;">
            <a href="admin/users.php"><i class="fas fa-users"></i> Manage Users</a>
            <a href="admin/requests.php"><i class="fas fa-file-alt"></i> All Requests</a>
            <a href="admin/scholarships.php"><i class="fas fa-award"></i> All Applications</a>
            <a href="admin/scholarships-manage.php"><i class="fas fa-graduation-cap"></i> Manage Scholarships</a>
            <a href="admin/announcements.php"><i class="fas fa-bullhorn"></i> Announcements</a>
            <a href="admin/chat.php"><i class="fas fa-comments"></i> Live Chat</a>
            <?php endif; ?>
        </div>
        
        <div class="logout-section">
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="container-fluid">
            <?php include 'includes/notifications.php'; ?>
            <h2 class="mb-4"><i class="fas fa-clipboard-list"></i> My Scholarship Applications</h2>
            
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Scholarship Type</th>
                                    <?php if(isAdmin()): ?><th>Student</th><?php endif; ?>
                                    <th>GWA</th>
                                    <th>Family Income</th>
                                    <th>Status</th>
                                    <th>Application Date</th>
                                    <?php if(isAdmin()): ?><th>Actions</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($applications as $app): ?>
                                <tr>
                                    <td><?php echo $app['id']; ?></td>
                                    <td><?php echo $app['scholarship_type']; ?></td>
                                    <?php if(isAdmin()): ?>
                                    <td><?php echo $app['full_name']; ?><br><small><?php echo $app['student_id']; ?></small></td>
                                    <?php endif; ?>
                                    <td><?php echo $app['gwa']; ?>%</td>
                                    <td><?php echo formatCurrency($app['family_income']); ?></td>
                                    <td><?php echo getStatusBadge($app['status']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($app['application_date'])); ?></td>
                                    <?php if(isAdmin()): ?>
                                    <td>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                            <select name="status" class="form-select form-select-sm" style="width:130px; display:inline-block;" onchange="this.form.submit()">
                                                <option value="Under Review" <?php echo $app['status'] == 'Under Review' ? 'selected' : ''; ?>>Under Review</option>
                                                <option value="Interview" <?php echo $app['status'] == 'Interview' ? 'selected' : ''; ?>>Interview</option>
                                                <option value="Approved" <?php echo $app['status'] == 'Approved' ? 'selected' : ''; ?>>Approved</option>
                                                <option value="Rejected" <?php echo $app['status'] == 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                                <?php endforeach; ?>
                                <?php if(empty($applications)): ?>
                                <tr>
                                    <td colspan="<?php echo isAdmin() ? '8' : '7'; ?>" class="text-center">No applications found</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php include 'includes/chat_widget.php'; ?>
</body>
</html>