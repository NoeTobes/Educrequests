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
    $stmt = $conn->query("SELECT r.*, u.full_name, u.student_id 
                          FROM document_requests r 
                          JOIN users u ON r.user_id = u.id 
                          ORDER BY r.request_date DESC");
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $conn->prepare("SELECT * FROM document_requests WHERE user_id = ? ORDER BY request_date DESC");
    $stmt->execute([$user_id]);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle cancel request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancel_request'])) {
    $request_id = (int)$_POST['request_id'];

    if (isAdmin()) {
        $stmt = $conn->prepare("UPDATE document_requests SET status = 'Cancelled' WHERE id = ?");
        $stmt->execute([$request_id]);
    } else {
        $stmt = $conn->prepare("UPDATE document_requests SET status = 'Cancelled' WHERE id = ? AND user_id = ?");
        $stmt->execute([$request_id, $user_id]);
    }

    header('Location: my-requests.php');
    exit();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Requests - EdUCRequest</title>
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
            <a href="my-requests.php" class="active"><i class="fas fa-list-alt"></i> <?php echo isAdmin() ? 'Students Requests' : 'My Requests'; ?></a>
            <a href="apply-scholarship.php"><i class="fas fa-graduation-cap"></i> Apply Scholarship</a>
            <a href="my-applications.php"><i class="fas fa-clipboard-list"></i> <?php echo isAdmin() ? 'Students Application' : 'My Applications'; ?></a>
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
            <h2 class="mb-4"><i class="fas fa-list-alt"></i> My Document Requests</h2>
            
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Reference #</th>
                                    <th>Document Type</th>
                                    <?php if(isAdmin()): ?><th>Student</th><?php endif; ?>
                                    <th>Quantity</th>
                                    <th>Amount</th>
                                    <th>Payment Status</th>
                                    <th>Request Status</th>
                                    <th>Admin Notes</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($requests as $req): ?>
                                <tr>
                                    <td><?php echo $req['reference_number']; ?></td>
                                    <td><?php echo $req['document_type']; ?></td>
                                    <?php if(isAdmin()): ?>
                                    <td><?php echo $req['full_name'] ?? $user['name']; ?> </td>
                                    <?php endif; ?>
                                    <td><?php echo $req['quantity']; ?> </td>
                                    <td><?php echo formatCurrency($req['total_amount']); ?> </td>
                                    <td><?php echo getStatusBadge($req['payment_status']); ?> </td>
                                    <td><?php echo getStatusBadge($req['status']); ?> </td>
                                    <td><?php echo !empty($req['admin_notes']) ? $req['admin_notes'] : '<span class="text-muted">â€”</span>'; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($req['request_date'])); ?> </td>
                                    <td>
                                        <?php if($req['payment_status'] == 'Unpaid' && $req['status'] == 'Pending'): ?>
                                        <a href="request-document.php?edit_id=<?php echo $req['id']; ?>" class="btn btn-sm btn-success">
                                            <i class="fas fa-pen"></i> Edit
                                        </a>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                            <button type="submit" name="cancel_request" class="btn btn-sm btn-secondary" onclick="return confirm('Cancel this request?')">
                                                <i class="fas fa-times"></i> Cancel
                                            </button>
                                        </form>
                                        <?php elseif($req['status'] == 'Completed'): ?>
                                        <a href="#" class="btn btn-sm btn-info">
                                            <i class="fas fa-download"></i> Download
                                        </a>
                                        <?php else: ?>
                                        <span class="text-muted">No action</span>
                                        <?php endif; ?>
                                     </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if(empty($requests)): ?>
                                <tr>
                                    <td colspan="<?php echo isAdmin() ? '10' : '9'; ?>" class="text-center">No requests found</td>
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