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
$error = '';
$success = '';

$scholarship_types = $GLOBALS['scholarship_types'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $scholarship_type = sanitize($_POST['scholarship_type']);
    $gwa = (float)$_POST['gwa'];
    $family_income = (float)$_POST['family_income'];
    $reason = sanitize($_POST['reason']);
    
    $errors = [];
    
    // Validate based on scholarship requirements
    $requirements = $scholarship_types[$scholarship_type];
    if ($gwa < $requirements['min_gwa']) {
        $errors[] = "GWA must be at least " . $requirements['min_gwa'] . " for this scholarship";
    }
    if ($family_income > $requirements['max_income']) {
        $errors[] = "Family income must not exceed " . formatCurrency($requirements['max_income']) . " for this scholarship";
    }
    
    if (empty($errors)) {
        $required_docs = getRequiredDocuments($scholarship_type);
        
        $sql = "INSERT INTO scholarship_applications (user_id, scholarship_type, gwa, family_income, reason, required_documents) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if ($stmt->execute([$user['id'], $scholarship_type, $gwa, $family_income, $reason, $required_docs])) {
            $success = "Scholarship application submitted successfully!";
        } else {
            $error = "Failed to submit application. Please try again.";
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply Scholarship - EdUCRequest</title>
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
            <a href="apply-scholarship.php" class="active"><i class="fas fa-graduation-cap"></i> Apply Scholarship</a>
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
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h4><i class="fas fa-graduation-cap text-success"></i> Apply for Scholarship</h4>
                        </div>
                        <div class="card-body">
                            <?php if($error): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>
                            <?php if($success): ?>
                                <div class="alert alert-success"><?php echo $success; ?></div>
                            <?php endif; ?>
                            
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-award"></i> Scholarship Type</label>
                                    <select name="scholarship_type" class="form-select" required onchange="showRequirements(this.value)">
                                        <option value="">Select Scholarship</option>
                                        <?php foreach($scholarship_types as $type => $info): ?>
                                        <option value="<?php echo $type; ?>">
                                            <?php echo $type; ?> - <?php echo $info['benefits']; ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-chart-line"></i> General Weighted Average (GWA)</label>
                                    <input type="number" name="gwa" class="form-control" step="0.01" min="60" max="100" required>
                                    <small class="text-muted">Minimum GWA required will be shown below</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-money-bill-wave"></i> Annual Family Income</label>
                                    <input type="number" name="family_income" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-comment"></i> Reason for Application</label>
                                    <textarea name="reason" class="form-control" rows="4" required></textarea>
                                </div>
                                
                                <div id="requirements" class="alert alert-info" style="display:none;">
                                    <strong><i class="fas fa-file-alt"></i> Required Documents:</strong>
                                    <div id="doc-list"></div>
                                </div>
                                
                                <button type="submit" class="btn btn-success w-100">
                                    <i class="fas fa-paper-plane"></i> Submit Application
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5><i class="fas fa-info-circle"></i> Scholarship Guide</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach($scholarship_types as $type => $info): ?>
                            <div class="mb-3">
                                <strong><?php echo $type; ?></strong>
                                <ul class="small">
                                    <li>Minimum GWA: <?php echo $info['min_gwa']; ?>%</li>
                                    <li>Max Income: <?php echo formatCurrency($info['max_income']); ?></li>
                                    <li>Benefits: <?php echo $info['benefits']; ?></li>
                                </ul>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const requirements = {
            <?php foreach($scholarship_types as $type => $info): ?>
            "<?php echo $type; ?>": "<?php echo addslashes(getRequiredDocuments($type)); ?>",
            <?php endforeach; ?>
        };
        
        function showRequirements(type) {
            if (type && requirements[type]) {
                document.getElementById('requirements').style.display = 'block';
                document.getElementById('doc-list').innerHTML = requirements[type].replace(/\n/g, '<br>');
            } else {
                document.getElementById('requirements').style.display = 'none';
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php include 'includes/chat_widget.php'; ?>
</body>
</html>