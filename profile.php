<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

requireLogin();

$conn = getConnection();
$user_id = $_SESSION['user_id'];

// Fetch full user data from database
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $course = sanitize($_POST['course']);
    $year_level = (int)$_POST['year_level'];
    
    // Validate inputs
    if (empty($full_name) || empty($email) || empty($course)) {
        $error = 'All fields are required.';
    } else {
        // Check if email is already taken by another user
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user['id']]);
        if ($stmt->rowCount() > 0) {
            $error = 'Email is already in use by another user.';
        } else {
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, course = ?, year_level = ? WHERE id = ?");
            if ($stmt->execute([$full_name, $email, $course, $year_level, $user['id']])) {
                $message = 'Profile updated successfully!';
                $_SESSION['user_name'] = $full_name;
                $_SESSION['user_email'] = $email;
                $user['full_name'] = $full_name;
                $user['email'] = $email;
                $user['course'] = $course;
                $user['year_level'] = $year_level;
            } else {
                $error = 'Failed to update profile. Please try again.';
            }
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate inputs
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'All password fields are required.';
    } elseif (strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters long.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New password and confirmation do not match.';
    } elseif (!password_verify($current_password, $user['password'])) {
        $error = 'Current password is incorrect.';
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($stmt->execute([$hashed_password, $user['id']])) {
            $message = 'Password changed successfully!';
        } else {
            $error = 'Failed to change password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - EdUCRequest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-university"></i> EdUCRequest</h2>
            <p>UC Student Assistance Hub</p>
            <p style="font-size: 0.9rem; color: #f9a826; font-weight: 500; margin-top: 10px;"><?php echo htmlspecialchars($user['full_name']); ?> (<?php echo htmlspecialchars($user['student_id']); ?>)</p>
        </div>
        
        <div class="nav-links">
            <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <?php if(!isAdmin()): ?>
            <a href="announcements.php"><i class="fas fa-bullhorn"></i> Announcements</a>
            <?php endif; ?>
            <a href="request-document.php"><i class="fas fa-file-alt"></i> Request Document</a>
            <a href="my-requests.php"><i class="fas fa-list-alt"></i> <?php echo isAdmin() ? 'Students Requests' : 'My Requests'; ?></a>
            <a href="apply-scholarship.php"><i class="fas fa-graduation-cap"></i> Apply Scholarship</a>
            <a href="my-applications.php"><i class="fas fa-clipboard-list"></i> <?php echo isAdmin() ? 'Students Application' : 'My Applications'; ?></a>
            <?php if(!isAdmin()): ?>
            <a href="appointments.php"><i class="fas fa-calendar-check"></i> Book Appointment</a>
            <a href="my-appointments.php"><i class="fas fa-calendar-alt"></i> My Appointments</a>
            <a href="queue.php"><i class="fas fa-ticket-alt"></i> Queue Number</a>
            <?php endif; ?>
            <?php if(!isAdmin()): ?>
            <a href="profile.php" class="active"><i class="fas fa-user-circle"></i> My Profile</a>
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
            <h2 class="mb-4"><i class="fas fa-user-circle"></i> My Profile</h2>
            
            <?php if($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <div class="row">
                <!-- Profile Card -->
                <div class="col-lg-4 mb-4">
                    <div class="card" style="border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.08);">
                        <div class="card-body text-center p-4">
                            <div style="width: 100px; height: 100px; margin: 0 auto 20px; background: linear-gradient(135deg, #1A2A6C, #F9A826); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem;">
                                <i class="fas fa-user"></i>
                            </div>
                            <h4 class="mb-1 fw-bold" style="color: #1A2A6C;"><?php echo htmlspecialchars($user['full_name']); ?></h4>
                            <p class="text-muted mb-1">
                                <strong>Student ID:</strong> <?php echo htmlspecialchars($user['student_id']); ?>
                            </p>
                            <p class="text-muted mb-1">
                                <strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?>
                            </p>
                            <p class="text-muted mb-3">
                                <strong>Course:</strong> <?php echo htmlspecialchars($user['course']); ?><br>
                                <strong>Year Level:</strong> <?php echo $user['year_level']; ?>
                            </p>
                            <hr>
                            <p style="font-size: 0.85rem; color: #666;">
                                <i class="fas fa-calendar-alt me-1"></i>
                                Joined: <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Edit Profile & Change Password -->
                <div class="col-lg-8">
                    <!-- Edit Profile Section -->
                    <div class="card mb-4" style="border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.08);">
                        <div class="card-header bg-white" style="border-bottom: 1px solid #f0f0f0; padding: 20px;">
                            <h5 class="mb-0" style="color: #1A2A6C;"><i class="fas fa-edit me-2"></i>Edit Profile</h5>
                        </div>
                        <div class="card-body p-4">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="full_name" class="form-label"><strong>Full Name</strong></label>
                                    <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="email" class="form-label"><strong>Email Address</strong></label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="course" class="form-label"><strong>Course</strong></label>
                                    <input type="text" class="form-control" id="course" name="course" value="<?php echo htmlspecialchars($user['course']); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="year_level" class="form-label"><strong>Year Level</strong></label>
                                    <select class="form-select" id="year_level" name="year_level" required>
                                        <option value="">Select Year Level</option>
                                        <?php for($i = 1; $i <= 5; $i++): ?>
                                        <option value="<?php echo $i; ?>" <?php echo $user['year_level'] == $i ? 'selected' : ''; ?>>Year <?php echo $i; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Change Password Section -->
                    <div class="card" style="border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.08);">
                        <div class="card-header bg-white" style="border-bottom: 1px solid #f0f0f0; padding: 20px;">
                            <h5 class="mb-0" style="color: #1A2A6C;"><i class="fas fa-lock me-2"></i>Change Password</h5>
                        </div>
                        <div class="card-body p-4">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="current_password" class="form-label"><strong>Current Password</strong></label>
                                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                                    <small class="text-muted">Enter your current password for security verification.</small>
                                </div>
                                <div class="mb-3">
                                    <label for="new_password" class="form-label"><strong>New Password</strong></label>
                                    <input type="password" class="form-control" id="new_password" name="new_password" required>
                                    <small class="text-muted">Must be at least 6 characters long.</small>
                                </div>
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label"><strong>Confirm New Password</strong></label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                                <button type="submit" name="change_password" class="btn btn-warning">
                                    <i class="fas fa-key me-2"></i>Change Password
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php include 'includes/chat_widget.php'; ?>
</body>
</html>